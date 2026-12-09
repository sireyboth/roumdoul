/* Blossom Swing — resources/views/invitations/templates/wedding/violet-black-wedding.blade.php (CSS: public/css/invitations/violet-black-wedding.css)

   Every [data-swing] garland is a little branch of nested .rr-bone pieces (one per flower cluster): the middle cluster
   is the root, each outer cluster hangs off its neighbour and turns round the joint they share. Angles are RELATIVE to
   the parent, so they add up along the branch: the ends swing widest and the motion rolls outward like a whip.

   Bloom: a garland starts as a folded bud (pieces small, turned in towards the middle) and opens outward from the
   middle when it first comes into view — each ring of the branch a beat later, overshooting its rest a little and
   settling back like a flower unfolding. Then it keeps breathing (a slow, slight open / close).

   Swing, per bone:
     · a breeze: three sines with unrelated periods (6.2 s, 3.7 s, 2.3 s) so the loop never visibly repeats; outer bones
       feel the same wind a little later (the wave travels down the branch), and the wind itself rises and falls (14 s);
     · plus a soft damped spring kicked by gusts: a tap, a finger brushing through, a fast scroll, opening, RSVP, «send
       love». A gust reaches the far pieces a little later than the near ones;
     · and a small skew that trails the angle, so the tips bend instead of tilting stiffly.
   Only garlands on screen are animated (and only they get will-change); nothing moves with reduced motion. */
