import createGlobe from '/js/vendor/cobe/index.esm.js';

(function () {
  'use strict';

  var canvas = document.getElementById('metadata-cobe');
  var slot = document.getElementById('banner-globe-slot');
  var routeDataEl = document.getElementById('route-data');
  if (!canvas || !slot || !routeDataEl) return;

  var data = {};
  try { data = JSON.parse(routeDataEl.textContent || '{}'); } catch (e) {}

  var visitor = null;
  var lat = Number(data.lat), lon = Number(data.lon);
  if (data.lat != null && data.lon != null && Number.isFinite(lat) && Number.isFinite(lon)) visitor = [lat, lon];

  var COLOS = window.hmaxRoute.COLOS;
  var cloud = COLOS[String(data.cfColo || '').toUpperCase()] || null;
  var home = [window.hmaxRoute.home.lat, window.hmaxRoute.home.lon];

  var markers = [];
  var traffic24h = Array.isArray(data.traffic24h) ? data.traffic24h : [];
  var maxTraffic = traffic24h.reduce(function (max, point) {
    return Math.max(max, Number(point && point.count) || 0);
  }, 1);

  traffic24h.slice(0, 80).forEach(function (point) {
    var plat = Number(point && point.lat);
    var plon = Number(point && point.lon);
    var count = Number(point && point.count) || 1;
    if (!Number.isFinite(plat) || !Number.isFinite(plon)) return;
    var weight = Math.sqrt(count / maxTraffic);
    markers.push({
      location: [plat, plon],
      size: 0.018 + (0.038 * weight),
      color: [0.42, 0.72, 1.0]
    });
  });

  // Current request stays visually distinct from the 24h history.
  if (visitor) markers.push({ location: visitor, size: 0.055, color: [0.49, 0.91, 0.53] });
  if (cloud) markers.push({ location: cloud, size: 0.042, color: [0.64, 0.44, 0.97] });
  markers.push({ location: home, size: 0.047, color: [0.35, 0.65, 1.0] });

  var arcs = [];
  if (visitor && cloud) {
    arcs.push({ from: visitor, to: cloud, color: [0.49, 0.91, 0.53] });
    arcs.push({ from: cloud, to: home, color: [0.35, 0.65, 1.0] });
  } else if (visitor) {
    arcs.push({ from: visitor, to: home, color: [0.35, 0.65, 1.0] });
  }

  var globe = null;
  var raf = 0;
  var phi = 0;
  var destroyed = false;
  var mobileSpin = !!(window.matchMedia && window.matchMedia('(max-width: 820px)').matches);
  var spinStep = mobileSpin ? 0.0068 : 0.0038;

  const player = document.getElementById('journey');
  function start() {
    if (globe || destroyed) return;

    var rect = slot.getBoundingClientRect();
    var size = Math.max(150, Math.round(rect.width || 230));
    var dpr = Math.min(window.devicePixelRatio || 1, 1.75);

    globe = createGlobe(canvas, {
      devicePixelRatio: dpr,
      width: size,
      height: size,
      phi: phi,
      theta: 0.2,
      dark: 1,
      diffuse: 1.2,
      mapSamples: 16000,
      mapBrightness: 6.5,
      mapBaseBrightness: 0.0,
      baseColor: [0.30, 0.30, 0.30],
      markerColor: [0.49, 0.91, 0.53],
      glowColor: [0.18, 0.24, 0.34],
      scale: 1,
      offset: [0, 0],
      markers: markers,
      arcs: arcs,
      arcColor: [0.35, 0.65, 1.0],
      arcWidth: 0.4,
      arcHeight: 0.25,
      markerElevation: 0.02
    });

    slot.classList.add('cobe-ready');

    function animate() {
      if (destroyed) return;
      if (!document.hidden && !player.open && globe && globe.update) {
        phi += spinStep;
        globe.update({ phi: phi });
      }
      raf = requestAnimationFrame(animate);
    }
    raf = requestAnimationFrame(animate);
  }

  start();

  // A page kept in the back/forward cache resumes its existing animation.
  window.addEventListener('pagehide', function (event) {
    if (event.persisted) return;
    destroyed = true;
    if (raf) cancelAnimationFrame(raf);
    if (globe && globe.destroy) globe.destroy();
  });
})();