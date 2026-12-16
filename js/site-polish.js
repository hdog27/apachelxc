(function(){
  // Move page-load / unique-visitor count near the top instead of burying it.
  try{
    var count=document.querySelector('.visit-counter');
    var hero=document.querySelector('.identity-hero');
    if(count&&hero){
      count.classList.add('visit-counter-top');
      hero.parentNode.insertBefore(count,hero.nextSibling);
    }
  }catch(e){}

  // NOTE: VPN kitty rendering intentionally lives only in /js/vpn-kitty.js.
  // Do not add another implementation here; multiple renderers were the cause
  // of the disappearing/glitching mascot.

  // On phones let the browser schedule muted inline autoplay. A gesture
  // anywhere on the page must never start all the native video players.
  if (window.matchMedia('(max-width: 820px), (hover: none), (pointer: coarse)').matches) {
    for (const video of document.querySelectorAll('video[data-autoplay-video]')) {
      if (!('playsInline' in video)) {
        video.autoplay = false;
        video.pause();
        continue;
      }
      video.playsInline = true;
      // Some embedded WebKit players still enter fullscreen on autoplay.
      // Allow fullscreen only after the viewer interacts with this player.
      let lastInteraction = -Infinity;
      const remember = () => { lastInteraction = performance.now(); };
      video.addEventListener('pointerdown', remember, true);
      video.addEventListener('keydown', remember, true);
      video.addEventListener('webkitbeginfullscreen', () => {
        if (performance.now() - lastInteraction < 1500) return;
        video.autoplay = false;
        video.pause();
        video.webkitExitFullscreen?.();
      });
    }
    return;
  }

  try{
    var videos=Array.prototype.slice.call(document.querySelectorAll('video[data-autoplay-video]'));
    var tryPlay=function(video){
      var p=video.play();
      if(p&&p.catch)p.catch(function(){});
    };
    videos.forEach(function(video){
      video.muted=true;
      video.defaultMuted=true;
      video.autoplay=true;
      video.loop=true;
      video.playsInline=true;
      video.setAttribute('muted','');
      video.setAttribute('autoplay','');
      video.setAttribute('loop','');
      video.setAttribute('playsinline','');
      video.setAttribute('webkit-playsinline','');
      if(video.readyState>=2) tryPlay(video);
      else video.addEventListener('canplay',function(){tryPlay(video);},{once:true});
    });
    var tryAll=function(){videos.forEach(tryPlay);};
    document.addEventListener('visibilitychange',function(){
      if(!document.hidden)tryAll();
    });
    window.addEventListener('pageshow',tryAll);
    document.addEventListener('touchstart',tryAll,{once:true,passive:true});
    document.addEventListener('pointerdown',tryAll,{once:true,passive:true});
  }catch(e){}
})();
