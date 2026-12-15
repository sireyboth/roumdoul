/* Garden Elegance Wedding — resources/views/invitations/templates/wedding/garden-elegance-wedding.blade.php (prefix rb).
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
  var COLORS = ['#ffffff', '#f1ecd8', '#c9d3b8', '#9fb48f', '#6f8c6a', '#d9c08a'];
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
    '<defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#bccfae"/><stop offset="1" stop-color="#5f7b5a"/></linearGradient></defs><path d="' + HEART + '" fill="url(#g)" stroke="#fff" stroke-width=".8"/>',
    '<path d="' + HEART + '" fill="none" stroke="#7f9a78" stroke-width="1.6"/>',
    '<path d="' + HEART + '" fill="#a9bf98"/>',
    '<path d="' + HEART + '" fill="#e8e2c6"/><path d="M17.5 6.2l.6 1.5 1.5.6-1.5.6-.6 1.5-.6-1.5-1.5-.6 1.5-.6z" fill="#fff6de"/>',
    '<path d="' + HEART + '" fill="#7f9a78" stroke="#ffffff" stroke-width="1"/>'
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
    var W = innerWidth, H = innerHeight, k = W >= 900 ? 1.3 : 1, ox = W >= 900 ? Math.round(W * .15) : 0, Wf = W - 2 * ox, c = 74 * k, o = 10 * k, n = 15 * k, g = 34 * k;
    var at = function (x, y, sx, sy, body) { return '<g transform="translate(' + x + ' ' + y + ') scale(' + sx + ' ' + sy + ')">' + body + '</g>'; };
    var line = function (d, cls) { return '<path class="rb-pf-l' + (cls || '') + '" d="' + d + '" style="stroke-width:' + (cls ? 1.3 * k : .7 * k) + 'px"/>'; };
    var geo =
      line('M' + c + ' ' + o + 'H' + (Wf - c) + 'M' + c + ' ' + (H - o) + 'H' + (Wf - c), ' w') +
      line('M' + o + ' ' + c + 'V' + (H - c) + 'M' + (Wf - o) + ' ' + c + 'V' + (H - c), ' w') +
      line('M' + c + ' ' + n + 'H' + (Wf / 2 - g) + 'M' + (Wf / 2 + g) + ' ' + n + 'H' + (Wf - c) +
           'M' + c + ' ' + (H - n) + 'H' + (Wf / 2 - g) + 'M' + (Wf / 2 + g) + ' ' + (H - n) + 'H' + (Wf - c) +
           'M' + n + ' ' + c + 'V' + (H - c) + 'M' + (Wf - n) + ' ' + c + 'V' + (H - c)) +
      at(0, 0, k, k, CORNER) + at(Wf, 0, -k, k, CORNER) + at(0, H, k, -k, CORNER) + at(Wf, H, -k, -k, CORNER) +
      at(Wf / 2, 0, k, k, CREST) + at(Wf / 2, H, k, -k, CREST) +
      at(0, H / 2, k, k, SIDE) + at(Wf, H / 2, -k, k, SIDE);geo = '<g transform="translate(' + ox + ' 0)">' + geo.replace(/<path /g, '<path pathLength="1" ') + '</g>';   // so the draw-in dash (1) is exactly one whole line
    var box = 'viewBox="0 0 ' + W + ' ' + H + '" width="' + W + '" height="' + H + '"';
    pframe.innerHTML =
      '<svg class="rb-pf-base" ' + box + '><defs>' +
      '<linearGradient id="rb-pf-silver" gradientUnits="userSpaceOnUse" x1="0" y1="0" x2="' + W + '" y2="' + H + '">' +
      '<stop offset="0" stop-color="#b8993f"/><stop offset=".3" stop-color="#e6d296"/><stop offset=".5" stop-color="#b8993f"/>' +
      '<stop offset=".75" stop-color="#d4bc78"/><stop offset="1" stop-color="#b8993f"/></linearGradient>' +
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

  /* ───────── intro: the warm-cream video plays over the stage cover ─────────
     Muted + playsinline so it autoplays. When it ends (or the guest taps it, or it cannot play / stalls) it fades out and
     the stage cover's own entrance plays (.rb-intro-on removed, a moment before the fade finishes). */
  var intro = document.getElementById('rb-intro');
  /* gold sparkle sweep (flash-ligh-black.mp4) laid over scene 1 (the cover): starts when the intro fades out, plays once, fades when the guest taps open */
  var flash = root.querySelector('.rb-flash'), flashVid = document.getElementById('rb-flash-video'), flashStarted = false;
  var startFlash = function () {
    if (flashStarted || !flash || !flashVid || reduce) return;
    flashStarted = true;
    flashVid.loop = false;
    var pr = flashVid.play(); if (pr && pr.catch) pr.catch(function () {});
    flash.classList.add('is-on');
    flashVid.addEventListener('timeupdate', function () {
      if (isFinite(flashVid.duration) && flashVid.duration - flashVid.currentTime < 1.4) flash.classList.remove('is-on');
    });
    flashVid.addEventListener('ended', function () { flash.classList.remove('is-on'); });
  };
  /* scene 1 plays for 8 s, then walks into scene 2 by itself (the open button + guest card are hidden) */
  var autoOpen = function () { setTimeout(function () { var b = document.getElementById('rb-open'); if (b) b.click(); }, 8000); };
  var introDone = function () { autoOpen(); root.classList.remove('rb-intro-on'); setTimeout(startFlash, reduce ? 0 : 1400); /* sparkles join once the dissolve is nearly done */ };
  if (!intro) {
    /* no intro film: the cover shows straight away, the sparkles join shortly after */
    setTimeout(startFlash, reduce ? 0 : 600);
    autoOpen();
  } else {
    var vid = document.getElementById('rb-intro-video'), introOpened = false, guard;
    var endIntro = function () {
      if (introOpened) return;
      introOpened = true;
      clearTimeout(guard);
      kit.sfx('whoosh', .25);
      intro.classList.add('is-gone');
      /* the cover's entrance starts with the dissolve (not after it), so the film melts into the cover as it builds up */
      introDone();
      setTimeout(function () { intro.remove(); }, 2200);
    };
    /* start the slow dissolve while the film is still playing its last (misty) second, so it never cuts / jumps to the cover */
    if (vid) vid.addEventListener('timeupdate', function () {
      if (isFinite(vid.duration) && vid.currentTime > 1 && vid.duration - vid.currentTime < .9) endIntro();
    });
    // never stuck behind the video: if it has not started in 6 s, or runs on past its length, move on
    var arm = function (ms) { clearTimeout(guard); guard = setTimeout(endIntro, ms); };
    arm(6000);
    var slides = intro.querySelectorAll('.rb-intro-slide');
    if (!vid && slides.length && !reduce) {
      /* photo slideshow: one slide at a time (cross-fade), the last one hands over to the cover */
      var per = +intro.getAttribute('data-ms') || 2800, n = 0;
      var next = function () {
        if (introOpened) return;
        if (n >= slides.length) { endIntro(); return; }
        slides[n].style.zIndex = n + 1;   /* the new photo opens over the old one (clip-path reveal in the CSS) */
        slides[n].classList.add('is-on');
        if (n > 0) kit.sfx('pop', .15);
        n++;
        setTimeout(next, per);
      };
      arm(per * slides.length + 2500);
      next();
    } else if (reduce || !vid) { endIntro(); }
    else {
      vid.addEventListener('playing', function () { arm((isFinite(vid.duration) ? vid.duration : 12) * 1000 + 2500); });
      vid.addEventListener('ended', endIntro);
      vid.addEventListener('error', endIntro);
      var pr = vid.play(); if (pr && pr.catch) pr.catch(function () { /* autoplay refused: the 6 s guard moves on */ });
    }
    intro.addEventListener('click', endIntro);
  }

  var opened = false;
  document.getElementById('rb-open').addEventListener('click', function () {
    if (opened) return;
    opened = true;
    if (flash) flash.classList.remove('is-on');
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

    // 2 · the page, as soon as the cover is out of the way (used by both the photo show and the plain walk-on)
    var enterPage = function () {
      start();
      kit.settle(function () {
        cover.classList.add('is-gone');
        land();
        kit.sfx('chime', .22);
        petals(innerWidth / 2, innerHeight * .2, 8);
        finish();
      });
    };

    // 2a · fallback (no photos / photos failed): walk onto the stage — it zooms in, the lights dim, florets fly at the camera
    var walkOn = function () {
      setTimeout(function () {
        kit.sfx('whoosh', .3);
        stage.animate([{ transform: 'scale(1)' }, { transform: 'scale(2.2)' }], { duration: 1800, easing: 'cubic-bezier(.55,0,.25,1)', fill: 'forwards' });
        dusk.animate([{ opacity: 0 }, { opacity: 1 }], { duration: 1100, delay: 600, easing: 'ease-in-out', fill: 'forwards' });
        florets(innerWidth / 2, innerHeight * .5, { n: 34, spread: Math.max(innerWidth, innerHeight) * .8, toward: true, dur: 1500, stagger: 700, min: 8, max: 16 });
      }, 0);
      setTimeout(enterPage, 1720);
    };

    // 2b · the photo show
    var show = document.getElementById('rb-show');
    if (!show) { setTimeout(walkOn, 380); return; }
    var photos = [];
    try { photos = JSON.parse(show.getAttribute('data-photos') || '[]'); } catch (e) { photos = []; }
    for (var si = photos.length - 1; si > 0; si--) { var sj = (Math.random() * (si + 1)) | 0, tmp = photos[si]; photos[si] = photos[sj]; photos[sj] = tmp; }   // random order
    photos = photos.slice(0, 5);
    var loaded = Promise.race([
      Promise.all(photos.map(function (src) {
        return new Promise(function (res) { var im = new Image(); im.onload = function () { res(src); }; im.onerror = function () { res(null); }; im.src = src; });
      })),
      new Promise(function (res) { setTimeout(function () { res(photos); }, 3500); })
    ]).then(function (list) { return list.filter(Boolean); });

    setTimeout(function () { loaded.then(function (list) { if (list.length) runShow(list); else walkOn(); }); }, 520);

    function runShow(list) {
      var veil = show.querySelector('.rb-show-veil');
      var dots = document.getElementById('rb-show-dots'), skip = document.getElementById('rb-show-skip');
      var cv = document.getElementById('rb-show-smoke'), g = cv.getContext('2d');
      var dpr = Math.min(window.devicePixelRatio || 1, 2), puffs = [], raf = 0, timers = [], ending = false;
      var later = function (fn, ms) { var t = setTimeout(fn, ms); timers.push(t); return t; };

      /* — smoke: soft wispy sprites (cream / pale sage), drawn rising, swelling, turning and fading — */
      var SHADES = ['255,252,243', '255,250,236', '238,242,228', '216,226,203'];
      var sprites = [];
      for (var k = 0; k < 5; k++) {
        var sc = document.createElement('canvas'); sc.width = sc.height = 200;
        var sg = sc.getContext('2d');
        for (var b = 0; b < 11; b++) {
          var bx = 100 + rnd(-48, 48), by = 100 + rnd(-48, 48), br = rnd(30, 64), col = SHADES[(Math.random() * SHADES.length) | 0];
          var gr = sg.createRadialGradient(bx, by, 0, bx, by, br);
          gr.addColorStop(0, 'rgba(' + col + ',.55)'); gr.addColorStop(.55, 'rgba(' + col + ',.22)'); gr.addColorStop(1, 'rgba(' + col + ',0)');
          sg.fillStyle = gr; sg.beginPath(); sg.arc(bx, by, br, 0, 6.2832); sg.fill();
        }
        sg.globalCompositeOperation = 'destination-in';
        var mk = sg.createRadialGradient(100, 100, 0, 100, 100, 100);
        mk.addColorStop(0, '#000'); mk.addColorStop(.5, '#000'); mk.addColorStop(1, 'rgba(0,0,0,0)');
        sg.fillStyle = mk; sg.fillRect(0, 0, 200, 200);
        sprites.push(sc);
      }
      var fit = function () { cv.width = Math.round(innerWidth * dpr); cv.height = Math.round(innerHeight * dpr); };
      fit(); addEventListener('resize', fit);
      var ease = function (x) { return x * x * (3 - 2 * x); };
      var tick = function (now) {
        g.setTransform(1, 0, 0, 1, 0, 0); g.clearRect(0, 0, cv.width, cv.height);
        for (var i = puffs.length - 1; i >= 0; i--) {
          var p = puffs[i], age = (now - p.t0) / p.life;
          if (age < 0) continue;
          if (age >= 1) { puffs.splice(i, 1); continue; }
          var a = age < .32 ? ease(age / .32) : 1 - ease((age - .32) / .68), sec = age * p.life / 1000, s = p.size * (1 + p.grow * ease(age));
          g.globalAlpha = a * p.alpha;
          g.setTransform(dpr, 0, 0, dpr, 0, 0);
          g.translate(p.x + p.vx * sec, p.y + p.vy * sec);
          g.rotate(p.rot + p.rv * sec);
          g.drawImage(p.img, -s / 2, -s / 2, s, s);
        }
        raf = puffs.length ? requestAnimationFrame(tick) : 0;
        if (!raf) g.clearRect(0, 0, cv.width, cv.height);
      };
      var puff = function (cx, cy, w, h, n, o) {
        var now = performance.now();
        for (var i = 0; i < n; i++) {
          puffs.push({
            x: cx + rnd(-w / 2, w / 2), y: cy + rnd(-h / 2, h / 2), size: o.size * rnd(.55, 1.1), grow: rnd(.35, .8),
            vx: rnd(-22, 22), vy: -rnd(14, 52), rot: rnd(0, 6.28), rv: rnd(-.25, .25),
            t0: now + rnd(0, o.delay), life: rnd(1700, 2700), alpha: o.alpha * rnd(.65, 1), img: sprites[(Math.random() * sprites.length) | 0]
          });
        }
        if (!raf) raf = requestAnimationFrame(tick);
      };
      /* — a collage: each photo rises out of a puff of smoke at a random place and stays; the next one lands elsewhere — */
      var portrait = innerHeight >= innerWidth * .77, W0 = innerWidth, H0 = innerHeight;
      var PH = portrait ? Math.min(H0 * .27, W0 * .56) : Math.min(H0 * .44, W0 * .3);          // photo height
      var SLOTS = portrait
        ? [[.29, .2], [.71, .34], [.29, .5], [.71, .66], [.5, .82]]
        : [[.2, .32], [.42, .7], [.62, .3], [.82, .68], [.5, .5]];
      for (var q = SLOTS.length - 1; q > 0; q--) { var r2 = (Math.random() * (q + 1)) | 0, t2 = SLOTS[q]; SLOTS[q] = SLOTS[r2]; SLOTS[r2] = t2; }   // random places
      var shown = [];
      /* silk threads: fine glossy strands that draw themselves from one photo to the next, sagging a little and swaying (behind the photos) */
      var NS = 'http://www.w3.org/2000/svg';
      var silk = document.createElementNS(NS, 'svg');
      silk.setAttribute('class', 'rb-show-silk'); silk.setAttribute('width', W0); silk.setAttribute('height', H0);
      silk.setAttribute('viewBox', '0 0 ' + W0 + ' ' + H0); silk.setAttribute('aria-hidden', 'true');
      show.insertBefore(silk, cv);
      var thread = function (a, b) {
        var mx = (a.x + b.x) / 2, my = (a.y + b.y) / 2 + Math.hypot(a.x - b.x, a.y - b.y) * .14;   // sag
        var d = 'M' + a.x.toFixed(1) + ' ' + a.y.toFixed(1) + ' Q' + mx.toFixed(1) + ' ' + my.toFixed(1) + ' ' + b.x.toFixed(1) + ' ' + b.y.toFixed(1);
        var g2 = document.createElementNS(NS, 'g'); g2.setAttribute('class', 'rb-silk-g'); g2.style.animationDelay = (-Math.random() * 4).toFixed(2) + 's';
        [['rb-silk-glow', 3.2], ['rb-silk-core', 1.1], ['rb-silk-shine', .5]].forEach(function (c) {
          var pth = document.createElementNS(NS, 'path');
          pth.setAttribute('d', d); pth.setAttribute('class', c[0]); pth.setAttribute('stroke-width', c[1]);
          g2.appendChild(pth);
          var len = pth.getTotalLength();
          pth.style.strokeDasharray = len; pth.style.strokeDashoffset = len;
          pth.animate([{ strokeDashoffset: len }, { strokeDashoffset: 0 }], { duration: 900, easing: 'cubic-bezier(.3,.7,.2,1)', fill: 'forwards' });
        });
        silk.appendChild(g2);
      };
      var HOLD = 1150;
      var place = function (i) {
        var s = SLOTS[i % SLOTS.length], h = PH, w = PH * .8;
        var cx = W0 * (s[0] + rnd(-.025, .025)), cy = H0 * (s[1] + rnd(-.02, .02));
        var el = document.createElement('div');
        el.className = 'rb-show-photo';
        el.style.cssText = 'left:' + (cx - w / 2).toFixed(1) + 'px;top:' + (cy - h / 2).toFixed(1) + 'px;width:' + w.toFixed(1) + 'px;height:' + h.toFixed(1) + 'px';
        var img = document.createElement('img'); img.alt = ''; img.draggable = false; img.src = list[i];
        var inner = document.createElement('div'); inner.className = 'rb-show-in'; inner.appendChild(img); el.appendChild(inner);
        show.insertBefore(el, cv);
        return { el: el, img: img, x: cx, y: cy, w: w, h: h, rot: rnd(-7, 7) };
      };
      /* each photo whips in fast from the left or right edge (alternating), brakes into slow motion, then lands with a small "boom" overshoot */
      /* each photo "booms" in: it starts tiny and tilted back in 3D, blooms past full size with a spring, settles, and a golden
         ring of light + a sheen sweep mark the landing (the side it leans from alternates) */
      var rise = function (p, dir) {
        p.el.style.visibility = 'visible';
        p.el.style.transformOrigin = '50% 60%';
        var P = 'perspective(900px) ';
        p.el.animate([
          { opacity: 0, filter: 'blur(12px) brightness(1.4)', transform: P + 'translateY(60px) rotateX(38deg) rotateY(' + (dir * -40) + 'deg) scale(.25) rotate(' + (p.rot + dir * 14) + 'deg)', easing: 'cubic-bezier(.2,.9,.25,1)' },
          { opacity: 1, filter: 'blur(0) brightness(1.08)', transform: P + 'translateY(-8px) rotateX(-4deg) rotateY(' + (dir * 5) + 'deg) scale(1.16) rotate(' + (p.rot - dir * 2) + 'deg)', offset: .58, easing: 'cubic-bezier(.4,0,.3,1)' },
          { opacity: 1, filter: 'blur(0) brightness(1)', transform: P + 'translateY(2px) rotateX(1deg) rotateY(0) scale(.97) rotate(' + p.rot + 'deg)', offset: .78, easing: 'ease-in-out' },
          { opacity: 1, filter: 'blur(0) brightness(1)', transform: P + 'translateY(0) rotateX(0) rotateY(0) scale(1) rotate(' + p.rot + 'deg)' }
        ], { duration: 1500, fill: 'forwards' });
        later(function () {
          p.el.classList.add('is-landed');
          var ring = document.createElement('i'); ring.className = 'rb-show-ring';
          ring.style.left = p.x + 'px'; ring.style.top = p.y + 'px';
          show.insertBefore(ring, cv);
          var big = Math.max(p.w, p.h) / 10 * 2.6;
          ring.animate([{ opacity: .95, transform: 'scale(.6)' }, { opacity: 0, transform: 'scale(' + big.toFixed(1) + ')' }], { duration: 950, easing: 'cubic-bezier(.1,.7,.3,1)', fill: 'forwards' }).onfinish = function () { ring.remove(); };
        }, 880);
        p.img.animate([{ transform: 'scale(1.02)' }, { transform: 'scale(1.12)' }], { duration: 9000, easing: 'linear', fill: 'forwards' });
        // a slow float so the collage stays alive
        p.el.animate([{ translate: '0 0' }, { translate: '0 -6px' }, { translate: '0 0' }], { duration: rnd(3600, 5200), iterations: Infinity, easing: 'ease-in-out', delay: 1200 });
      };
      for (var d = 0; d < list.length; d++) dots.appendChild(document.createElement('i'));
      var mark = function (i) { Array.prototype.forEach.call(dots.children, function (el, j) { el.classList.toggle('on', j <= i); }); };

      var finale = function () {
        if (ending) return;
        ending = true; timers.forEach(clearTimeout);
        kit.sfx('whoosh', .3);
        silk.animate([{ opacity: 1 }, { opacity: 0 }], { duration: 700, delay: 200, fill: 'forwards' });
        dots.animate([{ opacity: 1 }, { opacity: 0 }], { duration: 400, fill: 'forwards' });
        skip.animate([{ opacity: 1 }, { opacity: 0 }], { duration: 400, fill: 'forwards' });
        shown.forEach(function (p, i) {
          p.el.animate([{ opacity: 1, filter: 'blur(0)' }, { opacity: 0, filter: 'blur(18px) brightness(1.3)' }], { duration: 900, delay: 200 + i * 40, easing: 'ease-in', fill: 'forwards' });
        });
        // the smoke thickens until the whole screen is white haze …
        var big = Math.max(W0, H0) * .62;
        puff(W0 / 2, H0 / 2, W0 * 1.1, H0 * 1.05, 46, { size: big, alpha: .95, delay: 400 });
        // … and while it hides everything, the page is switched in underneath; then the haze thins and drifts off
        later(function () {
          enterPage();
          veil.animate([{ opacity: 1 }, { opacity: 0 }], { duration: 900, easing: 'ease-out', fill: 'forwards' });
        }, 800);
        later(function () { show.remove(); removeEventListener('resize', fit); cancelAnimationFrame(raf); }, 3600);
      };

      var present = function (i) {
        if (ending) return;
        var p = place(i);
        shown.push(p);
        mark(i);
        var dir = i % 2 ? 1 : -1;   // alternate: from the left, from the right …
        kit.sfx('whoosh', .22);
        rise(p, dir);
        // the landing boom: a burst of smoke + sound as the photo slams in and settles
        later(function () { puff(p.x, p.y, p.w * 1.1, p.h * .9, 10, { size: p.h * .9, alpha: .8, delay: 60 }); kit.sfx(i === 0 ? 'chime' : 'pop', .3); if (i > 0) thread(shown[i - 1], p); if (i === list.length - 1 && list.length > 2) later(function () { thread(p, shown[0]); }, 500); }, 1050);
        later(function () { if (i + 1 >= list.length) later(finale, HOLD + 200); else present(i + 1); }, HOLD);
      };

      show.classList.add('is-on');
      veil.animate([{ opacity: 0 }, { opacity: 1 }], { duration: 800, easing: 'ease-out', fill: 'forwards' });
      dots.animate([{ opacity: 0 }, { opacity: 1 }], { duration: 600, delay: 700, fill: 'forwards' });
      skip.animate([{ opacity: 0 }, { opacity: 1 }], { duration: 600, delay: 900, fill: 'forwards' });
      skip.addEventListener('click', function () { finale(); });
      kit.sfx('whoosh', .25);
      later(function () { present(0); }, 250);
    }
  });
})();