(function () {
  'use strict';
  var root = document.querySelector('.rr');
  if (!root || !window.InviteKit) return;
  root.classList.add('js');

  var cover = document.getElementById('rr-cover');
  var kit = InviteKit({ root: root, cover: !!cover });
  window.__rrKit = kit;
  var reduce = kit.reduce;

  /* ───────── swing + bloom engine ───────── */
  var TAU = Math.PI * 2;
  var clamp01 = function (x) { return x < 0 ? 0 : x > 1 ? 1 : x; };
  var smooth = function (x) { x = clamp01(x); return x * x * (3 - 2 * x); };
  var bloomEase = function (x) {                 // gentle easeOutBack: opens ~6% past rest, settles back
    x = clamp01(x);
    var c = 1.2, u = x - 1;
    return 1 + (c + 1) * u * u * u + c * u * u;
  };
  var BLOOM_MS = 1700, RING_MS = 280;

  var swings = [].map.call(root.querySelectorAll('[data-swing]'), function (el) {
    var top = el.getAttribute('data-swing') === 'top';
    var bones = [].map.call(el.querySelectorAll('.rr-bone'), function (b) {
      var depth = parseInt(b.getAttribute('data-depth'), 10) || 0;
      var x = parseFloat(b.getAttribute('data-x'));
      return {
        el: b, petal: b.firstElementChild, depth: depth,
        side: parseInt(b.getAttribute('data-side'), 10) || 0,
        x: isNaN(x) ? .5 : x,
        amp: depth === 0 ? (top ? 2.6 : 1.8) : Math.max(1, (top ? 2.3 : 1.7) - (depth - 1) * .2),   // degrees, relative
        seed: Math.random() * 6, p: 0, v: 0, lag: 0, kicks: [], shown: -1
      };
    });
    return { el: el, top: top, bones: bones, visible: false, bloomAt: null, inCover: !!(cover && cover.contains(el)) };
  });

  var gust = function (sw, x0, strength) {
    if (reduce || !sw) return;
    var now = performance.now();
    sw.bones.forEach(function (b) {
      b.kicks.push({ at: now + b.depth * 140 + Math.abs(b.x - x0) * 200, f: strength * (2.4 + Math.random() * 1.1) });
    });
  };
  var gustAll = function (strength, onlyVisible) {
    swings.forEach(function (sw) { if (!onlyVisible || sw.visible) gust(sw, Math.random() < .5 ? 0 : 1, strength); });
  };
  var bloom = function (sw, delay) {
    if (sw.bloomAt !== null) return;
    sw.bloomAt = performance.now() + (delay || 0);
    // a soft rustle as it opens (silent until the guest's first tap, like every sfx)
    if (!sw.inCover) setTimeout(function () { rustle(.16); }, (delay || 0) + 150);
  };

  if (reduce || !swings.length) {
    root.classList.remove('rr-bud');
  } else {
    swings.forEach(function (sw) { sw.bones.forEach(function (b) { b.petal.style.opacity = '0'; }); });
    root.classList.remove('rr-bud');
    root.classList.add('rr-live');

    var setVisible = function (sw, on) {
      sw.visible = on;
      sw.el.classList.toggle('is-live', on);
      if (on && (sw.inCover || root.classList.contains('is-open'))) bloom(sw, sw.top ? 80 : 300);
    };
    if ('IntersectionObserver' in window) {
      var io = new IntersectionObserver(function (entries) {
        entries.forEach(function (e) {
          swings.forEach(function (sw) { if (sw.el === e.target) setVisible(sw, e.isIntersecting); });
        });
      }, { rootMargin: '60px 0px' });
      swings.forEach(function (sw) { io.observe(sw.el); });
    } else {
      swings.forEach(function (sw) { setVisible(sw, true); });
    }

    var last = performance.now(), t0 = last;
    var frame = function (now) {
      var dt = Math.min(.05, (now - last) / 1000);
      last = now;
      var t = (now - t0) / 1000;
      var breeze = .58 + .42 * Math.sin(t * TAU / 14 + 1.1);       // the wind itself comes and goes
      for (var k = 0; k < swings.length; k++) {
        var sw = swings[k];
        if (!sw.visible || sw.bloomAt === null) continue;
        var since = now - sw.bloomAt;
        for (var j = 0; j < sw.bones.length; j++) {
          var b = sw.bones[j];
          // bloom: this ring opens RING_MS after the one it hangs from
          var g = clamp01((since - b.depth * RING_MS) / BLOOM_MS);
          var open = bloomEase(g), settle = smooth(g);
          if (b.kicks.length) {
            for (var q = b.kicks.length - 1; q >= 0; q--) if (b.kicks[q].at <= now) { b.v += b.kicks[q].f; b.kicks.splice(q, 1); }
          }
          // soft spring: ~2 s period, settles in ~3.5 s (semi-implicit Euler, stable at any frame rate here)
          b.v += (-10 * b.p - 1.25 * b.v) * dt;
          b.p += b.v * dt;
          if (b.p > 2.6) { b.p = 2.6; b.v *= -.3; } else if (b.p < -2.6) { b.p = -2.6; b.v *= -.3; }
          var lt = t - b.depth * .42;                                  // outer pieces feel the wind later
          var wind = .55 * Math.sin(lt * TAU / 6.2 + b.seed * .3)
                   + .30 * Math.sin(lt * TAU / 3.7 + b.seed)
                   + .15 * Math.sin(lt * TAU / 2.3 + b.seed * 2);
          var a = b.amp * (wind * breeze + b.p) * (.25 + .75 * settle);
          var rot = sw.top ? -a : a;                                    // one wind direction for hanging + growing flowers
          b.lag += (rot - b.lag) * Math.min(1, dt * 2.4);
          var skew = (rot - b.lag) * .35;
          var unfurl = b.side ? -b.side * (sw.top ? 16 : 9) * (1 - settle) : 0;   // folded in towards the middle, opening out
          var breath = 1 + (b.depth ? .014 : .01) * Math.sin(t * TAU / 6.8 + b.seed);
          var scale = (.3 + .7 * open) * breath;
          b.el.style.transform = 'rotate(' + (rot + unfurl).toFixed(3) + 'deg) skewX(' + skew.toFixed(3) + 'deg) scale(' + scale.toFixed(4) + ')';
          var op = g >= .6 ? 1 : smooth(g / .6);
          if (op !== b.shown) { b.petal.style.opacity = op.toFixed(3); b.shown = op; }
        }
      }
      requestAnimationFrame(frame);
    };
    requestAnimationFrame(frame);
  }

  /* touch the flowers: a tap sends a gust from that spot, a finger / mouse brushing through stirs them */
  var lastRustle = 0;
  var rustle = function (vol) {
    var now = performance.now();
    if (now - lastRustle < 450) return;
    lastRustle = now;
    kit.sfx('rustle', vol);
  };
  swings.forEach(function (sw) {
    var lastX = null, lastT = 0;
    var at = function (e) { var r = sw.el.getBoundingClientRect(); return clamp01((e.clientX - r.left) / (r.width || 1)); };
    sw.el.addEventListener('pointerdown', function (e) {
      gust(sw, at(e), 1.1);
      rustle(.32);
      lastX = e.clientX; lastT = performance.now();
    });
    sw.el.addEventListener('pointermove', function (e) {
      var now = performance.now();
      if (lastX === null) { lastX = e.clientX; lastT = now; return; }
      var speed = Math.abs(e.clientX - lastX) / Math.max(16, now - lastT);   // px per ms
      lastX = e.clientX; lastT = now;
      if (speed > .6) { gust(sw, at(e), Math.min(.9, speed * .35)); rustle(.18); }
    });
    sw.el.addEventListener('pointerleave', function () { lastX = null; });
  });

  /* a fast scroll is a breath of wind for the garlands on screen */
  var lastScrollGust = 0;
  kit.onScroll(function (s) {
    var v = Math.abs(s.velocity), now = performance.now();
    if (v > 14 && now - lastScrollGust > 700) {
      lastScrollGust = now;
      gustAll(Math.min(.8, v / 60), true);
    }
  });

  /* ───────── gallery: dotted frames ─────────
     an SVG line of round dots (pink → gold) through the middle of each photo's mat, following its shape: rounded
     corners, or the arched top of the wide photos (CSS shrinks 999px radii so the top becomes a half circle the width
     of the box). Drawn in pixels and redrawn on resize, so the dots never stretch. */
  var dotSeq = 0, SVGNS = 'http://www.w3.org/2000/svg';
  var dotAccent = (getComputedStyle(root).getPropertyValue('--rr-accent') || '').trim() || '#e2bd6b';
  var drawDots = function (b) {
    var w = b.offsetWidth, h = b.offsetHeight;
    if (!w || !h) return;
    var svg = b.querySelector('svg.rr-dots');
    if (!svg) {
      var id = 'rr-dg' + (++dotSeq);
      svg = document.createElementNS(SVGNS, 'svg');
      svg.setAttribute('class', 'rr-dots');
      svg.setAttribute('aria-hidden', 'true');
      // the dots stay still; each stop's colour cycles rose → gold → pale gold → rose, a third of a cycle apart, so the
      // pink and gold slowly flow round the frame (none with reduced motion)
      var cycle = [dotAccent, '#d9b36c', '#f3d9a0', dotAccent].join(';');
      var stop = function (off, phase) {
        return '<stop offset="' + off + '" stop-color="' + dotAccent + '">'
          + (reduce ? '' : '<animate attributeName="stop-color" values="' + cycle + '" dur="6s" begin="-' + phase + 's" repeatCount="indefinite"/>')
          + '</stop>';
      };
      svg.innerHTML = '<defs><linearGradient id="' + id + '" gradientUnits="userSpaceOnUse">'
        + stop(0, 0) + stop(.5, 2) + stop(1, 4)
        + '</linearGradient></defs><path stroke="url(#' + id + ')"/>';
      b.appendChild(svg);
    }
    svg.setAttribute('viewBox', '0 0 ' + w + ' ' + h);
    var g = svg.querySelector('linearGradient');
    g.setAttribute('x1', 0); g.setAttribute('y1', 0); g.setAttribute('x2', w); g.setAttribute('y2', h);
    // a rounded rectangle 3.5px in (through the middle of the 7px mat); corner = the box's radius minus that inset
    // (wide photos 25px, the others 18px)
    var i = 3.5, c = (b.classList.contains('wide') ? 25 : 18) - i;
    var d = 'M' + (i + c) + ',' + i + 'H' + (w - i - c) + 'A' + c + ',' + c + ' 0 0 1 ' + (w - i) + ',' + (i + c)
      + 'V' + (h - i - c) + 'A' + c + ',' + c + ' 0 0 1 ' + (w - i - c) + ',' + (h - i)
      + 'H' + (i + c) + 'A' + c + ',' + c + ' 0 0 1 ' + i + ',' + (h - i - c)
      + 'V' + (i + c) + 'A' + c + ',' + c + ' 0 0 1 ' + (i + c) + ',' + i + 'Z';
    svg.querySelector('path').setAttribute('d', d);
  };
  var galBtns = root.querySelectorAll('.rr-gal button');
  galBtns.forEach(drawDots);
  if ('ResizeObserver' in window) {
    var ro = new ResizeObserver(function (entries) { entries.forEach(function (e) { drawDots(e.target); }); });
    galBtns.forEach(function (b) { ro.observe(b); });
  } else {
    addEventListener('resize', function () { galBtns.forEach(drawDots); });
  }

  /* ───────── desktop: full-width flower bands (head + foot) ─────────
     Along the top and bottom edges of the screen (on the cover and pinned on the page), a band of the three watercolour
     flowers (data-blooms: flower-1, flower-2 single blooms, flower-3 the bouquet) in a new random arrangement on every
     load: a back row of bouquets across the whole width (hanging upside down at the top, standing at the bottom) and a
     front row of single blooms between them, each with its own size, tilt, mirror and sway. They grow in from the edge
     (outward from the middle), sway, and wiggle with a rustle when tapped. Desktop only (same query as the CSS);
     rebuilt when the window width changes. */
  var bandSrc = (root.getAttribute('data-blooms') || '').split('|').filter(Boolean);
  var BAND_RATIO = [382 / 476, 308 / 390, 624 / 900];          // height / width of flower-1, -2, -3 (trimmed webp)
  var desk = window.matchMedia ? matchMedia('(min-width:900px) and (min-aspect-ratio:5/4)') : { matches: false };
  var bandEls = [].slice.call(root.querySelectorAll('[data-band]'));
  var rnd = function (a, b) { return a + Math.random() * (b - a); };
  var buildBand = function (band) {
    band.textContent = '';
    if (!desk.matches || bandSrc.length < 3) return;
    var top = band.getAttribute('data-band') === 'top';
    var W = band.offsetWidth || innerWidth;
    var base = Math.max(120, Math.min(200, W * .11));
    var items = [], x;
    for (x = -base * .2; x < W + base * .4; x += base * rnd(1, 1.25)) items.push({ x: x, n: 2, s: base * rnd(1.3, 1.55), back: true });
    for (x = base * rnd(.2, .5); x < W; x += base * rnd(.75, 1)) items.push({ x: x, n: Math.random() < .5 ? 0 : 1, s: base * rnd(.55, .8) });
    items.forEach(function (it) {
      var h = it.s * BAND_RATIO[it.n];
      var off = it.back ? rnd(.4, .55) : rnd(.28, .5);         // how much of the flower is past the screen edge
      var wrap = document.createElement('span');
      wrap.className = 'rr-band-fl' + (it.back ? ' is-back' : '');
      wrap.style.cssText = 'left:' + (it.x - it.s / 2).toFixed(1) + 'px;width:' + it.s.toFixed(1) + 'px;'
        + (top ? 'top:' : 'bottom:') + (-h * off).toFixed(1) + 'px;'
        + '--d:' + (Math.abs(it.x - W / 2) / W * 1.1 + rnd(0, .15)).toFixed(2) + 's;'
        + '--sw:' + rnd(5.5, 9).toFixed(1) + 's;--sd:' + (-rnd(0, 9)).toFixed(1) + 's;--sa:' + rnd(1.5, 3).toFixed(1) + 'deg';
      var img = document.createElement('img');
      img.src = bandSrc[it.n]; img.alt = ''; img.draggable = false; img.decoding = 'async';
      img.style.cssText = 'rotate:' + ((top ? 180 : 0) + rnd(-16, 16)).toFixed(1) + 'deg;scale:' + (Math.random() < .5 ? -1 : 1) + ' 1';
      wrap.appendChild(img);
      band.appendChild(wrap);
    });
  };
  var buildBands = function () { bandEls.forEach(buildBand); };
  buildBands();
  var bandW = innerWidth, bandTimer = 0;
  addEventListener('resize', function () {
    clearTimeout(bandTimer);
    bandTimer = setTimeout(function () { if (Math.abs(innerWidth - bandW) > 60) { bandW = innerWidth; buildBands(); } }, 250);
  });
  if (desk.addEventListener) desk.addEventListener('change', buildBands);
  // tap a flower in a band: it wiggles, with a rustle
  bandEls.forEach(function (band) {
    band.addEventListener('click', function (e) {
      var fl = e.target.closest ? e.target.closest('.rr-band-fl') : null;
      if (!fl || reduce) return;
      fl.classList.remove('is-tap'); void fl.offsetWidth; fl.classList.add('is-tap');
      rustle(.3);
    });
  });

  /* ───────── page parts (shared kit) ───────── */
  kit.words('[data-ik-words]');
  kit.lightbox();
  kit.countdown(document.getElementById('rr-count'));
  root.querySelectorAll('[data-copy]').forEach(function (b) {
    b.addEventListener('click', function () { kit.copy(b.getAttribute('data-copy'), 'បានចម្លងលេខគណនី ✓'); });
  });
  // taps on [data-sfx="tap"], the photo preview and the RSVP buttons already play their sounds inside the kit

  var thanks = document.getElementById('rr-rsvp-thanks');
  var rsvpCard = document.getElementById('rr-rsvp-card');
  kit.rsvp({
    opts: document.getElementById('rr-rsvp-opts'),
    form: document.getElementById('rr-rsvp-form'),
    note: document.getElementById('rr-rsvp-note'),
    url: root.getAttribute('data-rsvp-url') || null,
    onDone: function (status, ok) {
      if (!thanks) return;
      thanks.textContent = !ok ? 'មានបញ្ហាបន្តិច សូមព្យាយាមម្ដងទៀត' : (status === 'yes' ? 'សូមអរគុណ! រង់ចាំជួបលោកអ្នក ♥' : 'សូមអរគុណដែលបានជូនដំណឹង។');
      if (ok) {
        kit.sfx('rustle', .3);
        var r = thanks.getBoundingClientRect();
        kit.burst(r.left + r.width / 2, r.top);
        if (rsvpCard) gust(swings.filter(function (sw) { return rsvpCard.contains(sw.el); })[0], .5, 1.4);
      }
    }
  });

  /* finale: «send love» — a big gust through the last garlands, petals and hearts */
  var breezeBtn = document.getElementById('rr-breeze');
  if (breezeBtn) {
    breezeBtn.addEventListener('click', function () {
      kit.sfx('rustle', .4);
      kit.sfx('pop', .25);
      gustAll(1.6, true);
      var r = breezeBtn.getBoundingClientRect();
      kit.burst(r.left + r.width / 2, r.top, { n: 22 });
      if (window.InvFlowers) for (var i = 0; i < 3; i++) window.InvFlowers.drop(r.left + r.width / 2 + (i - 1) * 60, r.top - 40, 1);
    });
  }

  /* ───────── opening: «blossom burst» ─────────
     tap → gold rings burst from the button, a gust, the words float up and away, the garlands part →
     a pink-white light blooms out of the button and fills the screen while a spiral of petals and leaves flies out
     toward the camera → under the light the cover is swapped for the page → the floral frame glides (above the light)
     to its place in the hero → the light fades, the hero garlands bloom, hearts burst where the frame lands. */
  var bloomHero = function (d) {
    swings.forEach(function (sw) { if (!sw.inCover && sw.visible) bloom(sw, d + (sw.top ? 0 : 300)); });
  };
  // heroDelay: when the page's garlands start blooming (false = later, by whoever calls bloomHero)
  var start = function (heroDelay) {
    root.classList.add('is-open');
    kit.reveal('.ik-r');
    if (heroDelay !== false) bloomHero((heroDelay || 0) + 450);
  };
  if (!cover) { root.classList.add('rr-landed'); start(); return; }

  var make = function (cls, parent) { var e = document.createElement('i'); e.className = cls; parent.appendChild(e); return e; };
  var accent = (getComputedStyle(root).getPropertyValue('--rr-accent') || '').trim() || '#e2bd6b';

  // returns a Promise that resolves once the light covers the whole screen, and fade() to dissolve it
  var blossomBurst = function (x, y) {
    var W = innerWidth, H = innerHeight;
    var reach = Math.sqrt(Math.pow(Math.max(x, W - x), 2) + Math.pow(Math.max(y, H - y), 2));
    var fx = document.createElement('div');
    fx.className = 'rr-fx';
    fx.style.setProperty('--rr-accent', accent);
    document.body.appendChild(fx);
    var at = 'translate(' + x + 'px,' + y + 'px) ';

    // 1 · gold rings
    for (var i = 0; i < 3; i++) {
      make('rr-fx-ring', fx).animate([
        { transform: at + 'scale(.5)', opacity: .95 },
        { transform: at + 'scale(' + (5 + i * 3) + ')', opacity: 0 }
      ], { duration: 900 + i * 260, delay: i * 120, easing: 'cubic-bezier(.2,.7,.2,1)', fill: 'both' });
    }

    // 2 · the light blooms out of the button (a 100px disc scaled past the farthest corner)
    var glow = make('rr-fx-glow', fx);
    var k = reach / 50 * 1.12;
    var grow = glow.animate([
      { transform: at + 'scale(0)', opacity: .9 },
      { transform: at + 'scale(' + (k * .35) + ')', opacity: 1, offset: .45 },
      { transform: at + 'scale(' + k + ')', opacity: 1 }
    ], { duration: 900, delay: 260, easing: 'cubic-bezier(.6,0,.3,1)', fill: 'forwards' });

    // 3 · a spiral of petals (and a few leaves) flying out toward the camera
    var N = W < 600 ? 30 : 42;
    for (var p = 0; p < N; p++) {
      var leaf = p % 6 === 5;
      var el = make('rr-fx-petal' + (leaf ? ' leaf' : ''), fx);
      el.style.setProperty('--s', (leaf ? 12 : 16) + Math.random() * 16 + 'px');
      var a0 = p / N * Math.PI * 2 + Math.random() * .5;
      var swirl = 1.1 + Math.random() * .8;                         // how far round it curls on the way out
      var dist = reach * (.75 + Math.random() * .55);
      var pt = function (f, s, r, o) {
        var a = a0 + swirl * f, d = dist * f;
        return { transform: 'translate(' + (x + Math.cos(a) * d) + 'px,' + (y + Math.sin(a) * d) + 'px) rotate(' + r + 'deg) rotate3d(1,.6,0,' + (r * 1.6) + 'deg) scale(' + s + ')', opacity: o, offset: f };
      };
      var spin = (Math.random() < .5 ? -1 : 1) * (200 + Math.random() * 360);
      var big = 2.2 + Math.random() * 2.2;
      el.animate([pt(0, .2, 0, 0), pt(.12, .6, spin * .1, 1), pt(.55, big * .55, spin * .55, 1), pt(1, big, spin, 0)],
        { duration: 1500 + Math.random() * 700, delay: 180 + Math.random() * 420, easing: 'cubic-bezier(.25,.6,.3,1)', fill: 'both' });
    }

    return {
      covered: grow.finished,
      remove: function () { fx.remove(); }       // called once the flower wall hides it
    };
  };

  /* ───────── second act: «flower wall» ─────────
     after the blossom burst has landed: dozens of watercolour flowers
     (assets/head-flowers/flower-1…3.webp, one picked at random per flower) bloom open from the middle outward until they cover the whole screen,
     hold for a breath, then part from the centre (each drifting outward, turning and fading) under a last shower of
     petals, and the page is back. Resolves when the screen is clear. */
  var bloomSrc = (root.getAttribute('data-wall') || '').split('|').filter(Boolean);   // the romdoul flower (img-frame/romdoul.png)
  var bloomImgs = bloomSrc.map(function (s) { var im = new Image(); im.decoding = 'async'; im.src = s; return im; });   // warm the cache now
  var flowerWall = function (onCovered) {
    return new Promise(function (resolve) {
      if (!bloomSrc.length) { if (onCovered) onCovered(); resolve(); return; }
      var W = innerWidth, H = innerHeight;
      var wall = document.createElement('div');
      wall.className = 'rr-wall';
      wall.style.setProperty('--rr-accent', accent);
      var wash = make('rr-wall-wash', wall);
      var inner = make('rr-wall-inner', wall);                 // the camera: zooms in on the middle of the screen
      document.body.appendChild(wall);
      var cell = Math.max(W, H) / (W < 600 ? 6 : 6.5);
      var size = cell * 1.6;                                   // overlapping, so no gaps show
      var cx = W / 2, cy = H * .45;
      inner.style.transformOrigin = cx + 'px ' + cy + 'px';
      var flowers = [], maxD = 0;
      var dist = function (x, y) { return Math.sqrt(Math.pow(x - cx, 2) + Math.pow(y - cy, 2)); };
      // sizes: big + medium cover the screen (honeycomb); small + smallest flowers and leaves are scattered over them
      var tier = function () { return Math.random() < .45 ? 1.45 : (Math.random() < .6 ? 1.05 : .8); };
      var rows = Math.ceil(H / (cell * .86)) + 1;
      for (var r = 0; r < rows; r++) {
        var y = r * cell * .86;
        var off = r % 2 ? cell / 2 : 0;                         // honeycomb rows
        for (var x = -off; x < W + cell; x += cell) {
          var fx = x + (Math.random() - .5) * cell * .35, fy = y + (Math.random() - .5) * cell * .35;
          var t0 = tier();
          flowers.push({ x: fx, y: fy, d: dist(fx, fy), s: size * t0 * (.9 + Math.random() * .2), rot: Math.random() * 360, z: t0 > 1.2 ? 0 : 1 });
        }
      }
      var extra = Math.round(W * H / (cell * cell) * 2.2);    // the scattered small / smallest flowers + leaves
      for (var k = 0; k < extra; k++) {
        var ex = Math.random() * W, ey = Math.random() * H, rnd = Math.random();
        var f2 = { x: ex, y: ey, d: dist(ex, ey), rot: Math.random() * 360 };
        if (rnd < .3) { f2.leaf = true; f2.s = size * (.28 + Math.random() * .3); f2.z = 2 + (Math.random() < .5 ? 0 : 2); }
        else if (rnd < .65) { f2.s = size * (.4 + Math.random() * .12); f2.z = 3; }         // small
        else { f2.s = size * (.2 + Math.random() * .1); f2.z = 4; }                         // smallest
        flowers.push(f2);
      }
      flowers.forEach(function (f) { maxD = Math.max(maxD, f.d); });
      flowers.sort(function (a, b) { return a.z - b.z || b.d - a.d; });   // big ones underneath, small + leaves on top
      var leafSrc = 'data:image/svg+xml;utf8,' + encodeURIComponent('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 40 80"><defs><linearGradient id="g" x1="0" x2="1"><stop offset="0" stop-color="#6f8a3c"/><stop offset="1" stop-color="#3f5a22"/></linearGradient></defs><path d="M20 2C36 22 38 54 20 78 2 54 4 22 20 2z" fill="url(#g)"/><path d="M20 8V76" stroke="#c9d78f" stroke-width="1.6" stroke-linecap="round" opacity=".7"/></svg>');
      flowers.forEach(function (f) {
        // a flower is the romdoul image; a leaf is a small green leaf; each keeps its own shape (not squared)
        var n = Math.floor(Math.random() * bloomSrc.length);
        var src = bloomImgs[n];
        var ratio = f.leaf ? 2 : (src.naturalWidth && src.naturalHeight ? src.naturalHeight / src.naturalWidth : .75);
        var w = f.leaf ? f.s * .5 : f.s;
        var img = document.createElement('img');
        img.src = f.leaf ? leafSrc : bloomSrc[n];
        img.alt = '';
        img.className = 'rr-wall-flower';
        img.style.width = w + 'px';
        img.style.height = w * ratio + 'px';
        img.style.left = (f.x - w / 2) + 'px';
        img.style.top = (f.y - w * ratio / 2) + 'px';
        inner.appendChild(img);
        f.el = img;
        var t = f.d / maxD;
        // every flower starts as a tiny bud in the middle of the screen, then blooms outward to its place (nearest first)
        var dx = cx - f.x, dy = cy - f.y;
        f.el.animate([
          { transform: 'translate(' + dx + 'px,' + dy + 'px) rotate(' + (f.rot - 90) + 'deg) scale(0)', opacity: 0 },
          { transform: 'translate(' + dx * .55 + 'px,' + dy * .55 + 'px) rotate(' + (f.rot - 40) + 'deg) scale(.35)', opacity: 1, offset: .25 },
          { transform: 'translate(' + (-dx * .06) + 'px,' + (-dy * .06) + 'px) rotate(' + (f.rot + 8) + 'deg) scale(1.12)', opacity: 1, offset: .75 },
          { transform: 'translate(0,0) rotate(' + f.rot + 'deg) scale(1)', opacity: 1 }
        ], { duration: 1000 + Math.random() * 250, delay: t * 750 + Math.random() * 140, easing: 'cubic-bezier(.25,.75,.3,1)', fill: 'both' });
      });
      // the zoom: the whole bouquet rushes in from the middle while it blooms, then keeps drifting closer
      inner.animate([{ transform: 'scale(.45)' }, { transform: 'scale(1)', offset: .7 }, { transform: 'scale(1.08)' }],
        { duration: 2300, easing: 'cubic-bezier(.25,.7,.3,1)', fill: 'both' });
      wash.animate([{ opacity: 0 }, { opacity: 1 }], { duration: 700, delay: 350, easing: 'ease', fill: 'both' });
      kit.sfx('rustle', .4);
      setTimeout(function () { kit.sfx('rustle', .3); }, 550);
      setTimeout(function () { kit.sfx('chime', .28); if (onCovered) onCovered(); }, 1500);   // the screen is all flowers now

      // hold, then part from the centre outward
      setTimeout(function () {
        kit.sfx('reveal', .3);
        kit.sfx('rustle', .35);
        var last = 0;
        flowers.forEach(function (f) {
          var t = f.d / maxD;
          var ang = Math.atan2(f.y - cy, f.x - cx) + (Math.random() - .5) * .6;
          var push = Math.max(W, H) * (.35 + Math.random() * .3);
          var delay = t * 750 + Math.random() * 120, dur = 950 + Math.random() * 350;
          last = Math.max(last, delay + dur);
          f.el.animate([
            { transform: 'translate(0,0) rotate(' + f.rot + 'deg) scale(1)', opacity: 1 },
            { transform: 'translate(' + Math.cos(ang) * push + 'px,' + (Math.sin(ang) * push + 60) + 'px) rotate(' + (f.rot + (Math.random() < .5 ? -1 : 1) * 120) + 'deg) scale(' + (1.3 + Math.random() * .5) + ')', opacity: 0 }
          ], { duration: dur, delay: delay, easing: 'cubic-bezier(.5,0,.6,1)', fill: 'both' });
        });
        inner.animate([{ transform: 'scale(1.08)' }, { transform: 'scale(1.35)' }], { duration: 1500, easing: 'cubic-bezier(.5,0,.6,1)', fill: 'both' });   // keeps zooming through as the flowers part
        wash.animate([{ opacity: 1 }, { opacity: 0 }], { duration: 900, delay: 150, easing: 'ease-in-out', fill: 'forwards' });
        // a last shower of petals over the page
        if (window.InvFlowers) {
          for (var k = 0; k < 4; k++) {
            (function (k) { setTimeout(function () { window.InvFlowers.drop(W * (.12 + .25 * k), H * (.05 + Math.random() * .2), .7); }, 250 + k * 110); })(k);
          }
        }
        setTimeout(function () { resolve(); }, Math.min(last, 1500));
        setTimeout(function () { wall.remove(); }, last + 100);
      }, 2300);
    });
  };

  kit.lock(true);
  var opened = false;
  var openBtn = document.getElementById('rr-open');
  openBtn.addEventListener('click', function () {
    if (opened) return;
    opened = true;
    kit.startSong();
    kit.sfx('rustle', .45);
    kit.sfx('reveal', .35);
    swings.forEach(function (sw) { if (sw.inCover) gust(sw, .5, 2.2); });
    var coverFrame = document.querySelector('#rr-cover-frame .rr-nf-box');
    var guestName = document.getElementById('rr-guest-name');
    var burst = null, floater = null;
    // the page is fully open (first seen now): scroll allowed, the invitation's lines rise in, hearts at the guest's name
    var finish = function () {
      kit.lock(false);
      root.classList.add('rr-landed');
      setTimeout(function () {
        if (!guestName) return;
        var r = guestName.getBoundingClientRect();
        kit.burst(r.left + r.width / 2, r.top + r.height / 2, { n: 18 });
        kit.sfx('chime', .3);
      }, 450);
    };
    // the cover's frame (art only; the names inside float away) rises gently above the light, a fixed copy
    var floatFrame = function () {
      var img = coverFrame && coverFrame.querySelector('img');
      if (!img) return;
      var r = coverFrame.getBoundingClientRect();
      floater = document.createElement('div');
      floater.className = 'rr-float-frame';
      floater.style.cssText = 'left:' + r.left + 'px;top:' + r.top + 'px;width:' + r.width + 'px;height:' + r.height + 'px';
      var ci = document.createElement('img');
      ci.src = img.currentSrc || img.src; ci.alt = '';
      floater.appendChild(ci);
      document.body.appendChild(floater);
      coverFrame.style.visibility = 'hidden';
      floater.animate([
        { transform: 'translateY(0) rotate(0deg) scale(1)' },
        { transform: 'translateY(-4%) rotate(-2deg) scale(1.1)', offset: .5 },
        { transform: 'translateY(-7%) rotate(1deg) scale(1.18)' }
      ], { duration: 2400, easing: 'cubic-bezier(.3,.6,.3,1)', fill: 'forwards' });
    };
    // second act: the flower wall blooms over the light and takes the floating frame in; once it covers everything the
    // light and the frame are cleared underneath, and the first section is revealed when the flowers part
    var secondAct = function () {
      flowerWall(function () {
        burst.remove();
        if (floater) floater.remove();
      }).then(finish);
      bloomHero(2300 + 150);                     // the page's garlands open as the flowers part
      setTimeout(function () { root.classList.add('rr-landed'); }, 2300 + 350);   // …and the invitation's lines rise in
    };

    if (reduce) {                                // reduced motion: just a soft fade to the page
      start();
      cover.classList.add('is-gone');
      finish();
      return;
    }

    var b = openBtn.getBoundingClientRect();
    var bx = b.left + b.width / 2, by = b.top + b.height / 2;
    cover.classList.add('is-opening');           // words float away, garlands part
    start(false);                                // the page renders under the cover now; its garlands bloom when revealed
    kit.settle(function () {
      burst = blossomBurst(bx, by);
      floatFrame();
      setTimeout(secondAct, 700);                // early: the blooms open round the frame while it floats
      burst.covered.then(function () {
        cover.style.transition = 'none';         // swapped while the light hides everything
        cover.classList.add('is-gone');
        kit.sfx('chime', .22);                   // the light stays up until the flower wall covers it
      });
    });
  });
})();

