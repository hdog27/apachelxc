// ==========================================================================
// main.js - shared client behaviour.
// Navigation is now real links (server-rendered active state), so no tab
// switching here. This handles the homelab rack hotspots and the projects
// README embeds; each block no-ops if its elements aren't on the page.
// ==========================================================================

// ---- Homelab rack hotspots -------------------------------------------------
document.querySelectorAll('.hotspot').forEach(function (spot) {
  function toggle(e) {
    e.stopPropagation();
    var wasOpen = spot.classList.contains('open');
    document.querySelectorAll('.hotspot.open').forEach(function (s) { s.classList.remove('open'); });
    if (!wasOpen) {
      spot.classList.add('open');
      var tip = spot.querySelector('.hotspot-tooltip');
      tip.style.left = '50%'; tip.style.right = 'auto'; tip.style.transform = 'translateX(-50%)';
      tip.style.bottom = '130%'; tip.style.top = 'auto';
      var rect = tip.getBoundingClientRect();
      var margin = 8;
      if (rect.left < margin) { tip.style.left = '0'; tip.style.transform = 'none'; }
      else if (rect.right > window.innerWidth - margin) { tip.style.left = 'auto'; tip.style.right = '0'; tip.style.transform = 'none'; }
      if (rect.top < margin) { tip.style.bottom = 'auto'; tip.style.top = '130%'; }
    }
  }
  spot.addEventListener('click', toggle);
  spot.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); toggle(e); } });
});
document.addEventListener('click', function () {
  document.querySelectorAll('.hotspot.open').forEach(function (s) { s.classList.remove('open'); });
});

(function () {
  const bar = document.querySelector('.hm-bar');
  const burger = bar.querySelector('.hm-burger');
  const drawer = document.querySelector('.hm-drawer');
  const scrim = document.querySelector('.hm-scrim');
  const lab = document.querySelector('.hm-lab');
  const more = lab.querySelector('button');
  const list = lab.querySelector('.hm-more');
  const desktop = matchMedia('(min-width:1024px)');

  for (const link of document.querySelectorAll('.top-nav .nav-btn')) {
    const copy = link.cloneNode(true);
    copy.classList.remove('nav-btn');
    if (copy.pathname === '/homelab' && list.querySelector('.active')) copy.classList.remove('active');
    drawer.appendChild(copy);
  }
  for (const link of document.querySelectorAll('.top-nav a.active,.hm-drawer a.active')) {
    if (link.pathname === location.pathname) link.setAttribute('aria-current', 'page');
  }
  function menu(open) {
    for (const el of [bar, drawer, scrim]) el.classList.toggle('open', open);
    drawer.inert = !open;
    burger.setAttribute('aria-expanded', String(open));
  }
  function submenu(open) {
    list.hidden = !open;
    more.setAttribute('aria-expanded', String(open));
  }
  more.addEventListener('click', () => submenu(list.hidden));
  document.addEventListener('click', e => {
    if (!lab.contains(e.target)) submenu(false);
  });
  lab.addEventListener('focusout', e => {
    if (!lab.contains(e.relatedTarget)) submenu(false);
  });
  burger.addEventListener('click', () => menu(drawer.inert));
  scrim.addEventListener('click', () => menu(false));
  drawer.querySelector('button').addEventListener('click', () => { menu(false); burger.focus(); });
  document.addEventListener('keydown', e => {
    if (e.key !== 'Escape') return;
    if (!drawer.inert) { menu(false); burger.focus(); }
    if (!list.hidden) { submenu(false); more.focus(); }
  });
  desktop.addEventListener('change', () => { menu(false); submenu(false); });
})();
