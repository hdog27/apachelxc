const { test } = require('node:test');
const assert = require('node:assert/strict');
const route = require('../js/route-geometry.js');

test('the camera respects network uncertainty and keeps a separate 200-mile origin', () => {
  const zoom = data => route.visitorScale(390,844,data);
  assert.ok(zoom({accuracyKm:5}) > 34 * 390);
  assert.ok(zoom({accuracyKm:50}) > zoom({accuracyKm:250}));
  assert.ok(zoom({accuracyKm:50}) > zoom({accuracyKm:null}));
  assert.ok(zoom({accuracyKm:5,conflict:true}) < zoom({accuracyKm:null}));
  assert.equal(route.homeKm / 1.609344,200);
  assert.ok(route.homeScale(390,844) < zoom({accuracyKm:50}));
});

test('the fine tile overfills both axes, including portrait phones', () => {
  const point = {lat:41.8,lon:-71.4};
  for (const [w,h] of [[390,844],[1440,900],[844,390]]) {
    const radius=route.visitorScale(w,h,{accuracyKm:25});
    const levels=route.tiles(point,w,h,radius);
    assert.ok(levels.length >= 2);
    const [x,y,span]=levels.at(-1).bounds;
    const width=2*Math.asin(w/(2*radius*Math.cos(route.rad(point.lat))))*180/Math.PI;
    const height=2*Math.asin(h/(2*radius))*180/Math.PI;
    assert.ok(x < point.lon-width/2 && x+span > point.lon+width/2);
    assert.ok(y < point.lat-height/2 && y+span > point.lat+height/2);
    assert.ok(levels[0].bounds[2] > span);
    assert.ok(levels.at(-1).coverageScale*radius > 1.5);
    if (span <= 5.625) assert.equal(levels[0].bounds[2],90);
  }
});

test('polar and dateline tiles stay within valid WMS bounds, missing locations use no tiles', () => {
  assert.deepEqual(route.tiles(null,390,844,10000),[]);
  for (const lat of [89,-89,0]) for (const lon of [179.9,-179.9,0]) {
    for (const {bounds:[x,y,s],url} of route.tiles({lat,lon},390,844,14000)) {
      assert.ok(x>=-180 && x+s<=180 && y>=-90 && y+s<=90);
      assert.match(url,/^\/partials\/earth-region\?z=[1-6]&x=\d+&y=\d+$/);
    }
  }
});

test('great-circle paths cross the dateline and handle overlapping endpoints', () => {
  const a={lat:0,lon:179}, b={lat:0,lon:-179};
  assert.equal(Math.abs(route.slerpPoint(a,b,.5).lon),180);
  assert.ok(Math.abs(route.slerpPoint(a,a,.75).lon-a.lon)<1e-6);
  assert.ok(Number.isFinite(route.slerpPoint(a,{lat:0,lon:-1},.5).lat));
});

test('desktop draws at native 4K density with a dedicated wide satellite crop', () => {
  assert.equal(route.renderScale(1920,1080,2,false), 2);
  assert.equal(route.renderScale(2834,1622,1.25,false), 1.25);
  assert.equal(route.renderScale(390,844,3,true), 2);
  assert.ok(route.renderScale(1440,900,2,true) < 2);
  const point = {lat:39.04,lon:-77.49,accuracyKm:20};
  for (const [w,h] of [[2834,1622],[1920,1080],[1366,768],[1280,1024]]) {
    const zoom = route.visitorScale(w,h,point,true);
    const land = route.closeUp(point,w,h,zoom);
    assert.match(land.url,/&q=land$/);
    const [x,y,dx,dy] = land.bounds;
    assert.equal(dx,2*dy);
    assert.ok(land.coverageScale*zoom>=1.24);
    const halfH = Math.asin(h/(2*zoom))*180/Math.PI;
    const halfW = Math.asin(w/(2*zoom*Math.cos(route.rad(point.lat+halfH))))*180/Math.PI;
    assert.ok(x < point.lon-halfW && x+dx > point.lon+halfW);
    assert.ok(y < point.lat-halfH && y+dy > point.lat+halfH);
    assert.ok(route.tiles(point,w,h,zoom,true).every(tile=>tile.url.endsWith('&q=hd')));
  }
  assert.ok(route.visitorScale(2834,1622,point,true)>route.visitorScale(2834,1622,point));
  assert.equal(route.closeUp(null,1920,1080,20000),null);
  assert.equal(route.closeUp({lat:89,lon:10},1920,1080,20000),null);
  assert.equal(route.closeUp(point,1920,1080,900),null);
});

