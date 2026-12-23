(() => {
  'use strict';
  if (!document.documentElement.hasAttribute('data-fixed')) return;
  const media = matchMedia('(max-width:820px)');
  const wall = document.querySelector('#wall');
  const lens = document.querySelector('.lens');
  const error = document.querySelector('#error');
  const image = new Image();
  const radius = 24, bezel = 56, cap = 30, steps = 8, interval = 3.6;
  const clamp = t => Math.max(0, Math.min(1, t));
  const smooth = t => clamp(t) ** 2 * (3 - 2 * clamp(t));
  const height = t => (1 - (1 - t) ** 4) ** .25;

  // Same shoulder, finite difference, thickness and IOR as liquid-glass-webgl.js.
  // Compress the large near-edge values continuously instead of clipping a plateau.
  function bend(depth) {
    const t = clamp(Math.max(.25, depth) / bezel);
    const h = height(t);
    const slope = (height(clamp(t + .001)) - h) * 1000 * 68 / bezel;
    const refracted = Math.asin(Math.sin(Math.atan(slope)) / 3.15);
    const raw = h * 68 * (slope - Math.tan(refracted));
    return cap * raw / (cap + raw);
  }

  function canvas(w, h) {
    const c = document.createElement('canvas');
    c.width = w;
    c.height = h;
    return c;
  }

  // Only the straight sides have invariant sampling coordinates during a vertical fling.
  // Draw columns from a cover-cropped image. No cross-origin pixel reads or exports.
  function sides(view, box) {
    const wrap = document.createElement('div');
    wrap.className = 'sides';
    const scale = Math.max(view.width / image.naturalWidth, view.height / image.naturalHeight);
    const dx = (image.naturalWidth - view.width / scale) / 2;
    const dy = (image.naturalHeight - view.height / scale) / 2;
    const dpr = Math.min(devicePixelRatio || 1, 2);
    const cols = Math.round(bezel * dpr);
    const rows = Math.round(view.height * dpr);
    for (const sign of [1, -1]) {
      const edge = sign === 1 ? box.left : box.right;
      const strip = canvas(cols, rows);
      strip.style.left = (sign === 1 ? edge : edge - bezel) + 'px';
      strip.style.width = bezel + 'px';
      const ctx = strip.getContext('2d');
      for (let i = 0; i < cols; i++) {
        const depth = (i + .5) * bezel / cols;
        const sample = edge + sign * (depth + bend(depth));
        const width = bezel / cols / scale;
        ctx.drawImage(image, dx + sample / scale - width / 2, dy, width, view.height / scale,
          sign === 1 ? i : cols - 1 - i, 0, 1, rows);
      }
      wrap.append(strip);
    }
    return wrap;
  }

  // Compute masks from the rounded rectangle's distance and normal. Where the
  // normal turns horizontal, hand the corner back to the prewarped side.
  function verticalShift(x, y, width) {
    const side = Math.min(x, width - x);
    const a = Math.max(0, radius - side);
    const b = Math.max(0, radius - y);
    const length = Math.hypot(a, b);
    const straight = smooth((side - y + 12) / 24);
    const radial = smooth(b / (a + b || 1));
    const mix = smooth(length / 12);
    const weight = straight + (radial - straight) * mix;
    const depth = length ? radius - length : Math.min(side, y);
    return { shift: bend(depth), weight };
  }

  function bands(width) {
    const result = document.createDocumentFragment();
    const w = Math.round(width * 1.5), h = bezel * 2;
    const mask = canvas(w, h);
    const ctx = mask.getContext('2d');
    const pixels = ctx.createImageData(w, h);
    const mirrored = ctx.createImageData(w, h);
    const shifts = new Float32Array(w * h);
    const weights = new Float32Array(w * h);
    for (let i = 0; i < shifts.length; i++) {
      const sample = verticalShift((i % w + .5) * width / w, (Math.floor(i / w) + .5) / 2, width);
      shifts[i] = sample.shift / interval;
      weights[i] = sample.weight;
    }
    // Stack in increasing order. At each point only two neighboring samples
    // contribute. Reuse each mask for the corresponding bottom reflection.
    for (let k = 1; k <= steps; k++) {
      for (let i = 0; i < shifts.length; i++) {
        // Source-over compensation preserves the side contribution at corners.
        const coverage = weights[i] * Math.max(0, 1 - Math.abs(shifts[i] - k));
        const above = weights[i] * clamp(shifts[i] - k);
        pixels.data[4 * i + 3] = above >= 1 ? 255 : Math.round(255 * coverage / (1 - above));
      }
      ctx.putImageData(pixels, 0, 0);
      const top = mask.toDataURL();
      const stride = 4 * w;
      for (let row = 0; row < h; row++) {
        mirrored.data.set(pixels.data.subarray(row * stride, (row + 1) * stride), (h - row - 1) * stride);
      }
      ctx.putImageData(mirrored, 0, 0);
      const bottom = mask.toDataURL();
      for (const sign of [-1, 1]) {
        const band = document.createElement('div');
        band.className = 'band';
        band.style.height = bezel + 'px';
        band.style.top = sign === 1 ? 'auto' : '0';
        band.style.bottom = sign === 1 ? '0' : 'auto';
        band.style.setProperty('--dy', (sign * interval * k) + 'px');
        band.style.setProperty('--mask', 'url("' + (sign === 1 ? bottom : top) + '")');
        result.append(band);
      }
    }
    return result;
  }

  let lastWidth = 0, key = '';
  function bake() {
    if (!media.matches || !image.naturalWidth) return;
    const view = wall.getBoundingClientRect(), box = lens.getBoundingClientRect();
    if (!view.height || !box.width) return;
    const next = [box.width, box.left, view.width, view.height, devicePixelRatio].join('/');
    if (next === key) return;
    try {
      const pair = sides(view, box);
      if (lastWidth !== box.width) {
        lens.replaceChildren(pair, bands(box.width));
        lastWidth = box.width;
      } else {
        lens.firstElementChild.replaceWith(pair);
      }
      key = next;
      error.hidden = true;
    } catch (e) {
      error.hidden = false;
      console.error(e);
    }
  }
  image.onload = () => {
    bake();
    // Observe layout boxes, never scroll or visualViewport events.
    const observer = new ResizeObserver(bake);
    observer.observe(wall);
    observer.observe(lens);
  };
  image.onerror = () => { error.hidden = false; };
  function start() {
    if (media.matches && !image.src) image.src = 'https://hmax.space/images/liquid-glass-test-bg.jpg?v=5';
  }
  media.addEventListener('change', start);
  start();
})();
