/* Royal Blue Wedding — resources/views/invitations/templates/wedding/royal-blue-wedding.blade.php (prefix rb).
   Built on the shared InviteKit (music + mute + sfx, reveals, photo preview, countdown, RSVP, copy, bursts).
   Own parts:
   · depth: on the cover the stage layers follow the pointer (each by its own --z), so the flowers stand in front
   · florets(): hydrangea florets bursting from a point (taps on the cover, the crest, RSVP, «send love»), or flying
     at the camera ({ toward: true }) when the guest walks onto the stage
   · opening «walk onto the stage»: the words float up, the stage zooms in while its lights dim to royal blue (the
     overlay is the page's own gradient), florets fly at the camera; the cover then fades into the page underneath,
     whose first lines rise in one by one (.rb-landed). Transform / opacity only; reduced motion = a plain fade. */
(function () {
  'use strict';
  var root = document.querySelector('.rb');
  if (!root || !window.InviteKit) return;

  var cover = document.getElementById('rb-cover');
  var kit = InviteKit({ root: root, cover: !!cover });
  var reduce = kit.reduce;
  var rnd = function (a, b) { return a + Math.random() * (b - a); };
  var COLORS = ['#ffffff', '#e3eaff', '#a9bdf5', '#6f8fe6', '#3a64d8', '#8a7fd8'];
  var petals = function (x, y, n) { if (window.InvFlowers) window.InvFlowers.drop(x, y, n ? n / 6 : 1); };

  /* ───────── hydrangea florets bursting from a point ───────── */
  var florets = function (x, y, o) {
    if (reduce) return;
    o = o || {};
    var n = o.n || 12, spread = o.spread || 110, dur = o.dur || 1100, stagger = o.stagger || 160;
    var layer = document.createElement('div');
    layer.className = 'rb-fx';
    layer.setAttribute('aria-hidden', 'true');
    root.appendChild(layer);
    for (var i = 0; i < n; i++) {
      var f = document.createElement('b');
      f.className = 'rb-floret';
      f.style.setProperty('--s', rnd(o.min || 10, o.max || 20).toFixed(1) + 'px');
      f.style.setProperty('--c', COLORS[(Math.random() * COLORS.length) | 0]);
      layer.appendChild(f);
      var a = rnd(0, Math.PI * 2), d = rnd(spread * .35, spread);
      var ex = x + Math.cos(a) * d, ey = y + Math.sin(a) * d + (o.toward ? 0 : spread * .35);   // a little gravity
      var grow = o.toward ? rnd(2.6, 6.5) : rnd(.7, 1.2);
      f.animate([
        { transform: 'translate(' + x + 'px,' + y + 'px) translate(-50%,-50%) scale(.2) rotate(0deg)', opacity: 0 },
        { opacity: 1, offset: .14 },
        { opacity: 1, offset: .7 },
        { transform: 'translate(' + ex + 'px,' + ey + 'px) translate(-50%,-50%) scale(' + grow + ') rotate(' + rnd(-260, 260) + 'deg)', opacity: 0 }
      ], { duration: rnd(dur, dur * 1.45), delay: rnd(0, stagger), easing: o.toward ? 'cubic-bezier(.5,0,.8,.6)' : 'cubic-bezier(.15,.7,.3,1)', fill: 'both' });
    }
    setTimeout(function () { layer.remove(); }, dur * 1.45 + stagger + 120);
  };

  /* ───────── a tap anywhere (cover + page): a burst of random hearts ─────────
     Each heart gets a random look (solid white, royal-blue gradient, silver outline, periwinkle, a heart with a
     sparkle), size, tilt and path: they pop out of the finger, float up with a little drift and fade. The petals'
     own tap drop is off (<x-flower-drop :tap="false">). */
  var HEART = 'M12 21s-7.5-4.6-9.6-9.2C.9 8.3 3 4.5 6.7 4.5c2.1 0 3.6 1.2 5.3 3.2 1.7-2 3.2-3.2 5.3-3.2 3.7 0 5.8 3.8 4.3 7.3C19.5 16.4 12 21 12 21z';
  var LOOKS = [
    '<path d="' + HEART + '" fill="#ffffff"/>',
    '<defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#9fb6ff"/><stop offset="1" stop-color="#2c50b8"/></linearGradient></defs><path d="' + HEART + '" fill="url(#g)" stroke="#fff" stroke-width=".8"/>',
    '<path d="' + HEART + '" fill="none" stroke="#e4ebff" stroke-width="1.6"/>',
    '<path d="' + HEART + '" fill="#a9bdf5"/>',
    '<path d="' + HEART + '" fill="#dfe7ff"/><path d="M17.5 6.2l.6 1.5 1.5.6-1.5.6-.6 1.5-.6-1.5-1.5-.6 1.5-.6z" fill="#fff6de"/>',
    '<path d="' + HEART + '" fill="#6f8fe6" stroke="#ffffff" stroke-width="1"/>'
  ];
  var lastTap = 0;
  var hearts = function (x, y, n) {
    if (reduce) return;
    var layer = document.createElement('div');
    layer.className = 'rb-fx';
    layer.setAttribute('aria-hidden', 'true');
    root.appendChild(layer);
    n = n || (6 + (Math.random() * 4 | 0));
    for (var i = 0; i < n; i++) {
      var s = rnd(14, 32), h = document.createElement('i');
      h.className = 'rb-heart';
      h.style.width = h.style.height = s.toFixed(1) + 'px';
      var look = LOOKS[(Math.random() * LOOKS.length) | 0].replace(/id="g"/, 'id="rbh' + i + '"').replace(/url\(#g\)/, 'url(#rbh' + i + ')');
      h.innerHTML = '<svg viewBox="0 0 24 24">' + look + '</svg>';
      layer.appendChild(h);
      var a = rnd(-Math.PI * .95, -Math.PI * .05), d = rnd(40, 110);           // mostly upward
      var mx = x + Math.cos(a) * d, my = y + Math.sin(a) * d;
      var ex = mx + rnd(-26, 26), ey = my - rnd(40, 110), r0 = rnd(-30, 30), r1 = r0 + rnd(-40, 40);
      h.animate([
        { transform: 'translate(' + x + 'px,' + y + 'px) translate(-50%,-50%) scale(.2) rotate(' + r0 + 'deg)', opacity: 0 },
        { transform: 'translate(' + mx + 'px,' + my + 'px) translate(-50%,-50%) scale(1.1) rotate(' + ((r0 + r1) / 2) + 'deg)', opacity: 1, offset: .3 },
        { transform: 'translate(' + ex + 'px,' + ey + 'px) translate(-50%,-50%) scale(.7) rotate(' + r1 + 'deg)', opacity: 0 }
      ], { duration: rnd(1000, 1600), delay: rnd(0, 90), easing: 'cubic-bezier(.2,.7,.3,1)', fill: 'both' });
    }
    // a soft ring where the finger landed
    var ring = document.createElement('i');
    ring.className = 'rb-tap-ring';
    layer.appendChild(ring);
    ring.animate([{ transform: 'translate(' + x + 'px,' + y + 'px) translate(-50%,-50%) scale(.2)', opacity: .9 },
      { transform: 'translate(' + x + 'px,' + y + 'px) translate(-50%,-50%) scale(1.6)', opacity: 0 }], { duration: 650, easing: 'ease-out', fill: 'both' });
    setTimeout(function () { layer.remove(); }, 1900);
  };
  document.addEventListener('pointerdown', function (e) {
    if (e.button > 0 || (e.target.closest && e.target.closest('.ik-lb, textarea, input, select'))) return;
    var now = Date.now();
    if (now - lastTap < 120) return;
    lastTap = now;
    hearts(e.clientX, e.clientY);
    if (!(e.target.closest && e.target.closest('button, a'))) kit.sfx('tap', .15);   // buttons play their own sound
  });

  /* ───────── page parts (shared kit) ───────── */
  kit.words('[data-ik-words]');
  kit.lightbox();
  kit.countdown(document.getElementById('rb-count'));
  root.querySelectorAll('[data-copy]').forEach(function (b) {
    b.addEventListener('click', function () { kit.copy(b.getAttribute('data-copy'), 'បានចម្លងលេខគណនី ✓'); });
  });

  // the crest: a tap makes it pulse and throws a few florets (chime)
  root.querySelectorAll('.rb-crest').forEach(function (c) {
    c.addEventListener('click', function () {
      c.classList.remove('is-tap'); void c.offsetWidth; c.classList.add('is-tap');
      var r = c.getBoundingClientRect();
      kit.sfx('chime', .22);
      florets(r.left + r.width / 2, r.top + r.height / 2, { n: 10, spread: 90 });
    });
  });

  var thanks = document.getElementById('rb-rsvp-thanks');
  kit.rsvp({
    opts: document.getElementById('rb-rsvp-opts'),
    form: document.getElementById('rb-rsvp-form'),
    note: document.getElementById('rb-rsvp-note'),
    url: root.getAttribute('data-rsvp-url') || null,
    onDone: function (status, ok) {
      if (!thanks) return;
      thanks.textContent = !ok ? 'មានបញ្ហាបន្តិច សូមព្យាយាមម្ដងទៀត' : (status === 'yes' ? 'សូមអរគុណ! រង់ចាំជួបលោកអ្នក ♥' : 'សូមអរគុណដែលបានជូនដំណឹង។');
      if (!ok) return;
      kit.sfx('chime', .3);
      var r = thanks.getBoundingClientRect();
      kit.burst(r.left + r.width / 2, r.top, { colors: COLORS });
      florets(r.left + r.width / 2, r.top, { n: 14, spread: 120 });
    }
  });

  // finale: «send love» — hearts, florets and a shower of blue petals
  var love = document.getElementById('rb-love');
  if (love) {
    love.addEventListener('click', function () {
      kit.sfx('chime', .3);
      kit.sfx('pop', .22);
      var r = love.getBoundingClientRect(), x = r.left + r.width / 2;
      kit.burst(x, r.top, { n: 22, colors: COLORS });
      florets(x, r.top, { n: 18, spread: 160 });
      petals(x, r.top - 30, 10);
    });
  }

  /* ───────── opening ───────── */
  /* ───────── the page frame: a classic double line round the screen ─────────
     Outer line 10 px in, inner line 15 px in (×1.3 on desktop); each corner is a concave «notched» corner with a gem,
     two scroll curls and a leaf; the top and bottom lines break for a hanging crest; a small diamond in the middle of
     each side. Corners / crests are drawn once in units and placed with translate + (mirrored) scale. Silver gradient
     strokes, a soft glow, and a warm light sweeping round it. First time: every line traces itself in (draw). */
  var pframe = document.getElementById('rb-pframe');
  var CORNER =
    '<path class="rb-pf-l w" d="M10 74V30A20 20 0 0 0 30 10H74"/>' +
    '<path class="rb-pf-l" d="M15 74V32.45A23 23 0 0 0 32.45 15H74"/>' +
    '<path class="rb-pf-l" d="M31 23C40 22 46 18 52 22C57 25 55 31 50 30C46 29 47 25 50 25"/>' +
    '<path class="rb-pf-l" d="M23 31C22 40 18 46 22 52C25 57 31 55 30 50C29 46 25 47 25 50"/>' +
    '<path class="rb-pf-l" d="M58 22H66M22 58V66"/>' +
    '<path class="rb-pf-f" d="M29 29C35 31 39 36 41 41C36 39 31 35 29 29Z"/>' +
    '<path class="rb-pf-f" d="M13 7L19 13L13 19L7 13Z"/>' +
    '<circle class="rb-pf-f" cx="68.5" cy="22" r="1.4"/><circle class="rb-pf-f" cx="22" cy="68.5" r="1.4"/>';
  var CREST =   // centred on x = 0, outer line at y = 10, inner at y = 15
    '<path class="rb-pf-l" d="M-5 18C-11 27-23 27-27 20C-30 15-23 12-21 17"/>' +
    '<path class="rb-pf-l" d="M5 18C11 27 23 27 27 20C30 15 23 12 21 17"/>' +
    '<path class="rb-pf-l" d="M-27 15H-34M27 15H34"/>' +
    '<path class="rb-pf-f" d="M0 8L5.5 15L0 22L-5.5 15Z"/>' +
    '<path class="rb-pf-f" d="M0 24C3 28 3 32 0 35C-3 32-3 28 0 24Z"/>';
  var SIDE = '<path class="rb-pf-f" d="M12.5 -6L16.5 0L12.5 6L8.5 0Z"/>';
  var drawn = false;
  var frame = function (animate) {
    if (!pframe) return;
    var W = innerWidth, H = innerHeight, k = W >= 900 ? 1.3 : 1, c = 74 * k, o = 10 * k, n = 15 * k, g = 34 * k;
    var at = function (x, y, sx, sy, body) { return '<g transform="translate(' + x + ' ' + y + ') scale(' + sx + ' ' + sy + ')">' + body + '</g>'; };
    var line = function (d, cls) { return '<path class="rb-pf-l' + (cls || '') + '" d="' + d + '" style="stroke-width:' + (cls ? 1.3 * k : .7 * k) + 'px"/>'; };
    var geo =
      line('M' + c + ' ' + o + 'H' + (W - c) + 'M' + c + ' ' + (H - o) + 'H' + (W - c), ' w') +
      line('M' + o + ' ' + c + 'V' + (H - c) + 'M' + (W - o) + ' ' + c + 'V' + (H - c), ' w') +
      line('M' + c + ' ' + n + 'H' + (W / 2 - g) + 'M' + (W / 2 + g) + ' ' + n + 'H' + (W - c) +
           'M' + c + ' ' + (H - n) + 'H' + (W / 2 - g) + 'M' + (W / 2 + g) + ' ' + (H - n) + 'H' + (W - c) +
           'M' + n + ' ' + c + 'V' + (H - c) + 'M' + (W - n) + ' ' + c + 'V' + (H - c)) +
      at(0, 0, k, k, CORNER) + at(W, 0, -k, k, CORNER) + at(0, H, k, -k, CORNER) + at(W, H, -k, -k, CORNER) +
      at(W / 2, 0, k, k, CREST) + at(W / 2, H, k, -k, CREST) +
      at(0, H / 2, k, k, SIDE) + at(W, H / 2, -k, k, SIDE);
    geo = geo.replace(/<path /g, '<path pathLength="1" ');   // so the draw-in dash (1) is exactly one whole line
    var box = 'viewBox="0 0 ' + W + ' ' + H + '" width="' + W + '" height="' + H + '"';
    pframe.innerHTML =
      '<svg class="rb-pf-base" ' + box + '><defs>' +
      '<linearGradient id="rb-pf-silver" gradientUnits="userSpaceOnUse" x1="0" y1="0" x2="' + W + '" y2="' + H + '">' +
      '<stop offset="0" stop-color="#ffffff"/><stop offset=".3" stop-color="#bccbf4"/><stop offset=".5" stop-color="#ffffff"/>' +
      '<stop offset=".75" stop-color="#a9bcef"/><stop offset="1" stop-color="#ffffff"/></linearGradient>' +
      '<linearGradient id="rb-pf-sheen" gradientUnits="userSpaceOnUse" x1="0" y1="0" x2="' + W + '" y2="' + H + '">' +
      '<stop offset=".42" stop-color="#ffe6b0" stop-opacity="0"/><stop offset=".5" stop-color="#fff6de"/><stop offset=".58" stop-color="#ffe6b0" stop-opacity="0"/>' +
      '<animateTransform attributeName="gradientTransform" type="translate" values="' + (-W) + ' ' + (-H) + ';' + W + ' ' + H + ';' + W + ' ' + H + '" keyTimes="0;.55;1" dur="9s" repeatCount="indefinite"/>' +
      '</linearGradient></defs>' + geo + '</svg>' +
      '<svg class="rb-pf-sheen" ' + box + '>' + geo + '</svg>';
    pframe.classList.toggle('is-drawing', !!animate && !drawn && !reduce);
    pframe.classList.add('is-shown');
    if (animate && !drawn) { drawn = true; setTimeout(function () { pframe.classList.remove('is-drawing'); }, 3200); }
  };
  var frameT = 0;
  addEventListener('resize', function () { clearTimeout(frameT); frameT = setTimeout(function () { if (drawn) frame(false); }, 150); });

  var start = function () { root.classList.add('is-open'); kit.reveal('.ik-r'); setTimeout(function () { frame(true); }, cover ? 500 : 200); };
  var land = function () { root.classList.add('rb-landed'); };
  if (!cover) { start(); land(); return; }

  var stage = document.getElementById('rb-stage');
  var body = document.getElementById('rb-cover-body');
  var dusk = cover.querySelector('.rb-dusk');

  // depth: the stage layers follow the pointer
  if (!reduce) {
    cover.addEventListener('pointermove', function (e) {
      if (e.pointerType === 'touch') return;
      stage.style.setProperty('--px', ((e.clientX / innerWidth - .5) * 2).toFixed(3));
      stage.style.setProperty('--py', ((e.clientY / innerHeight - .5) * 2).toFixed(3));
    });
  }

  kit.lock(true);

  /* ───────── intro: the royal curtain opens onto the stage ─────────
     The curtain picture (cover-fit to the screen) is drawn on a canvas as two halves of real cloth. Opening (by itself
     1.2 s after the picture is ready, or on a tap): each half is drawn back to its side. Every thin column of the
     cloth is placed by x(u) = L·s·(u + c/(2πn)·sin 2πnu): s shrinks the half to a bundle 16 % wide, the sine packs the
     cloth into n soft pleats (compressed in the valleys, stretched over the crests), and each column is shaded by the
     same wave (dark valleys, light crests) as it gathers. Rows lower down follow a little later, so the hem trails the
     top and swings in; a soft shadow falls from the moving hem onto the stage. Once gathered, the drapes hold, then
     slide out to the sides and fade, and the stage cover's own entrance plays (.rb-intro-on removed). */
  var intro = document.getElementById('rb-intro');
  var introDone = function () { root.classList.remove('rb-intro-on'); };
  if (intro) {
    var introOpened = false, ready = false, pic = new Image(), cv, ctx, src, W, H, dpr, layout;
    var D = 3000, LAG = 520, B = .16;
    var ease = function (p) { p = Math.max(0, Math.min(1, p)); return p < .5 ? 4 * p * p * p : 1 - Math.pow(-2 * p + 2, 3) / 2; };
    // g: how far a row (y 0 = top … 1 = hem) has gathered at time t; the hem swings a little past and settles
    var gAt = function (t, y) {
      var p = (t - LAG * y) / D, e = ease(p);
      return e + (p > .55 && p < 1.25 ? Math.sin((p - .55) / .7 * Math.PI) * .035 * y : 0);
    };
    // where column u (0 = outer edge … 1 = inner hem) of a half lands, as a distance from that half's outer edge
    var xAt = function (u, g) {
      var L = layout.half, s = 1 - g * (1 - B), c = Math.min(1, g) * .82, n = layout.n;
      return L * s * (u + c / (2 * Math.PI * n) * Math.sin(2 * Math.PI * n * u));
    };
    var draw = function (t) {
      var L = layout.half, C = layout.cols, R = layout.rows, rh = cv.height / R, n = layout.n;
      ctx.clearRect(0, 0, cv.width, cv.height);
      for (var side = 0; side < 2; side++) {
        for (var r = 0; r < R; r++) {
          // each column piece is a slanted strip from this row's top to its bottom (the gather at the top edge and at
          // the bottom edge of the row), so the hem is one smooth line instead of steps
          var gT = gAt(t, r / R), gB = gAt(t, (r + 1) / R), g = (gT + gB) / 2;
          var y0 = Math.floor(r * rh), h = Math.ceil(rh) + 1;
          for (var i = 0; i < C; i++) {
            var u0 = i / C, u1 = (i + 1) / C;
            var aT = xAt(u0, gT), bT = xAt(u1, gT), aB = xAt(u0, gB);
            var sx = u0 * L, sw = L / C;                          // source: the column's place in the closed curtain
            var dw = Math.max(.6, bT - aT) + .8;                  // + a hair of overlap: no seams
            var dx = aT, slant = (aB - aT) / h;
            if (side === 1) { sx = cv.width - u1 * L; dx = cv.width - bT - .8; slant = -slant; }
            ctx.setTransform(1, 0, slant, 1, dx, y0);
            ctx.drawImage(src, sx, y0, sw, h, 0, 0, dw, h);
            if (g > .01) {                                         // pleats: dark valleys, soft light on the crests
              var wv = Math.cos(2 * Math.PI * n * (u0 + u1) / 2);
              ctx.fillStyle = wv > 0 ? 'rgba(255,255,255,' + (wv * .16 * g).toFixed(3) + ')' : 'rgba(14,28,84,' + (-wv * .42 * g).toFixed(3) + ')';
              ctx.fillRect(0, 0, dw, h);
            }
          }
          ctx.setTransform(1, 0, 0, 1, 0, 0);
          // a soft shadow cast by the moving hem onto the stage
          if (g > .01 && g < .999) {                               // slanted like the cloth, so it follows the hem
            var hemT = xAt(1, gT), hemB = xAt(1, gB), shw = 46 * dpr * (1 - g * .5);
            var sl = (hemB - hemT) / h;
            if (side === 0) ctx.setTransform(1, 0, sl, 1, hemT, y0);
            else ctx.setTransform(-1, 0, -sl, 1, cv.width - hemT, y0);   // mirrored: the shadow falls to the left
            var gr = ctx.createLinearGradient(0, 0, shw, 0);
            gr.addColorStop(0, 'rgba(10,22,70,' + (.28 * Math.min(1, g * 6)).toFixed(3) + ')');
            gr.addColorStop(1, 'rgba(10,22,70,0)');
            ctx.fillStyle = gr;
            ctx.fillRect(0, 0, shw, h);
            ctx.setTransform(1, 0, 0, 1, 0, 0);
          }
        }
      }
    };
    var setup = function () {
      W = innerWidth; H = innerHeight; dpr = Math.min(devicePixelRatio || 1, W >= 900 ? 1 : 1.5);   // soft cloth: no need for full retina
      cv = document.createElement('canvas');
      cv.width = Math.round(W * dpr); cv.height = Math.round(H * dpr);
      intro.insertBefore(cv, intro.firstChild);
      ctx = cv.getContext('2d');
      // the picture cover-fitted to the screen once, so every slice is a plain copy
      src = document.createElement('canvas');
      src.width = cv.width; src.height = cv.height;
      var s = Math.max(cv.width / pic.naturalWidth, cv.height / pic.naturalHeight);
      var iw = pic.naturalWidth * s, ih = pic.naturalHeight * s;
      src.getContext('2d').drawImage(pic, (cv.width - iw) / 2, (cv.height - ih) / 2, iw, ih);
      var half = cv.width / 2;
      var nP = W >= 900 ? 11 : 8;
      layout = { half: half, cols: nP * 8, rows: W >= 900 ? 7 : 9, n: nP };   // 8 columns per pleat
      draw(0);
      intro.classList.add('is-cut');
    };
    var openCurtain = function () {
      if (introOpened || !ready) return;
      introOpened = true;
      intro.classList.add('is-opening');
      kit.sfx('whoosh', .25);
      if (reduce) { intro.classList.add('is-gone'); introDone(); setTimeout(function () { intro.remove(); }, 800); return; }
      var t0 = performance.now(), END = D + LAG + 380;
      setTimeout(introDone, 1100);                             // the stage comes alive behind the opening curtain
      var tick = function (now) {
        var t = now - t0;
        draw(Math.min(t, END));
        if (t < END) { requestAnimationFrame(tick); return; }
        // gathered: hold a moment, then the drapes slide out to the sides and fade
        setTimeout(function () {
          cv.animate([{ transform: 'scaleX(1)', opacity: 1 }, { transform: 'scaleX(1.35)', opacity: 0 }],
            { duration: 1000, easing: 'cubic-bezier(.5,0,.75,0)', fill: 'forwards' });
          intro.classList.add('is-gone');
          setTimeout(function () { intro.remove(); }, 1100);
        }, 350);
      };
      requestAnimationFrame(tick);
    };
    // review aid: ?curtain=1500 freezes the curtain at that moment (ms into the opening) instead of playing it
    var freeze = new URLSearchParams(location.search).get('curtain');
    var go = function () {
      if (ready) return;
      ready = true;
      setup();
      if (freeze !== null) { intro.classList.add('is-opening'); draw(+freeze || 0); return; }
      setTimeout(openCurtain, 1200);
    };
    intro.addEventListener('click', function () { openCurtain(); });
    pic.onload = go;
    pic.onerror = function () { intro.remove(); introDone(); };
    pic.src = intro.getAttribute('data-src');
    if (pic.complete && pic.naturalWidth) go();
    setTimeout(function () { if (!ready) { intro.remove(); introDone(); } }, 6000);   // never stuck behind the curtain
  }

  var opened = false;
  document.getElementById('rb-open').addEventListener('click', function () {
    if (opened) return;
    opened = true;
    kit.startSong();
    kit.sfx('reveal', .35);
    var guestName = document.getElementById('rb-guest-name');
    var finish = function () {
      kit.lock(false);
      setTimeout(function () {
        if (!guestName) return;
        var r = guestName.getBoundingClientRect();
        kit.burst(r.left + r.width / 2, r.top + r.height / 2, { n: 16, colors: COLORS });
        kit.sfx('chime', .28);
      }, 1100);
    };
    if (reduce) {
      start(); land();
      cover.classList.add('is-gone');
      finish();
      return;
    }

    // 1 · the words float up and away, florets from the button
    var br = this.getBoundingClientRect();
    florets(br.left + br.width / 2, br.top + br.height / 2, { n: 14, spread: 130 });
    cover.classList.add('is-opening');
    Array.prototype.forEach.call(body.children, function (el, i) {
      el.animate([{ opacity: 1, transform: 'none' }, { opacity: 0, transform: 'translateY(-34px) scale(.96)' }],
        { duration: 650, delay: i * 55, easing: 'cubic-bezier(.5,0,.3,1)', fill: 'forwards' });
    });

    // 2 · walk onto the stage: it zooms in, the lights dim to royal blue, florets fly at the camera
    setTimeout(function () {
      kit.sfx('whoosh', .3);
      stage.animate([{ transform: 'scale(1)' }, { transform: 'scale(2.2)' }], { duration: 1800, easing: 'cubic-bezier(.55,0,.25,1)', fill: 'forwards' });
      dusk.animate([{ opacity: 0 }, { opacity: 1 }], { duration: 1100, delay: 600, easing: 'ease-in-out', fill: 'forwards' });
      florets(innerWidth / 2, innerHeight * .5, { n: 34, spread: Math.max(innerWidth, innerHeight) * .8, toward: true, dur: 1500, stagger: 700, min: 8, max: 16 });
    }, 380);

    // 3 · the page is there under the blue (same gradient): fade the cover away, the first lines rise in
    setTimeout(function () {
      start();
      kit.settle(function () {
        cover.classList.add('is-gone');
        land();
        kit.sfx('chime', .22);
        petals(innerWidth / 2, innerHeight * .2, 8);
        finish();
      });
    }, 2100);
  });
})();