test('entry works on any path without looping during site navigation', () => {
  assert.equal(route.shouldStart('navigate',false,false),true);
  assert.equal(route.shouldStart('navigate',false,true),true);
  assert.equal(route.shouldStart('navigate',true,false),true);
  assert.equal(route.shouldStart('navigate',true,true),false);
  assert.equal(route.shouldStart('reload',true,false),false);
  assert.equal(route.shouldStart('back_forward',true,false),false);
});

test('desktop crops fit different aspect ratios, stay on the grid and cover the feather', () => {
  const p = {lat:39.04,lon:-77.49,accuracyKm:20};
  for (const [w,h,shape] of [[3072,1728,'wide'],[1170,1622,'square'],[920,1920,'tall']]) {
    const zoom = route.visitorScale(w,h,p,true);
    const tile = route.closeUp(p,w,h,zoom,2);
    const q = new URL(tile.url,'https://hmax.space').searchParams;
    assert.equal(q.get('shape'),shape);
    assert.equal(q.get('scale'),'2');
    const n = Number(q.get('n'));
    assert.equal(n%4,0);
    assert.ok(n>=16 && n<=256);
    const step = 180/(n*32);
    const dx = shape==='tall' ? 8 : 16, dy = shape==='wide' ? 8 : 16;
    assert.deepEqual(tile.bounds,[(Number(q.get('x'))-dx)*step-180,
      (Number(q.get('y'))-dy)*step-90,2*dx*step,2*dy*step]);
    const [x,y,sx,sy] = tile.bounds;
    const halfH = Math.asin(h/(2*zoom))*180/Math.PI;
    const halfW = Math.asin(w/(2*zoom*Math.cos(route.rad(p.lat+halfH))))*180/Math.PI;
    assert.ok(Math.min(p.lon-halfW-x,x+sx-p.lon-halfW) >= sx/16);
    assert.ok(Math.min(p.lat-halfH-y,y+sy-p.lat-halfH) >= sy/16);
  }
});

test('satellite crops stay inside world bounds near the dateline', () => {
  for (const lat of [-74,0,74]) for (const lon of [-179.99,179.99]) {
    const tile = route.closeUp({lat,lon},1920,1080,90000,2);
    const [x,y,dx,dy] = tile.bounds;
    assert.ok(x >= -180 && y >= -90 && x+dx <= 180.000001 && y+dy <= 90.000001);
  }
});

test('phone close-ups use a fitted satellite crop and keep the server view broad', () => {
  const p = {lat:39.04,lon:-77.49,accuracyKm:20};
  const zoom=route.visitorScale(390,844,p);
  const crop=route.closeUp(p,390,844,zoom,0);
  assert.match(crop.url,/shape=tall&scale=0&/);
  assert.ok(crop.coverageScale*zoom > 1.2);
  assert.equal(route.closeUp(route.home,390,844,route.homeScale(390,844),0),null);
});

test('the Houston-to-DFW pan has a satellite crop across both ends and the midpoint', () => {
  const houston = {lat:29.76, lon:-95.37};
  const [lat, lon] = route.COLOS.DFW;
  const dfw = {lat, lon};
  const width = 402;
  const height = 681;
  const radius = width * .29 / route.rad(route.angularDistance(houston,dfw));
  const crop = route.edgeCloseUp(houston,dfw,width,height,radius,1);
  const [left, bottom, lonSpan, latSpan] = crop.bounds;
  const padding = 1/16;
  const halfHeight = Math.asin(height/(2*radius)) * 180/Math.PI;
  for (const point of [houston, route.slerpPoint(houston,dfw,.5), dfw]) {
    const halfWidth = Math.asin(width/(2*radius*Math.cos(route.rad(point.lat+halfHeight)))) * 180/Math.PI;
    assert.ok(point.lon-halfWidth > left+padding*lonSpan);
    assert.ok(point.lon+halfWidth < left+(1-padding)*lonSpan);
    assert.ok(point.lat-halfHeight > bottom+padding*latSpan);
    assert.ok(point.lat+halfHeight < bottom+(1-padding)*latSpan);
  }
  assert.ok(crop.coverageScale*radius > 1.2);
});