/* 3D butterflies over the bottom flower band: each one follows a smooth wandering path (sum of slow sines, so no loop
   jumps), turns to face where it flies, drifts nearer / farther (depth + size) and beats its wings with glide pauses.
   Three of them now and then glide down, land on a flower of the band, rest with slowly opening wings, and take off. */
(function () {
  'use strict';
  var root = document.querySelector('.rb'), box = document.querySelector('.rb-butterflies');
  if (!root || !box || (window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches)) return;
  var r = function (a, b) { return a + Math.random() * (b - a); };
  var ease = function (x) { return x * x * (3 - 2 * x); };
  /* flower centres in the footer image (fraction of its width / height) */
  var FLOWERS = [[.11, .58], [.22, .44], [.285, .5], [.5, .44], [.715, .58], [.78, .44], [.89, .56]];
  var PERCH = {};   /* no flower band any more, so nobody lands */
  var list = Array.prototype.slice.call(box.querySelectorAll('.rb-bf')).map(function (el, i) {
    return {
      el: el, dir: el.querySelector('.rb-bf-dir'), body: el.querySelector('.rb-bf-body'),
      ph: [r(0, 6.28), r(0, 6.28), r(0, 6.28), r(0, 6.28)],
      sp: [r(.045, .075) * (i % 2 ? -1 : 1), r(.11, .17), r(.07, .11), r(.05, .09)],
      baseY: r(.28, .78), flap: r(9, 13), hd: 0, glide: r(0, 6.28),
      perch: !!PERCH[i], next: r(6, 14), st: 'fly', t1: 0, hold: 0, spot: null, phd: 0
    };
  });
  var W = 0, H = 0, bandH = 0, desk = false, t0 = performance.now(), on = false;
  var measure = function () {
    W = box.clientWidth; H = box.clientHeight;
    desk = matchMedia('(min-width:900px)').matches;
    bandH = desk ? Math.max(110, Math.min(190, innerWidth * .12)) : W * 205 / 696;
  };
  measure(); addEventListener('resize', measure);
  var pos = function (b, t) {
    var x = W * (.5 + .56 * Math.sin(t * b.sp[0] + b.ph[0]) + .08 * Math.sin(t * b.sp[1] * 1.7 + b.ph[1]));
    var y = H * (b.baseY + .17 * Math.sin(t * b.sp[1] + b.ph[1]) + .07 * Math.sin(t * b.sp[2] * 2.3 + b.ph[2]));
    return { x: x, y: y, z: 90 * Math.sin(t * b.sp[3] + b.ph[3]) };
  };
  /* screen point of flower f on tile n (desktop: 8 tiles side by side, odd ones mirrored; phone: one tile) */
  var anchor = function (sp) {
    var tw = desk ? bandH * 696 / 205 : W, off = desk ? (W - 8 * tw) / 2 : 0;
    var fx = sp.mir ? 1 - sp.f[0] : sp.f[0];
    return { x: off + sp.tile * tw + fx * tw, y: H - bandH * (1 - sp.f[1]) - 4 };
  };
  var pickSpot = function () {
    var tw = desk ? bandH * 696 / 205 : W, off = desk ? (W - 8 * tw) / 2 : 0, c = [];
    for (var n = 0; n < (desk ? 8 : 1); n++) FLOWERS.forEach(function (f) {
      var sp = { f: f, tile: n, mir: desk && n % 2 === 1 }, a = anchor(sp);
      if (a.x > W * .06 && a.x < W * .94) c.push(sp);
    });
    return c[Math.floor(Math.random() * c.length)];
  };
  var tick = function (now) {
    requestAnimationFrame(tick);
    if (document.hidden) return;
    if (!on) { if (!root.classList.contains('is-open')) return; on = true; }
    var t = (now - t0) / 1000, dt = Math.min(.05, Math.max(0, t - (tick.last || t))); tick.last = t;
    list.forEach(function (b) {
      /* landing state machine: fly → approach → rest → takeoff → fly; k = how much it is on the flower (0..1) */
      var k = 0;
      if (b.perch) {
        if (b.st === 'fly' && t > b.next) { b.st = 'approach'; b.t1 = t; b.spot = pickSpot(); b.phd = r(-40, 40); b.hold = r(5, 9); }
        else if (b.st === 'approach') { k = ease(Math.min(1, (t - b.t1) / 3.4)); if (k >= 1) { b.st = 'rest'; b.t1 = t; } }
        else if (b.st === 'rest') { k = 1; if (t - b.t1 > b.hold) { b.st = 'takeoff'; b.t1 = t; } }
        else if (b.st === 'takeoff') { k = 1 - ease(Math.min(1, (t - b.t1) / 2.4)); if (k <= 0) { b.st = 'fly'; k = 0; b.next = t + r(9, 18); } }
      }
      var p = pos(b, t), q = pos(b, t + .12);
      var want = Math.atan2(q.y - p.y, q.x - p.x) * 180 / Math.PI + 90;
      var wob = Math.sin(t * b.flap * .5 + b.ph[0]) * 4, x = p.x, y = p.y + wob, z = p.z;
      if (k > 0) {
        var an = anchor(b.spot);
        x += (an.x - x) * k; y += (an.y - y) * k; z *= (1 - k);
        if (k > .55) want = b.phd;
      }
      var d = ((want - b.hd + 540) % 360) - 180;
      b.hd += d * .06;
      var gl = .5 + .5 * Math.sin(t * .55 + b.glide);
      var flying = gl > .22;
      var amp = flying ? 62 : 14, rate = flying ? 1 : .35;
      if (k > .85) { amp = 48; rate = .13; }                /* resting: slow, gentle open and close */
      else if (k > 0) { amp = 40; rate = .6; }              /* settling: slower beats */
      b.amp = (b.amp == null ? amp : b.amp + (amp - b.amp) * .06);
      b.rate = (b.rate == null ? rate : b.rate + (rate - b.rate) * .06);
      b.ph2 = (b.ph2 || 0) + b.flap * b.rate * dt;
      var beat = .5 + .5 * Math.sin(b.ph2);
      var a = 10 + beat * b.amp;
      var s = (.27 + .1 * (p.z / 90)) * (1 - .12 * k);
      var bank = Math.max(-18, Math.min(18, d * .35)) * (1 - k);
      b.el.style.setProperty('--a', a.toFixed(1));
      b.el.style.transform = 'translate3d(' + x.toFixed(1) + 'px,' + y.toFixed(1) + 'px,' + z.toFixed(1) + 'px) rotateX(' + (52 - 16 * k).toFixed(1) + 'deg) scale(' + s.toFixed(3) + ')';
      b.dir.style.transform = 'rotateZ(' + b.hd.toFixed(1) + 'deg)';
      b.body.style.transform = 'rotateY(' + bank.toFixed(1) + 'deg)';
    });
  };
  requestAnimationFrame(tick);
})();