/* ───────── romdoul flower heading (img-frame/romdoul.png) ─────────
   A heading frame along the top of the screen, made of the romdoul flower in three sizes — big, medium, small — in a
   new random arrangement on every load. Big ones sit highest (half off the edge), small ones tuck lower in the gaps, and
   no two neighbours share a size, so it stays light and tidy. Each blooms in once (staggered), then sways very slowly.
   Shown on the cover and on the first scene; fades away once the page is scrolled. */
[['.rr-fall', false], ['.rr-fall-b', true]].forEach(function (cfg) {
  'use strict';
  var bottom = cfg[1];                                 // the footer frame is the same build, hung from the bottom edge, plus a bloom cluster in the middle
  var root = document.querySelector('.rr');
  var layer = root && root.querySelector(cfg[0]);
  if (!layer) return;
  var src = layer.getAttribute('data-src');
  var cover = document.getElementById('rr-cover');
  var rnd = function (a, b) { return a + Math.random() * (b - a); };
  var W = window.innerWidth, narrow = W < 700;
  var SIZE = { X: 1.6, L: 1, M: 0.62, S: 0.38 };       // × --rr-u (the big flower); X = the corner flowers
  var DROP = { X: -0.3, L: -0.34, M: -0.12, S: 0.12 }; // × its own size: how far it sits above (−) / below (+) the top edge
  var U = Math.max(narrow ? 56 : 70, Math.min(128, W * 0.11));
  var lo = Math.min(40, 2.5 * U / W * 100);            // the corner clusters take this much of each side

  function put(t, left, topExpr, z, delay) {
    var f = document.createElement('span');
    f.className = 'rr-fl';
    f.style.cssText = 'left:' + left + ';--s:' + SIZE[t] + ';--top:' + topExpr + ';z-index:' + z + ';--d:' + delay.toFixed(2) + 's;';
    var img = document.createElement('img');
    img.src = src; img.alt = ''; img.draggable = false;
    img.style.cssText = '--r0:' + rnd(-35, 35).toFixed(0) + 'deg;--r1:' + rnd(4, 9).toFixed(1) + 'deg;--sd:' + rnd(7, 11).toFixed(1) + 's;--sy:' + rnd(.012, .03).toFixed(3) + ';animation-delay:' + rnd(0, 4).toFixed(1) + 's;';
    f.appendChild(img);
    layer.appendChild(f);
  }

  // corners: one big flower in each, with a few medium / small ones wrapped round it (along the top and down the side)
  [1, -1].forEach(function (dir, ci) {
    var at = function (du) { return dir === 1 ? 'calc(var(--rr-u) * ' + du.toFixed(2) + ')' : 'calc(100% - var(--rr-u) * ' + du.toFixed(2) + ')'; };
    var d0 = ci * 0.5;
    put('X', at(0.5 + rnd(-.05, .05)), DROP.X, 5, d0);
    [['M', 1.55, -0.06], ['S', 2.05, 0.02], ['S', 1.2, 0.5], ['M', 0.2, 1.05], ['S', 0.72, 1.35], ['S', 1.05, 0.98]].forEach(function (c, k) {
      // the 4th–6th wrap down the side; their top is in "own size" units, so convert from the big flower's units
      put(c[0], at(c[1] + rnd(-.06, .06)), (c[2] / SIZE[c[0]] + 0).toFixed(3), 4 - (k > 2 ? 1 : 0), d0 + 0.2 + k * 0.12);
    });
  });

  // along the top between the corners: never the same size twice in a row, big ones spread out
  var m = narrow ? 4 : 13, prev = 'X';
  for (var k = 0; k < m; k++) {
    var pool = (k % 3 === 1 ? ['L', 'L', 'M'] : ['M', 'S', 'S', 'L']).filter(function (t) { return t !== prev; });
    var t = pool[Math.floor(Math.random() * pool.length)];
    prev = t;
    var px = lo + (k + 0.5) / m * (100 - 2 * lo) + rnd(-1.2, 1.2);
    if (bottom && !narrow && Math.abs(px - 50) < 9) continue;   // keep the middle free for the cluster
    put(t, px.toFixed(2) + '%', (DROP[t] + rnd(-.05, .05)).toFixed(2), t === 'L' ? 3 : t === 'M' ? 2 : 1, 0.5 + k * 0.1 + rnd(0, .2));
  }

  // footer only: a centred bloom cluster — one big flower with a medium and a small on each side, like a brooch
  if (bottom) {
    var mid = function (du) { return 'calc(50% + var(--rr-u) * ' + du.toFixed(2) + ')'; };
    put('L', mid(rnd(-.05, .05)), '-0.30', 4, 1.2);
    [[-1, 'M', .95, -.06], [1, 'M', .95, -.06], [-1, 'S', 1.5, .02], [1, 'S', 1.5, .02]].forEach(function (c, k) {
      put(c[1], mid(c[0] * (c[2] + rnd(-.05, .05))), (c[3] / SIZE[c[1]]).toFixed(3), 3, 1.3 + k * .1);
    });
  }

  function sync() {
    var coverUp = !!cover && !cover.classList.contains('is-gone');
    layer.classList.toggle('on-cover', coverUp);
    layer.classList.remove('is-off');   // the header and footer garlands stay on the whole way down
  }
  sync();
  window.addEventListener('scroll', sync, { passive: true });
  if (cover) new MutationObserver(sync).observe(cover, { attributes: true, attributeFilter: ['class'] });
});

