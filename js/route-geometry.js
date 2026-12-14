// Shared by the small Cobe globe and the request player.
// Edge codes mark representative metropolitan areas.
(function () {
  'use strict';
  var COLOS = {
    EWR:[40.6895,-74.1745], BOS:[42.3656,-71.0096], IAD:[38.9531,-77.4565], JFK:[40.6413,-73.7781],
    ATL:[33.6407,-84.4277], ORD:[41.9742,-87.9073], DFW:[32.8998,-97.0403], DEN:[39.8561,-104.6737],
    LAX:[33.9416,-118.4085], SFO:[37.6213,-122.3790], SEA:[47.4502,-122.3088], PHX:[33.4342,-112.0116],
    MIA:[25.7959,-80.2870], YYZ:[43.6777,-79.6248], YUL:[45.4706,-73.7408], YVR:[49.1947,-123.1792],
    MEX:[19.4361,-99.0719], LIM:[-12.0219,-77.1143], BOG:[4.7016,-74.1469], GRU:[-23.4356,-46.4731],
    GIG:[-22.8090,-43.2506], SCL:[-33.3929,-70.7858], EZE:[-34.8222,-58.5358],
    LHR:[51.4700,-0.4543], LGW:[51.1537,-0.1821], AMS:[52.3105,4.7683], FRA:[50.0379,8.5622],
    CDG:[49.0097,2.5479], MAD:[40.4983,-3.5676], MXP:[45.6306,8.7281], FCO:[41.8003,12.2389],
    WAW:[52.1672,20.9679], ARN:[59.6519,17.9186], HEL:[60.3172,24.9633], DUB:[53.4213,-6.2701],
    ZRH:[47.4581,8.5555], VIE:[48.1103,16.5697], IST:[41.2753,28.7519],
    DXB:[25.2532,55.3657], DOH:[25.2731,51.6081], JNB:[-26.1337,28.2420], CPT:[-33.9700,18.5972],
    NRT:[35.7720,140.3929], HND:[35.5494,139.7798], ICN:[37.4602,126.4407], HKG:[22.3080,113.9185],
    SIN:[1.3644,103.9915], BKK:[13.6900,100.7501], BOM:[19.0896,72.8656], DEL:[28.5562,77.1000],
    SYD:[-33.9399,151.1753], MEL:[-37.6690,144.8410], AKL:[-37.0082,174.7850]
  };
  function clamp(v, a, b) { return Math.max(a, Math.min(b, v)); }
  function ease(t) { return t*t*t*(t*(t*6-15)+10); }
  function seg(t, a, b) { return ease(clamp((t-a)/(b-a), 0, 1)); }
  function rad(v) { return v * Math.PI / 180; }
  function deg(v) { return v * 180 / Math.PI; }

  function toVec(p) {
    var la=rad(p.lat), lo=rad(p.lon), c=Math.cos(la);
    return [c*Math.cos(lo), c*Math.sin(lo), Math.sin(la)];
  }
  function norm(v) {
    var m=Math.sqrt(v[0]*v[0]+v[1]*v[1]+v[2]*v[2]) || 1;
    return [v[0]/m,v[1]/m,v[2]/m];
  }
  function dot(a,b) { return a[0]*b[0]+a[1]*b[1]+a[2]*b[2]; }
  function cross(a,b) { return [a[1]*b[2]-a[2]*b[1],a[2]*b[0]-a[0]*b[2],a[0]*b[1]-a[1]*b[0]]; }
  function fromVec(v) {
    v=norm(v);
    return {lat:deg(Math.asin(clamp(v[2],-1,1))),lon:deg(Math.atan2(v[1],v[0]))};
  }
  function angularDistance(a,b) {
    return Math.acos(clamp(dot(toVec(a),toVec(b)),-1,1)) * 180 / Math.PI;
  }
  function slerpPoint(a,b,t) {
    var va=toVec(a), vb=toVec(b), d=clamp(dot(va,vb),-1,1);
    if (d>.9995) {
      return fromVec([va[0]+(vb[0]-va[0])*t,va[1]+(vb[1]-va[1])*t,va[2]+(vb[2]-va[2])*t]);
    }
    if (d<-.99999999) {
      var helper=Math.abs(va[2])<.9?[0,0,1]:[0,1,0];
      var axis=norm(cross(va,helper));
      var ang=Math.PI*t,c=Math.cos(ang),s=Math.sin(ang);
      var axv=cross(axis,va),adv=dot(axis,va)*(1-c);
      return fromVec([
        va[0]*c+axv[0]*s+axis[0]*adv,
        va[1]*c+axv[1]*s+axis[1]*adv,
        va[2]*c+axv[2]*s+axis[2]*adv
      ]);
    }
    var omega=Math.acos(d), so=Math.sin(omega);
    var s0=Math.sin((1-t)*omega)/so, s1=Math.sin(t*omega)/so;
    return fromVec([va[0]*s0+vb[0]*s1,va[1]*s0+vb[1]*s1,va[2]*s0+vb[2]*s1]);
  }

  // Only the visitor camera adapts to IP accuracy. Do not derive the
  // destination or its camera from visitor data, hostname or geolocation.
  const home = Object.freeze({ lat: 44.47, lon: -71.57 });
  const homeKm = 200 * 1.609344;
  function visitorScale(width, height, data, desktop = false) {
    const small = Math.min(width, height);
    if (data.conflict) return small * .68;
    if (!data.accuracyKm) return small * 1.35;
    // Respect the footprint of the source imagery, even with a tiny radius.
    return Math.min(desktop ? 155000 : 70000, small * .255 / Math.sin(Math.max(1, data.accuracyKm) / 6371));
  }
  function homeScale(width, height) {
    return Math.min(114, Math.min(width, height) * .21) / Math.sin(homeKm / 6371);
  }

  function renderScale(width, height, dpr, mobile) {
    const area = Math.max(1, width * height);
    if (mobile) return Math.min(dpr || 1, 2, Math.sqrt(3700000 / area));
    // Full device pixels through 4K/5K. Keep each canvas within GPU limits.
    return Math.min(dpr || 1, Math.sqrt(16777216 / area), 8192 / Math.max(width, height, 1));
  }
  // Snap the overlapping levels to eighths of a tile.
  function tiles(point, width, height, radius, desktop = false) {
    if (!point || radius <= Math.hypot(width, height) / 2) return [];
    const latSpan = 2 * deg(Math.asin(height / (2 * radius)));
    const extreme = Math.min(89, Math.abs(point.lat) + latSpan / 2);
    const lonSpan = 2 * deg(Math.asin(Math.min(1, width / (2 * radius * Math.cos(rad(extreme))))));
    const ideal = Math.log2(180 / (1.65 * Math.max(latSpan, lonSpan)));
    const z = clamp(Math.floor(ideal), 1, 6);
    const levels = z === 1 ? [z] : [Math.max(1, z - 2), z];
    // An 8K globe already resolves a 90-degree span at 2048 pixels.
    // Keep the next desktop level closer for the flight to the edge.
    if (z >= 5) levels.unshift(desktop ? 2 : 1);
    return levels.map(level => {
      const units = 8 << level;
      const step = 180 / units;
      const x = clamp(Math.round((point.lon + 180) / step), 4, 2 * units - 4);
      const y = clamp(Math.round((point.lat + 90) / step), 4, units - 4);
      return {
        url: '/partials/earth-region?z=' + level + '&x=' + x + '&y=' + y + (desktop ? '&q=hd' : ''),
        bounds: [(x - 4) * step - 180, (y - 4) * step - 90, step * 8, step * 8],
        // Fade based on coverage of both axes, not just camera time.
        coverageScale: rad(step * 8) * Math.min(Math.cos(rad(point.lat)) / width, 1 / height)
      };
    });
  }

  // Fit a snapped Landsat crop to the projected viewport. Keep the three
  // aspect ratios and 32-step grid in sync with partials/earth-region.php.
  function closeUp(point, width, height, radius, scale = 1, minGrid = 16) {
    if (!point || Math.abs(point.lat) > 74 || radius <= Math.hypot(width, height)/2) return null;
    const latSpan = 2 * deg(Math.asin(height / (2 * radius)));
    const cosine = Math.cos(rad(Math.min(89, Math.abs(point.lat) + latSpan/2)));
    const lonSpan = 2 * deg(Math.asin(Math.min(1,width / (2 * radius * cosine))));
    const aspect = lonSpan / latSpan;
    const shape = aspect > 1.5 ? 'wide' : aspect < 2/3 ? 'tall' : 'square';
    const dx = shape === 'tall' ? 8 : 16;
    const dy = shape === 'wide' ? 8 : 16;
    // Allow half a grid step of center movement plus a 1/16 feather
    // on each edge. Bucket the results so neighboring views share a URL.
    const span = Math.max(lonSpan * (dx === 8 ? 2.72 : 1.25), latSpan * (dy === 8 ? 2.72 : 1.25));
    const n = Math.min(256, Math.floor(180 / span / 4) * 4);
    if (n < minGrid) return null;
    const units = 32 * n;
    const step = 180 / units;
    const x = clamp(Math.round((point.lon + 180) / step), dx, 2 * units - dx);
    const y = clamp(Math.round((point.lat + 90) / step), dy, units - dy);
    return {
      url: '/partials/earth-region?n=' + n + '&shape=' + shape + '&scale=' + scale +
        '&x=' + x + '&y=' + y + '&q=land',
      bounds: [(x - dx)*step - 180, (y - dy)*step - 90, step * 2 * dx, step * 2 * dy],
      coverageScale: rad(step * 2) * Math.min(dx * cosine / width, dy / height)
    };
  }

  function edgeCloseUp(visitor, edge, width, height, radius, scale) {
    if (!visitor || !edge) return null;
    const center = slerpPoint(visitor, edge, .5);
    // Include the entire camera pan, plus the viewport at each end.
    const pan = radius * rad(angularDistance(visitor, edge));
    return closeUp(center, width + pan, height + pan, radius, scale, 4);
  }

  function shouldStart(type, seen, internal) {
    // A direct or external entry can start a fresh visit in an existing tab.
    return type !== 'back_forward' && type !== 'reload' && (!seen || !internal);
  }
  const geometry = { COLOS, home, homeKm, visitorScale, homeScale, tiles, closeUp, edgeCloseUp, renderScale, shouldStart, clamp, seg, rad, angularDistance, slerpPoint };
  if (typeof module !== 'undefined') module.exports = geometry;
  else window.hmaxRoute = geometry;
})();
