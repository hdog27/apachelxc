const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const {JSDOM} = require('jsdom');
const source = fs.readFileSync(require.resolve('../js/liquid-glass-webgl.js'),'utf8');

function setup(lab, width=390, flag=true) {
  const dom = new JSDOM('<body><main class="cyber-shell">'+
    '<article class="card"></article>'.repeat(30)+'</main></body>',{
    url:'https://example.org/'+(flag?'?glass=webgl':''),runScripts:'outside-only',pretendToBeVisual:true
  });
  const w=dom.window, d=w.document;
  if(lab) d.body.className='cyberlab';
  w.innerWidth=width; w.innerHeight=844;
  w.matchMedia=()=>({matches:width<=820});
  const frames=new Map(), stats={reads:0,draws:[],queries:0};
  let id=0, center, origin, image;
  w.requestAnimationFrame=f=>{frames.set(++id,f);return id};
  w.cancelAnimationFrame=n=>frames.delete(n);
  w.Image=class extends w.EventTarget{constructor(){super();image=this;this.naturalWidth=1200;this.naturalHeight=2400}};
  const gl=new Proxy({
    getParameter(){stats.queries++;return [8192,8192]},
    getUniformLocation(_,name){return name},
    getProgramParameter(){return true},getShaderParameter(){return true},
    uniform2f(name,x,y){if(name==='uGlassCenter')center=y;if(name==='uCanvasViewportOrigin')origin=y},
    drawArrays(){stats.draws.push(center+origin)}
  },{get:(obj,key)=>obj[key]||(()=>{})});
  w.HTMLCanvasElement.prototype.getContext=()=>gl;
  w.Element.prototype.getBoundingClientRect=function(){
    if(this.matches('article')){
      stats.reads++;
      return {left:12,top:80+Array.from(this.parentNode.children).filter(x=>x.matches('article')).indexOf(this)*400-w.scrollY,width:width-24,height:360};
    }
    if(this.matches('main'))return {left:0,top:80-w.scrollY,width,height:12000};
    return {left:0,top:0,width,height:w.innerHeight};
  };
  w.eval(source);
  d.dispatchEvent(new w.Event('DOMContentLoaded'));
  image.dispatchEvent(new w.Event('load'));
  function frame(){
    assert.equal(frames.size,1);
    const f=frames.values().next().value;frames.clear();stats.draws=[];f();
  }
  return {w,frames,stats,frame,canvas:d.querySelector('canvas')};
}

for (const lab of [true,false]) test((lab?'Cyber Lab':'Projects')+' culls cards, preserves positions and sleeps',()=>{
  const {w,frames,stats,frame,canvas}=setup(lab);
  frame();
  assert.equal(frames.size,0);
  const reads=stats.reads;
  for(const y of [0,180,690,3600,8700,11236,5012,12]){
    w.scrollY=y;
    for(let i=0;i<10;i++)w.dispatchEvent(new w.Event('scroll'));
    frame();
    assert.equal(frames.size,0);
    assert.ok(stats.draws.length<=5);
    for(let i=0;i<30;i++){
      const center=260+i*400-y;
      if(center+180>0 && center-180<w.innerHeight)assert.ok(stats.draws.includes(center));
    }
    assert.ok(canvas.height<=1268);
  }
  assert.equal(stats.reads,reads);
  assert.equal(stats.queries,1);
  w.innerHeight=700; w.dispatchEvent(new w.Event('resize'));frame();
  assert.ok(canvas.height<=1050);
  w.dispatchEvent(new w.PageTransitionEvent('pagehide',{persisted:true}));
  w.dispatchEvent(new w.PageTransitionEvent('pageshow',{persisted:true}));frame();
  w.close();
});
test('desktop and unflagged pages retain original animation loop',()=>{
  for(const [width,flag] of [[1280,true],[390,false]]){
    const {w,frames,frame}=setup(false,width,flag);
    frame();assert.equal(frames.size,1);w.close();
  }
});
