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

  // Autoplay muted project demos wherever browser policy permits.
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

// Mobile inline-video guard: keep project demos out of native fullscreen.
(function(){
  var isTouch = window.matchMedia && window.matchMedia('(hover: none), (pointer: coarse)').matches;
  if (!isTouch) return;
  document.querySelectorAll('video[data-autoplay-video]').forEach(function(video){
    video.muted = true;
    video.defaultMuted = true;
    video.playsInline = true;
    video.setAttribute('playsinline', '');
    video.setAttribute('webkit-playsinline', '');
    video.setAttribute('controlslist', 'nofullscreen noremoteplayback');
    video.setAttribute('disablepictureinpicture', '');
    video.controls = false;
    video.addEventListener('click', function(event){
      event.preventDefault();
      event.stopPropagation();
      if (video.paused) {
        var promise = video.play();
        if (promise && promise.catch) promise.catch(function(){});
      } else {
        video.pause();
      }
    });
  });
})();