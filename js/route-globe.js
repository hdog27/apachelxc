// Open once on entry. Closing the dialog always reveals the original document.
(function () {
  'use strict';
  const $ = id => document.getElementById(id);
  const dialog = $('journey');
  if (!dialog || !window.hmaxRoute) return;
  const { COLOS, home, homeKm, visitorScale, homeScale, tiles, closeUp, edgeCloseUp, renderScale, shouldStart, clamp, seg, rad, angularDistance, slerpPoint } = window.hmaxRoute;
  const data = JSON.parse($('route-data').textContent);
  const visitor = Number.isFinite(data.lat) && Number.isFinite(data.lon) ? data : null;
  const pair = COLOS[data.cfColo];
  const edge = pair ? { lat: pair[0], lon: pair[1] } : null;
  const originLabel = data.vpn ? 'Possible VPN exit' : 'Your network';
  const edgeLabel = 'Cloudflare' + (data.cfColo ? ' · ' + data.cfColo : '');
  const reduced = matchMedia('(prefers-reduced-motion: reduce)');
  const stage = dialog.querySelector('.journey-map');
  const caption = dialog.querySelector('.journey-caption');
  const end = dialog.querySelector('.journey-end');
  const photo = end.querySelector('img');
  const controls = dialog.querySelector('.journey-controls');
  const credits = $('journey-credits');
  const continueButton = $('journey-continue');
  const mobile = matchMedia('(max-width: 820px), (pointer: coarse) and (max-width: 1100px)');
  const skip = $('journey-skip');
  const progress = $('journey-progress');
  const stars = $('journey-stars');
  const miles = visitor && edge && !data.conflict
    ? Math.round(rad(angularDistance(visitor,edge))*3958.8) : null;
  const distance = miles == null ? '' : ' · ≈ '+miles.toLocaleString()+' mi';
  let autoVisit=false, frameTotal=0, sampleFrames=0, sampleStart=0, quality=1, slow=0;
  function record(outcome) {
    if (!autoVisit) return;
    if (outcome !== 'start') autoVisit=false;
    try {
      const ref = document.referrer ? new URL(document.referrer).hostname : '';
      const tag = new URLSearchParams(location.search).get('utm_source');
      const source = /(^|\.)tiktok\.com$/i.test(ref) || /^tiktok$/i.test(tag) ? 'tiktok' : 'other';
      const fps = frameTotal*1000 / Math.max(1,performance.now()-opened);
      const speed = frameTotal < 20 ? 'short' : fps<24 ? 'low' : fps<45 ? 'mid' : 'high';
      navigator.sendBeacon('/partials/route-event', [source,outcome,speed].join(','));
    } catch (_) { /* Playback is independent of metrics. */ }
  }

  // A static sky renders once per size, behind the transparent globe.
  function sky() {
    const g=stars.getContext('2d');
    if (!g || !w || !h) return;
    const scale=Math.min(dpr,1.5);
    stars.width=Math.round(w*scale); stars.height=Math.round(h*scale);
    g.setTransform(scale,0,0,scale,0,0);
    let seed=5309;
    const rand=()=>((seed=Math.imul(1664525,seed)+1013904223>>>0)/4294967296);
    for(let i=0;i<w*h/535;i++){
      const x=rand()*w,y=rand()*h,mag=rand()**5;
      g.globalAlpha=.31+.66*mag;
      g.fillStyle=rand()<.12?'#ffe5c6':rand()<.4?'#bcdaff':'#fff';
      if(mag>.92){g.shadowBlur=5;g.shadowColor='#a2cdff';}
      g.beginPath();g.arc(x,y,.38+.82*mag,0,Math.PI*2);g.fill();g.shadowBlur=0;
    }
  }
  const earth = $('journey-earth');
  const track = $('journey-track');
  const ctx = track.getContext('2d');
  const close = $('journey-close');
  const replay = $('journey-replay');
  const journeyPath = end.querySelector('.journey-path');
  let frame, renderer, active = false, started, lastStep = -1;
  let w, h, cx, cy, size, dpr, zoom, finish, wide;
  let lastFocus;
  const green = '#87ffc7', amber = '#ffce82', blue = '#88ccff';

  // The base and the overlapping levels share a single orthographic
  // projection. Fade the outer edges of each tile spatially and fade the
  // whole level in time and scale. No hard texture switch at the rim.
  const vertex = 'attribute vec2 a; void main(){gl_Position=vec4(a,0.,1.);}';
  const fragment = [
    'precision highp float;',
    'uniform vec2 center, aim;',
    'uniform float pixelRatio, radius, ready, worldWeight, landWeight;',
    'uniform sampler2D world,near1,near2,far1,far2,overview,worldHD,land;',
    'uniform vec4 box1,box2,box3,box4,box5,box7,weights;',
    'uniform float overviewWeight;',
    'vec3 layer(vec3 base, sampler2D atlas, vec2 point, vec4 box, float weight) {',
    '  vec2 uv=(point-box.xy)/box.zw;',
    '  vec2 border=min(uv,1.0-uv);',
    '  vec2 feather=smoothstep(vec2(0.0),vec2(0.17),border);',
    '  return mix(base,texture2D(atlas,uv).rgb,weight*feather.x*feather.y);',
    '}',
    'void main(){',
    '  vec2 p=(gl_FragCoord.xy-center)/radius;',
    '  float r=length(p);',
    '  float limb=(r-1.0)*radius/pixelRatio;',
    '  if(limb>2.0) discard;',
    '  if(r>1.0){',
    '    float halo=.28*exp(-2.5*limb);',
    '    gl_FragColor=vec4(.22,.64,1.,halo); return;',
    '  }',
    '  float z=sqrt(max(0.0,1.0-r*r));',
    '  vec2 s=sin(aim), c=cos(aim);',
    '  vec3 east=vec3(-s.x,c.x,0.0);',
    '  vec3 north=vec3(-s.y*c.x,-s.y*s.x,c.y);',
    '  vec3 forward=vec3(c.y*c.x,c.y*s.x,s.y);',
    '  vec3 v=normalize(p.x*east+p.y*north+z*forward);',
    '  vec2 ll=degrees(vec2(atan(v.y,v.x),asin(clamp(v.z,-1.0,1.0))));',
    '  vec2 uv=ll/vec2(360.0,180.0)+0.5;',
    '  vec3 base=mix(vec3(.018,.105,.19),texture2D(world,uv).rgb,ready);',
    '  base=mix(base,texture2D(worldHD,uv).rgb,worldWeight);',
    '  base=layer(base,overview,ll,box5,overviewWeight);',
    '  base=layer(base,far2,ll,box4,weights.w);',
    '  base=layer(base,near1,ll,box1,weights.x);',
    '  base=layer(base,near2,ll,box2,weights.y);',
    '  vec2 detailUV=(ll-box7.xy)/box7.zw;',
    '  vec2 edge=smoothstep(vec2(0.),vec2(.0625),min(detailUV,1.-detailUV));',
    '  vec3 detail=texture2D(land,detailUV).rgb;',
    '  float valid=smoothstep(.01,.07,max(detail.r,max(detail.g,detail.b)));',
    '  base=mix(base,detail,landWeight*valid*edge.x*edge.y);',
    '  vec2 edgeUV=(ll-box3.xy)/box3.zw;',
    '  vec3 arrival=texture2D(far1,edgeUV).rgb;',
    '  vec2 mask=smoothstep(vec2(0.),vec2(.0625),min(edgeUV,1.-edgeUV));',
    '  float ok=smoothstep(.01,.07,max(arrival.r,max(arrival.g,arrival.b)));',
    '  base=mix(base,arrival,weights.z*ok*mask.x*mask.y);',
    '  float lit=.63+.37*max(0.,dot(vec3(p,z),normalize(vec3(-.35,.42,.84))));',
    '  vec3 col=base*lit*(.74+.26*z)+vec3(.01,.055,.12)*(1.-z);',
    '  col+=vec3(.1,.48,.93)*.30*smoothstep(-1.2,0.,limb);',
    '  gl_FragColor=vec4(col,1.);',
    '}'
  ].join('\n');

  function makeRenderer() {
    const gl = earth.getContext('webgl', { alpha: true, antialias: false, premultipliedAlpha: false });
    if (!gl) return null;
    const textureSize = gl.getParameter(gl.MAX_TEXTURE_SIZE);
    const desktop = !mobile.matches && textureSize >= 2048;
    const mobileHD = mobile.matches && textureSize >= 2048 && !navigator.connection?.saveData;
    const program = gl.createProgram();
    const buffer = gl.createBuffer();
    const layers = [];
    let alive = true;
    function destroy() {
      alive = false;
      for (const layer of layers) {
        if (layer.image) layer.image.onload = layer.image.onerror = null;
        gl.deleteTexture(layer.tex);
      }
      gl.deleteBuffer(buffer);
      gl.useProgram(null);
      gl.deleteProgram(program);
    }
    function compile(type, source) {
      const shader = gl.createShader(type);
      gl.shaderSource(shader, source);
      gl.compileShader(shader);
      const ok = gl.getShaderParameter(shader, gl.COMPILE_STATUS);
      if (ok) gl.attachShader(program, shader);
      gl.deleteShader(shader);
      if (!ok) throw new Error('Globe shader unavailable');
    }
    const uniforms = {};
    try {
      compile(gl.VERTEX_SHADER, vertex);
      compile(gl.FRAGMENT_SHADER, fragment);
      gl.linkProgram(program);
      if (!gl.getProgramParameter(program, gl.LINK_STATUS)) throw new Error('Globe program unavailable');
      gl.useProgram(program);
      gl.bindBuffer(gl.ARRAY_BUFFER, buffer);
      gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1,-1,3,-1,-1,3]), gl.STATIC_DRAW);
      const loc = gl.getAttribLocation(program, 'a');
      gl.enableVertexAttribArray(loc);
      gl.vertexAttribPointer(loc, 2, gl.FLOAT, false, 0, 0);
      for (const name of ['pixelRatio','center','aim','radius','ready','weights','box1','box2','box3','box4','box5','box7','overviewWeight','landWeight','worldWeight']) {
        uniforms[name] = gl.getUniformLocation(program, name);
      }
      gl.pixelStorei(gl.UNPACK_FLIP_Y_WEBGL, true);
      ['world','near1','near2','far1','far2','overview','worldHD','land'].forEach((name,i) => {
        const tex = gl.createTexture();
        layers.push({ tex, loaded: Infinity });
        gl.activeTexture(gl.TEXTURE0+i);
        gl.bindTexture(gl.TEXTURE_2D, tex);
        gl.uniform1i(gl.getUniformLocation(program, name), i);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MAG_FILTER, gl.LINEAR);
        gl.texImage2D(gl.TEXTURE_2D,0,gl.RGBA,1,1,0,gl.RGBA,gl.UNSIGNED_BYTE,new Uint8Array([5,24,45,255]));
        if (i && i !== 6) gl.uniform4f(uniforms['box'+i], 0,0,1,1);
      });
    } catch (_) { destroy(); return null; }
    function load(i, spec) {
      const l = layers[i];
      l.coverage = spec?.coverageScale ?? 0;
      if (l.url === spec?.url) return;
      if (l.image) l.image.onload = l.image.onerror = null;
      l.loaded = Infinity;
      l.image = null;
      l.url = spec?.url;
      if (!spec) return;
      const img = l.image = new Image();
      img.fetchPriority = [0, 3, 6, 7].includes(i) ? 'high' : i === 4 ? 'low' : 'auto';
      img.onerror = () => {
        if (!alive || img !== l.image) return;
        l.image = null;
        if (spec.fallback) load(i, spec.fallback);
      };
      img.onload = () => {
        if (!alive || img !== l.image) return;
        gl.activeTexture(gl.TEXTURE0+i);
        gl.bindTexture(gl.TEXTURE_2D, l.tex);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR);
        gl.texImage2D(gl.TEXTURE_2D,0,gl.RGBA,gl.RGBA,gl.UNSIGNED_BYTE,img);
        if (gl.getError() !== gl.NO_ERROR) { img.onerror(); return; }
        if (!(img.width & (img.width-1)) && !(img.height & (img.height-1))) {
          gl.generateMipmap(gl.TEXTURE_2D);
          gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR_MIPMAP_LINEAR);
        }
        if (spec.bounds) gl.uniform4fv(uniforms['box'+i],spec.bounds);
        if (i === 7 || i === 3) credits.hidden = false;
        l.loaded = performance.now();
        l.image = null;
      };
      img.src = spec.url;
    }
    function detail() {
      const near = tiles(visitor,w,h,zoom,desktop);
      const far = tiles(home,w,h,finish,desktop);
      // Queue the tight view before the intermediate levels.
      const scale = textureSize >= 4096 ? 2 : textureSize >= 3072 ? 1 : 0;
      const land = mobileHD || desktop;
      const crop = (point,radius) => {
        if (!land) return null;
        const spec=closeUp(point,w,h,radius,mobileHD ? 0 : scale);
        if (spec && desktop && scale===2) spec.fallback=closeUp(point,w,h,radius,1);
        return spec;
      };
      load(7,crop(visitor,zoom));
      // The viewport sweeps across both locations. An edge-centered crop
      // alone leaves much of the pan on the lower resolution world image.
      const edgeScale = mobileHD ? Math.min(scale, 1) : scale;
      const arrival = land ? edgeCloseUp(visitor,edge,w,h,edgeRadius(),edgeScale) : null;
      if (arrival && edgeScale > 0) {
        arrival.fallback = edgeCloseUp(visitor,edge,w,h,edgeRadius(),0);
      }
      load(3,arrival?.url === layers[7].url ? null : arrival);
      // Keep the wide layer small. Spend pixels on the regional view during
      // the handoff to Cloudflare, under the tighter satellite crop.
      if (mobileHD && near.length) {
        const mid = near[Math.max(0,near.length-2)];
        mid.url += '&q=hd';
      }
      load(5,near.length > 2 ? near.shift() : null);
      load(1,near[0]); load(2,near[1]);
      load(4,far[far.length-1]);
    }
    load(0, { url: '/images/earth-mobile-2048.jpg' });
    if (desktop && textureSize >= 4096) {
      const medium = { url: '/partials/earth-region?q=world4' };
      load(6, textureSize >= 8192 ? { url: '/partials/earth-region?q=world', fallback: medium } : medium);
    }
    detail();
    function draw(center, radius, now, t) {
      gl.viewport(0,0,earth.width,earth.height);
      gl.clear(gl.COLOR_BUFFER_BIT);
      gl.uniform2f(uniforms.center,cx*dpr,(h-cy)*dpr);
      gl.uniform2f(uniforms.aim,rad(center.lon),rad(center.lat));
      gl.uniform1f(uniforms.radius,radius*dpr);
      gl.uniform1f(uniforms.pixelRatio,dpr);
      const fade = i => seg(now-layers[i].loaded,0,420);
      gl.uniform1f(uniforms.ready,fade(0));
      gl.uniform1f(uniforms.worldWeight,fade(6));
      // Keep regional detail throughout the Cloudflare leg. A level fades
      // with its projected footprint instead of disappearing on a timer.
      const opacity = i => fade(i)*seg(radius*layers[i].coverage,.34,1.2);
      gl.uniform1f(uniforms.overviewWeight,opacity(5));
      gl.uniform4f(uniforms.weights,opacity(1),opacity(2),opacity(3)*seg(t,2.38,3.48),opacity(4));
      gl.uniform1f(uniforms.landWeight,opacity(7));
      gl.drawArrays(gl.TRIANGLES,0,3);
    }
    function ready(age) {
      const globe = Number.isFinite(layers[0].loaded) || Number.isFinite(layers[6].loaded);
      if (!desktop) {
        if (layers[7].image && age < 2750) return false;
        return globe || age > 1450;
      }
      if (layers[7].image && age < 4200) return false;
      return (globe && !layers[6].image) || age > 1800;
    }
    return { draw, destroy, detail, ready, landWeight: now => seg(now - layers[7].loaded,0,480) };
  }

  function resize() {
    if (!active) return;
    w = stage.clientWidth; h = stage.clientHeight;
    cx = w*.5; cy = h*(h < 540 ? .425 : .43);
    size = Math.min(w,h);
    dpr = renderScale(w,h,devicePixelRatio,mobile.matches)*quality;
    sky();
    for (const canvas of [earth,track]) {
      canvas.width = Math.round(w*dpr);
      canvas.height = Math.round(h*dpr);
    }
    ctx.setTransform(dpr,0,0,dpr,0,0);
    wide = size*.32;
    zoom = visitor ? visitorScale(w,h,data,!mobile.matches) : wide;
    finish = homeScale(w,h);
    renderer?.detail();
  }

  function project(point, center, radius) {
    const a=rad(point.lat), b=rad(center.lat), d=rad(point.lon-center.lon);
    return {
      x: cx+radius*Math.cos(a)*Math.sin(d),
      y: cy-radius*(Math.cos(b)*Math.sin(a)-Math.sin(b)*Math.cos(a)*Math.cos(d)),
      visible: Math.sin(b)*Math.sin(a)+Math.cos(b)*Math.cos(a)*Math.cos(d)>=0
    };
  }
  function circle(p, r, color, fill) {
    ctx.beginPath(); ctx.arc(p.x,p.y,r,0,Math.PI*2);
    if (fill) { ctx.fillStyle=color; ctx.fill(); }
    else { ctx.lineWidth=1.6; ctx.strokeStyle=color; ctx.stroke(); }
  }
  function pin(p, color, t) {
    if (!p || !p.visible) return;
    circle(p,13,color+'39',true);
    circle(p,5,color,true);
    circle(p,6,'#ffffff',false);
    ctx.globalAlpha = 1-(t%1);
    circle(p,10+(t%1)*16,color,false);
    ctx.globalAlpha = 1;
  }
  function region(radius, km, color, opacity) {
    if (!km || !opacity) return;
    const r=radius*Math.sin(km/6371);
    ctx.globalAlpha=opacity;
    circle({x:cx,y:cy},r,color+'28',true);
    ctx.setLineDash([5,5]);
    circle({x:cx,y:cy},r,color,false);
    ctx.setLineDash([]);
    ctx.globalAlpha=1;
  }

  // Keep a single contextual callout in the safe area. Even when two nodes
  // project onto the same pixel, the two names never overwrite one another.
  function label(point,text,color) {
    if (!point?.visible || point.x<0 || point.x>w || point.y<0 || point.y>h) return;
    ctx.font='600 13px system-ui, sans-serif';
    const width = Math.ceil(ctx.measureText(text).width)+26;
    const x = clamp(point.x-width/2,12,w-width-12);
    const y = clamp(point.y-64,64,h-138);
    ctx.fillStyle='#051223ec';
    ctx.beginPath();
    if (ctx.roundRect) ctx.roundRect(x,y,width,32,16);
    else ctx.rect(x,y,width,32);
    ctx.fill();
    ctx.fillStyle=color; ctx.textAlign='center'; ctx.textBaseline='middle';
    ctx.fillText(text,x+width/2,y+16);
  }
  function leg(from,to,u,center,radius,color) {
    if (!from || !to || u <= 0) return;
    let pen=false;
    ctx.beginPath();
    for (let i=0; i<=80; i++) {
      const p=project(slerpPoint(from,to,u*i/80),center,radius);
      if (p.visible) {
        if (pen) ctx.lineTo(p.x,p.y);
        else ctx.moveTo(p.x,p.y);
      }
      pen=p.visible;
    }
    ctx.strokeStyle=color;
    ctx.lineWidth=2.5; ctx.shadowBlur=10; ctx.shadowColor=color; ctx.stroke(); ctx.shadowBlur=0;
    const packet=project(slerpPoint(from,to,u),center,radius);
    if (!packet.visible || u>=1) return;
    ctx.save();
    ctx.lineCap='round'; ctx.shadowColor=color; ctx.shadowBlur=12;
    let last=packet;
    const span=Math.min(u,.23,110/Math.max(1,radius*rad(angularDistance(from,to))));
    for(let k=1;k<=18;k++){
      const q=project(slerpPoint(from,to,u-k*span/18),center,radius);
      if (!q.visible) break;
      ctx.globalAlpha=(1-k/19)**1.5;ctx.lineWidth=6-k*.25;
      ctx.beginPath();ctx.moveTo(last.x,last.y);ctx.lineTo(q.x,q.y);ctx.stroke();
      last=q;
    }
    ctx.globalAlpha=1;circle(packet,8,color+'77',true);circle(packet,4.2,'#fff',true);
    ctx.restore();
  }
  function step(n,title,detail) {
    if (lastStep === n) return;
    lastStep=n;
    $('journey-step').textContent='0'+n+' / 03';
    $('journey-label').textContent=title;
    $('journey-detail').textContent=detail;
  }
  function edgeRadius() {
    if (!visitor || !edge) return wide;
    const separation=rad(angularDistance(visitor,edge));
    return Math.min(zoom,34500,Math.max(wide,size*.29/Math.max(.007,separation)));
  }
  function zoomBetween(a,b,u) { return a*Math.pow(b/a,u); }
  function animate(now) {
    if (!active) return;
    const age = now-opened;
    frameTotal++; sampleFrames++;
    if(now-sampleStart>650){
      const fps=1000*sampleFrames/(now-sampleStart);
      slow = fps < 24 && !document.hidden ? slow+1 : 0;
      // Keep desktop imagery and device density intact. Trim only the
      // mobile drawing buffer after two consecutive slow samples.
      if(mobile.matches && slow>=2 && quality===1){ quality=.8; resize(); }
      sampleFrames=0;sampleStart=now;
    }
    if (!started && (!renderer || renderer.ready(age))) started=now;
    const elapsed = started ? (now-started)/1000 : 0;
    const t = elapsed - Math.min(.65,Math.max(0,elapsed-1.9));
    progress.value=started ? .09+.91*Math.min(1,elapsed/9.3) : .09*Math.min(1,age/4200);
    if (t>=8.65) { complete(); return; }
    const first=visitor || edge || home;
    const via=edge || first;
    const a=seg(t,3.25,4.65), b=seg(t,5.05,6.72);
    const secondLeg = Math.max(rad(angularDistance(via,home)),.09);
    const nearView = edgeRadius();
    const farView = Math.min(size*2.2,Math.max(wide,size*.29/secondLeg));
    const center = t < 5.05 ? slerpPoint(first,via,a) : slerpPoint(via,home,b);
    // Begin with a slow globe turn while the close-up is in transit.
    // Stop short of an enlarged Blue Marble crop if satellite data is late.
    center.lon -= 24*(1-seg(t,0,.97))*Math.exp(-age/1250);
    const detail = !renderer ? 1 : renderer.landWeight(now);
    const target = zoomBetween(Math.min(zoom,mobile.matches ? 16500 : 34500),zoom,detail);
    let radius = zoomBetween(wide,Math.max(target,wide),seg(t,.18,1.82));
    radius = zoomBetween(radius,Math.min(target,nearView),seg(t,2.44,3.64));
    radius = zoomBetween(radius,farView,seg(t,4.52,5.42));
    radius = zoomBetween(radius,finish,seg(t,6.42,7.68));
    ctx.clearRect(0,0,w,h);
    if (renderer) renderer.draw(center,radius,now,t);
    else {
      // The route and the illustrated endpoints also work without WebGL.
      circle({x:cx,y:cy},radius,'#0e3957',true);
      for (let i=-80;i<=80;i+=20) {
        for (let j=-180;j<180;j+=20) {
          const p=project({lat:i,lon:j},center,radius);
          if (p.visible) circle(p,1.5,'#79abce',true);
        }
      }
    }
    const v=visitor && project(visitor,center,radius);
    const c=edge && project(edge,center,radius);
    const o=project(home,center,radius);
    if (t<3.25 && visitor) region(radius,data.accuracyKm,green,seg(t,.97,1.32)*(1-seg(t,2.75,3.25)));
    if (t>=6.72) region(radius,homeKm,blue,seg(t,6.72,7.34));
    if (edge) leg(visitor,edge,a,center,radius,green);
    leg(edge || visitor,home,b,center,radius,blue);
    const joined = v?.visible && c?.visible && Math.hypot(v.x-c.x,v.y-c.y)<38;
    if (t<6.2 && (!joined || t<3.34)) pin(v,green,t);
    if (t>=3.34 && t<6.72) pin(c,amber,t);
    if (t<3.34) {
      step(1,visitor ? data.location : 'Network location unavailable',data.note);
      label(v,originLabel,green);
    } else if (t<5.32) {
      step(2,edgeLabel+distance,edge ? (miles == null ? 'Approximate Cloudflare region.' : 'Straight-line distance between estimated network and edge locations.') : 'This edge location is unmapped. No guessed pin is shown.');
      label(c,'Cloudflare'+(data.cfColo ? ' · '+data.cfColo : ''),amber);
    } else {
      step(3,'Apache LXC','Cloudflare Tunnel connects to my self-hosted web server.');
      if (t>6.82) label(o,'Homelab',blue);
    }
    frame=requestAnimationFrame(animate);
  }
  let opened, hiddenAt=0;
  document.addEventListener('visibilitychange',()=>{
    if (!active) return;
    if (document.hidden) hiddenAt=performance.now();
    else if (hiddenAt) {
      const pause=performance.now()-hiddenAt;
      opened+=pause;
      if (started) started+=pause;
      sampleStart+=pause;
      hiddenAt=0;
    }
  });
  function stop() {
    active=false;
    cancelAnimationFrame(frame);
    renderer?.destroy(); renderer=null;
    window.removeEventListener('resize',resize);
  }
  function clearCanvas() {
    if (active) return;
    stars.width=stars.height=1;
    earth.width=track.width=earth.height=track.height=1;
  }
  function complete() {
    record('finish');
    progress.hidden=true; close.hidden=false;
    stop();
    stage.style.opacity='0';
    controls.hidden=caption.hidden=skip.hidden=true;
    end.hidden=false;
    journeyPath.textContent=[originLabel,edgeLabel,'Apache LXC'].join(' → ');
    end.querySelector('h2').focus({preventScroll:true});
    setTimeout(clearCanvas,550);
  }
  function play(explicitReplay) {
    stop();
    if (!dialog.open) {
      lastFocus=document.activeElement;
      dialog.showModal();
    }
    if (!photo.hasAttribute('src')) photo.src=photo.dataset.src;
    if (!ctx || (reduced.matches && !explicitReplay)) { complete(); return; }
    close.hidden=true;
    progress.value=0; progress.hidden=false;
    quality=1;slow=0;sampleFrames=frameTotal=0;
    active=true; started=0; lastStep=-1;
    end.hidden=credits.hidden=true; controls.hidden=caption.hidden=skip.hidden=false;
    stage.style.opacity='1'; dialog.scrollTop=0; skip.focus();
    resize();
    window.addEventListener('resize',resize);
    renderer=makeRenderer();
    opened=sampleStart=performance.now(); hiddenAt=document.hidden ? opened : 0;
    record("start");
    frame=requestAnimationFrame(animate);
  }
  photo.addEventListener('error',()=>{ photo.parentElement.hidden=true; });
  document.addEventListener('click',event=>{
    if (event.target.closest('[data-open-route]')) play(false);
  });
  close.addEventListener('click',()=>dialog.close());
  continueButton.addEventListener('click',()=>dialog.close());
  skip.addEventListener('click',()=>{ record('skip'); dialog.close(); });
  replay.addEventListener('click',()=>play(true));
  dialog.addEventListener('close',()=>{
    record('skip'); stop(); clearCanvas();
    lastFocus?.focus({preventScroll:true});
  });
  window.addEventListener('pagehide',()=>{ record('leave'); if (dialog.open) dialog.close(); stop(); });
  const nav = performance.getEntriesByType('navigation')[0];
  const internal = document.referrer.startsWith(location.origin+'/');
  let seen = internal;
  try {
    seen = sessionStorage.getItem('hmax-route-entry') === '1';
    sessionStorage.setItem('hmax-route-entry','1');
  } catch (_) { /* A same-site referrer also works with storage blocked. */ }
  if (shouldStart(nav?.type,seen,internal)) {
    autoVisit=!!ctx && !reduced.matches;
    play(false);
  }
})();