/* ───────── romdoul flowers popping up along the margins ─────────
   Alongside the top heading: every ~1.1 s a flower pops up at a random spot on the left, right or bottom margin of the
   screen (springy grow-in), floats and turns slowly, then shrinks away. No glow. Looping, transform/opacity only.
   Runs on the cover and the first scene (stops once the page is scrolled); off with reduced motion. */
(function () {
  'use strict';
  var root = document.querySelector('.rr');
  var layer = root && root.querySelector('.rr-pop');
  if (!layer || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  var src = layer.getAttribute('data-src');
  var cover = document.getElementById('rr-cover');
  var MAX = window.innerWidth < 700 ? 6 : 10;
  var live = 0, timer = null, last = [];
  var rnd = function (a, b) { return a + Math.random() * (b - a); };
  var coverUp = function () { return !!cover && !cover.classList.contains('is-gone'); };
  var shown = function () { return true; };   // the popping flowers keep going while the guest scrolls

  function spot() {
    var x, y, n = 0;
    do {
      var side = Math.floor(Math.random() * 3);
      if (side === 0) { x = rnd(2, 98); y = rnd(86, 98); }
      else if (side === 1) { x = rnd(2, 12); y = rnd(22, 86); }
      else { x = rnd(88, 98); y = rnd(22, 86); }
      n++;
    } while (n < 10 && last.some(function (q) { return Math.abs(q[0] - x) < 18 && Math.abs(q[1] - y) < 18; }));
    last.push([x, y]); if (last.length > 5) last.shift();
    return [x, y];
  }

  function spawn() {
    if (live >= MAX || document.hidden || !shown()) return;
    var p = spot(), size = rnd(20, 40), life = rnd(8, 12);
    var f = document.createElement('span');
    f.className = 'rr-pp';
    f.style.cssText = 'left:' + p[0].toFixed(1) + '%;top:' + p[1].toFixed(1) + '%;width:' + size.toFixed(0) + 'px;--life:' + life.toFixed(1) + 's;'
      + '--r0:' + rnd(-40, 40).toFixed(0) + 'deg;--r1:' + rnd(-25, 25).toFixed(0) + 'deg;--dx:' + rnd(-10, 10).toFixed(0) + 'px;--dy:' + rnd(-22, -6).toFixed(0) + 'px;';
    var i = document.createElement('img');
    i.src = src; i.alt = ''; i.draggable = false;
    f.appendChild(i);
    live++;
    f.addEventListener('animationend', function () { f.remove(); live--; });
    layer.appendChild(f);
  }

  function sync() {
    layer.classList.toggle('on-cover', coverUp());
    layer.classList.toggle('is-off', !shown());
  }
  sync();
  window.addEventListener('scroll', sync, { passive: true });
  if (cover) new MutationObserver(sync).observe(cover, { attributes: true, attributeFilter: ['class'] });
  timer = setInterval(spawn, 1100);
  spawn();
})();
/* ───────── cute dragonflies ─────────
   Once the cover is gone and the guest scrolls down, a little round-eyed dragonfly (sometimes two) buzzes across the
   screen on a lazy wavy path, turning to follow its way, and now and then hovers for a moment with its shimmering
   wings fluttering. One new one every ~6 s while the guest keeps scrolling. Off with reduced motion. */
(function () {
  'use strict';
  var root = document.querySelector('.rr');
  if (!root || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  var cover = document.getElementById('rr-cover');
  var layer = document.createElement('div');
  layer.className = 'rr-dfs'; layer.setAttribute('aria-hidden', 'true');
  root.appendChild(layer);

  var rnd = function (a, b) { return a + Math.random() * (b - a); };
  var COLORS = [['#3a8fe0', '#1d4f94', '#dff1ff'], ['#8b4fbd', '#522178', '#f1e7fa'], ['#ac3de4', '#67188f', '#fff0ec'], ['#9b39c5', '#571971', '#f5e5fc']];   // body, deep, wing tint
  var live = 0;

  // a slim, realistic dragonfly seen from above: four veined see-through wings, a long segmented tail, big compound eyes (head points up)
  var svg = function (c) {
    var fore = 'M38 27 C29 19 14 13 3 15 C2 20 14 28 38 30 Z', hind = 'M38 30 C29 28 14 28 5 34 C7 41 21 38 38 34 Z';
    var wing = function (cls, d, veins, mirror) {
      var g = '<g class="rr-df-w ' + cls + '"><path d="' + d + '" fill="' + c[2] + '" fill-opacity=".42" stroke="' + c[1] + '" stroke-opacity=".75" stroke-width=".6" stroke-linejoin="round"/>'
        + '<path d="' + veins + '" fill="none" stroke="' + c[1] + '" stroke-opacity=".45" stroke-width=".35"/>'
        + '<path d="M5 15.5 L9 16.6" stroke="#3a2a22" stroke-width="1.3" stroke-linecap="round" opacity=".7"/></g>';
      return mirror ? '<g transform="translate(76 0) scale(-1 1)">' + g + '</g>' : g;
    };
    var fv = 'M37 28 L8 16.5 M36 29 C26 26 16 23 10 20 M33 27 L22 20 M30 25 L18 18', hv = 'M37 32 L8 33 M36 31 C26 30 16 30 8 32 M32 33 L16 37 M30 31 L14 34';
    var seg = '';
    for (var i = 0; i < 9; i++) {
      var y = 37 + i * 5.1, r = 2.5 - i * .17;
      seg += '<ellipse cx="38" cy="' + y.toFixed(1) + '" rx="' + r.toFixed(2) + '" ry="3.1" fill="' + (i % 2 ? c[1] : c[0]) + '"/>';
    }
    return '<svg viewBox="0 0 76 88" width="100%" height="100%">'
      + wing('f1', fore, fv) + wing('f2', fore, fv, true) + wing('h1', hind, hv) + wing('h2', hind, hv, true)
      + seg
      + '<ellipse cx="38" cy="29" rx="4.4" ry="7" fill="' + c[1] + '"/><ellipse cx="37" cy="27.5" rx="1.5" ry="4.2" fill="#fff" fill-opacity=".28"/>'
      + '<circle cx="38" cy="19" r="4" fill="' + c[1] + '"/>'
      + '<ellipse cx="33.8" cy="17.8" rx="4" ry="4.4" fill="' + c[0] + '"/><ellipse cx="42.2" cy="17.8" rx="4" ry="4.4" fill="' + c[0] + '"/>'
      + '<ellipse cx="32.6" cy="16.2" rx="1.5" ry="1.9" fill="#fff" fill-opacity=".55"/><ellipse cx="41" cy="16.2" rx="1.5" ry="1.9" fill="#fff" fill-opacity=".55"/>'
      + '</svg>';
  };

  function spawn() {
    live++;
    var vw = window.innerWidth, vh = window.innerHeight;
    var ltr = Math.random() < .5, c = COLORS[Math.floor(Math.random() * COLORS.length)];
    var size = rnd(30, 40);
    var el = document.createElement('div');
    el.className = 'rr-df';
    el.style.width = size + 'px'; el.style.height = (size * 1.16) + 'px';
    var inner = document.createElement('div'); inner.className = 'rr-df-in'; inner.innerHTML = svg(c);
    el.appendChild(inner); layer.appendChild(el);

    var dir = ltr ? 1 : -1, dur = rnd(12000, 16000), t0 = performance.now();
    var x0 = ltr ? -size - 20 : vw + 20, x1 = ltr ? vw + 20 : -size - 20;
    var y0 = rnd(vh * .15, vh * .75), drift = rnd(-vh * .25, vh * .25);
    var amp = rnd(14, 30), waves = rnd(1.5, 2.5), ph = rnd(0, 6.28);
    var hoverAt = rnd(.3, .6), hoverLen = rnd(.06, .1);
    var px = null, py = null, head = ltr ? 0 : 180;
    function frame(now) {
      var k = (now - t0) / dur;
      if (k >= 1) { el.remove(); live--; return; }
      // it slows almost to a stop around hoverAt (hovering, with a tiny jitter), then flutters on
      var d = k - hoverAt, flat = Math.exp(-d * d / (hoverLen * hoverLen));
      var u = k - .85 * hoverLen * Math.tanh(d / hoverLen);
      var x = x0 + (x1 - x0) * u;
      var y = y0 + drift * k + Math.sin(k * waves * 6.28 + ph) * amp;
      if (px !== null && Math.abs(x - px) + Math.abs(y - py) > .05) { var tgt = Math.atan2(y - py, x - px) * 57.3; var dd = ((tgt - head + 540) % 360) - 180; head += dd * .05; }
      px = x; py = y;
      el.style.transform = 'translate3d(' + x.toFixed(1) + 'px,' + y.toFixed(1) + 'px,0)';
      inner.style.transform = 'rotate(' + (head + 90).toFixed(1) + 'deg)';
      el.style.opacity = Math.min(1, k * 12, (1 - k) * 12).toFixed(2);
      requestAnimationFrame(frame);
    }
    requestAnimationFrame(frame);
  }

  var ready = function () { return (!cover || cover.classList.contains('is-gone')) && window.scrollY > 60 && !document.hidden; };
  setInterval(function () { if (live < 2 && ready() && Math.random() < .8) spawn(); }, 6000);
})();

/* ───────── story timeline: gold ribbons joining the cards ─────────
   From the bottom of each frame (card) a fine gold line leaves, sweeps across in an S and lands on the top of the next
   frame, swinging left → right, then right → left. Each ribbon draws itself once; afterwards a little light travels
   down the chain: along the first ribbon, then on into the next, and the next… and round again — a diamond at the
   landing point flashes as it arrives. Rebuilt whenever the cards change size. */
(function () {
  'use strict';
  var ul = document.querySelector('.rr .rr-story');
  if (!ul) return;
  var NS = 'http://www.w3.org/2000/svg';
  var svg = document.createElementNS(NS, 'svg');
  svg.setAttribute('class', 'rr-story-path'); svg.setAttribute('aria-hidden', 'true');
  ul.appendChild(svg);   // last child, so the odd / even card layout on desktop is untouched
  var seen = false, anims = [], runTimer = null, reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var SEG = 1700;        // ms the light takes over one ribbon

  function mk(cls, d) { var p = document.createElementNS(NS, 'path'); p.setAttribute('class', cls); p.setAttribute('d', d); svg.appendChild(p); return p; }
  function gem(x, y, cls) {
    var g = document.createElementNS(NS, 'g'); g.setAttribute('class', 'rr-sp-gem ' + (cls || '')); g.setAttribute('transform', 'translate(' + x.toFixed(1) + ' ' + y.toFixed(1) + ')');
    g.innerHTML = '<circle r="6.5" class="rr-sp-halo"/><path d="M0 -4.2 L3.4 0 L0 4.2 L-3.4 0 Z" class="rr-sp-dia"/>';
    svg.appendChild(g); return g;
  }
  function stop() { anims.forEach(function (a) { try { a.cancel(); } catch (e) {} }); anims = []; }

  function build() {
    var cards = [].slice.call(ul.children).filter(function (el) { return el.tagName === 'LI'; });
    if (cards.length < 2) return;
    stop();
    var u = { width: ul.offsetWidth, height: ul.offsetHeight };   // layout sizes, so a card's reveal transform never skews the lines
    svg.setAttribute('width', u.width); svg.setAttribute('height', u.height);
    svg.innerHTML = '<defs><linearGradient id="rr-sp-g" gradientUnits="userSpaceOnUse" x1="0" y1="0" x2="' + u.width + '" y2="0"><stop offset="0" stop-color="#f6d98f"/><stop offset=".5" stop-color="#d9ac55"/><stop offset="1" stop-color="#f6d98f"/></linearGradient></defs>';
    var N = cards.length - 1, TOTAL = N * SEG + 900;
    var segs = [];
    for (var g = 0; g < N; g++) {
      var A = cards[g], B = cards[g + 1], s = g % 2 ? -1 : 1;
      var x1 = A.offsetLeft + A.offsetWidth / 2 + s * A.offsetWidth * .26, y1 = A.offsetTop + A.offsetHeight;
      var x2 = B.offsetLeft + B.offsetWidth / 2 - s * B.offsetWidth * .26, y2 = B.offsetTop;
      var h = (y2 - y1) * .5, d = 'M' + x1.toFixed(1) + ' ' + y1.toFixed(1) + ' C' + x1.toFixed(1) + ' ' + (y1 + h).toFixed(1) + ' ' + x2.toFixed(1) + ' ' + (y2 - h).toFixed(1) + ' ' + x2.toFixed(1) + ' ' + y2.toFixed(1);
      mk('rr-sp-glow', d);
      var line = mk('rr-sp-line', d), len = line.getTotalLength();
      line.setAttribute('stroke-dasharray', len); line.setAttribute('stroke-dashoffset', seen ? 0 : len);
      line.style.transitionDelay = (g * .5) + 's';
      var spark = mk('rr-sp-spark', d); spark.setAttribute('stroke-dasharray', '16 ' + (len + 16)); spark.style.opacity = 0;
      gem(x1, y1); var end = gem(x2, y2, 'end');
      segs.push({ spark: spark, len: len, end: end });
    }
    svg.__segs = segs; svg.__total = TOTAL;
    if (seen) run();
  }

  // the travelling light: ribbon g is lit during its own slice of one long loop
  function run() {
    stop();
    if (reduce || !svg.animate) return;
    var segs = svg.__segs || [], TOTAL = svg.__total, t = SEG / TOTAL;
    segs.forEach(function (sg, g) {
      var t0 = g * t, t1 = t0 + t;
      var kf = [{ offset: 0, opacity: 0, strokeDashoffset: 16 }];
      if (t0 > 0) kf.push({ offset: t0, opacity: 0, strokeDashoffset: 16 });
      kf.push({ offset: t0 + t * .08, opacity: 1, strokeDashoffset: 8 }, { offset: t1 - t * .06, opacity: 1, strokeDashoffset: -sg.len + 6 }, { offset: t1, opacity: 0, strokeDashoffset: -sg.len });
      if (t1 < 1) kf.push({ offset: 1, opacity: 0, strokeDashoffset: -sg.len });
      anims.push(sg.spark.animate(kf, { duration: TOTAL, iterations: Infinity }));
      // the diamond where the light lands flashes
      var fl = [{ offset: 0, opacity: .75 }, { offset: Math.max(.0001, t1 - t * .08), opacity: .75 }, { offset: Math.min(.999, t1 + .02), opacity: 1 }, { offset: Math.min(.9995, t1 + .08), opacity: .75 }, { offset: 1, opacity: .75 }];
      anims.push(sg.end.animate(fl, { duration: TOTAL, iterations: Infinity }));
    });
  }

  var show = function () {
    seen = true;
    [].forEach.call(svg.querySelectorAll('.rr-sp-line'), function (p) { p.setAttribute('stroke-dashoffset', 0); });
    clearTimeout(runTimer);
    runTimer = setTimeout(run, ((svg.__segs ? svg.__segs.length : 0) * 500) + 900);   // the light starts once the lines have drawn
  };
  build();
  if (window.ResizeObserver) new ResizeObserver(build).observe(ul);
  window.addEventListener('load', build);
  if ('IntersectionObserver' in window) {
    var io = new IntersectionObserver(function (es) { if (es.some(function (e) { return e.isIntersecting; })) { build(); requestAnimationFrame(function () { requestAnimationFrame(show); }); io.disconnect(); } }, { threshold: 0 });
    io.observe(ul);
  } else show();
})();

/* ───────── click / tap anywhere: a burst of mixed hearts blooms out from the pointer ─────────
   Little hearts in mixed colours + sizes fly outward from the click point, float up and fade. Soft pop sound (silent until
   the guest's first tap, follows the mute button via the kit). Off with reduced motion. */
(function () {
  'use strict';
  var root = document.querySelector('.rr');
  if (!root || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  var layer = document.createElement('div');
  layer.className = 'rr-hearts';
  layer.setAttribute('aria-hidden', 'true');
  document.body.appendChild(layer);
  var FLOWER = root.getAttribute('data-wall') || '';      // the ROUMDOUL flower (img-frame/romdoul.png)
  if (!FLOWER) return;
  new Image().src = FLOWER;
  var rnd = function (a, b) { return a + Math.random() * (b - a); };
  var live = 0, lastT = 0;

  document.addEventListener('pointerdown', function (e) {
    if (e.pointerType === 'mouse' && e.button !== 0) return;
    var now = Date.now();
    if (now - lastT < 90) return;
    lastT = now;
    var n = window.innerWidth < 700 ? 7 : 10;
    if (live > 60) return;
    for (var i = 0; i < n; i++) {
      var h = document.createElement('img');
      h.src = FLOWER; h.alt = ''; h.draggable = false;
      h.setAttribute('class', 'rr-heart');
      var a = rnd(0, Math.PI * 2), d = rnd(40, 120), s = rnd(20, 44);
      h.style.cssText = 'left:' + e.clientX + 'px;top:' + e.clientY + 'px;width:' + s.toFixed(0) + 'px;height:' + s.toFixed(0) + 'px;'
        + '--dx:' + (Math.cos(a) * d).toFixed(0) + 'px;--dy:' + (Math.sin(a) * d - rnd(20, 60)).toFixed(0) + 'px;--r:' + rnd(-50, 50).toFixed(0) + 'deg;'
        + 'animation-duration:' + rnd(0.9, 1.5).toFixed(2) + 's;animation-delay:' + (i * 20) + 'ms;';
      live++;
      h.addEventListener('animationend', function () { this.remove(); live--; });
      layer.appendChild(h);
    }
    if (window.__rrKit) window.__rrKit.sfx('pop', .2);
  }, { passive: true });
})();
