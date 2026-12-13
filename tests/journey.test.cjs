const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const { JSDOM } = require('jsdom');
const template = fs.readFileSync('includes/route.php','utf8');
const dialog = template.slice(template.indexOf('<dialog')).replace(/<\?=[\s\S]*?\?>/g,'');
const payload = JSON.stringify({lat:39,lon:-77,accuracyKm:20,cfColo:'IAD',vpn:true});
const url = 'https://hmax.space/projects?via=mail#project';

function openPage(reduced = false) {
  const dom = new JSDOM('<script type="application/json" id="route-data">'+payload+'</script>'+dialog,
    {runScripts:'outside-only',url,pretendToBeVisual:true});
  const w = dom.window;
  const $ = id => w.document.getElementById('journey'+(id ? '-'+id : ''));
  const modal = $();
  w.performance.getEntriesByType=()=>[{type:'navigate'}];
  w.matchMedia=q=>({matches: reduced && q.includes('reduced-motion')});
  modal.showModal=()=>{ modal.open=true; };
  modal.close=()=>{ modal.open=false; modal.dispatchEvent(new w.Event('close')); };
  w.HTMLCanvasElement.prototype.getContext=type=>type==='2d' ? new Proxy({},{get:()=>()=>({width:50})}) : null;
  w.requestAnimationFrame=cb=>{w.frame=cb;return 1;};
  for(const path of ['js/route-geometry.js','js/route-globe.js']) w.eval(fs.readFileSync(path,'utf8'));
  return {w, $, modal};
}

test('skip, replay, continue and late-bound triggers keep a deep link intact', () => {
  const {w, $, modal} = openPage();
  try {
    assert.ok(modal.open);
    assert.ok(!$('skip').hidden);
    $('skip').click();
    assert.ok(!modal.open);
    assert.equal(w.location.href,url);
    w.document.body.insertAdjacentHTML('beforeend','<button data-open-route>Watch</button>');
    w.document.querySelector('[data-open-route]').click();
    w.frame(1000); w.frame(11000);
    assert.equal(modal.querySelector('.journey-path').textContent,'Possible VPN exit → Cloudflare · IAD → Apache LXC');
    assert.ok(!modal.querySelector('.journey-end').hidden);
    $('replay').click();
    assert.ok(!$('skip').hidden);
    w.frame(1000); w.frame(11000);
    $('continue').click();
    assert.ok(!modal.open);
    assert.equal(w.location.href, url);
    w.document.body.insertAdjacentHTML('beforeend','<button data-open-route><span>Dots</span></button>');
    w.document.querySelector('[data-open-route] span').click();
    assert.ok(modal.open);
    $('close').click();
    assert.equal(w.location.href,url);
    assert.ok(!modal.open);
  } finally { w.close(); }
});

test('reduced motion starts with the rack and allows deliberate replay', () => {
  const {w, $, modal} = openPage(true);
  try {
    assert.ok(modal.open && $('skip').hidden);
    assert.ok(!modal.querySelector('.journey-end').hidden);
    $('replay').click();
    assert.ok(!$('skip').hidden);
    $('close').click();
    assert.equal(w.location.href,url);
  } finally { w.close(); }
});
