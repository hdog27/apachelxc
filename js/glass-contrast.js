// Sample a tiny copy of the fixed wallpaper, never the WebGL framebuffer.
// Read only visible text positions and batch shadow changes after layout.
(() => {
  const wallpaper = new Image();
  const grid = document.createElement('canvas');
  grid.width=128; grid.height=96;
  const g=grid.getContext('2d',{willReadFrequently:true});
  if(!g) return;
  const visible=new Set();
  let pixels, pending=false;
  function sample(){
    const scale=Math.max(innerWidth/wallpaper.width,innerHeight/wallpaper.height);
    const w=innerWidth/scale,h=innerHeight/scale;
    g.drawImage(wallpaper,(wallpaper.width-w)/2,(wallpaper.height-h)/2,w,h,0,0,128,96);
    pixels=g.getImageData(0,0,128,96).data;
    queue();
  }
  function paint(){
    pending=false;
    if(!pixels || document.querySelector('#journey[open]')) return;
    const changes=[];
    for(const node of visible){
      if(!node.isConnected){visible.delete(node);continue;}
      const r=node.getBoundingClientRect();
      if(!r.width || !r.height) continue;
      let bright=false;
      const l=Math.max(0,Math.floor((r.left-6)*128/innerWidth));
      const right=Math.min(128,Math.ceil((r.right+6)*128/innerWidth));
      const bottom=Math.min(96,Math.ceil((r.bottom+6)*96/innerHeight));
      for(let y=Math.max(0,Math.floor((r.top-6)*96/innerHeight));y<bottom&&!bright;y++){
        for(let x=l;x<right;x++){
          const i=(y*128+x)*4;
          if(pixels[i]*.21+pixels[i+1]*.72+pixels[i+2]*.07>162){bright=true;break;}
        }
      }
      if(bright!==node.classList.contains('bright-backdrop')) changes.push([node,bright]);
    }
    for(const [node,on] of changes) node.classList.toggle('bright-backdrop',on);
  }
  function queue(){
    if(!pending){pending=true;requestAnimationFrame(paint);}
  }
  if(!window.IntersectionObserver) return;
  const watched=new IntersectionObserver(entries=>{
    for(const entry of entries){
      if(entry.isIntersecting) visible.add(entry.target);
      else visible.delete(entry.target);
    }
    queue();
  });
  function track(root){
    root.querySelectorAll('h1,h2,h3,p,dt,dd,li,summary,figcaption,.flank-item,.noise-stats div,.ip-highlight').forEach(node=>{
      if(node.closest('.card,.panel,.identity-hero')) watched.observe(node);
    });
  }
  wallpaper.onload=()=>{
    sample();track(document);
    let timer=0;
    addEventListener('scroll',()=>{
      if(innerWidth>820) return queue();
      if(!timer) timer=setTimeout(()=>{timer=0;queue();},80);
    },{passive:true});
    addEventListener('resize',sample);
    document.getElementById('journey')?.addEventListener('close',queue);
    document.addEventListener('htmx:afterSwap',event=>track(event.target));
  };
  wallpaper.src='/images/liquid-glass-test-bg.jpg';
})();
