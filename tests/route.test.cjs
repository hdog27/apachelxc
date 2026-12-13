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
