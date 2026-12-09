/* European Wedding — cover gates, opening, postcards, seals, envelope, spools, petals.
   Markup: resources/views/invitations/templates/wedding/european-wedding.blade.php · built on InviteKit (invite-kit.js). */
(function () {
  'use strict';
  var root = document.querySelector('.eu');
  if (!root || !window.InviteKit) return;

  var cover = document.getElementById('eu-cover');
  var kit = InviteKit({ root: root, cover: !!cover });
  var reduce = kit.reduce;
  var $ = function (id) { return document.getElementById(id); };
  var later = function (fn, ms) { return setTimeout(fn, reduce ? 0 : ms); };
  var center = function (el) { var r = el.getBoundingClientRect(); return { x: r.left + r.width / 2, y: r.top + r.height / 2 }; };
  var GOLD = ['#f6e3b0', '#d8b878', '#fff3d0', '#c9a25a'];

  kit.words('[data-ik="words"]');
  kit.lightbox();
  kit.countdown($('eu-count'));

  /* ───── copy account number ───── */
  root.querySelectorAll('[data-copy]').forEach(function (b) {
    b.addEventListener('click', function () { kit.copy(b.getAttribute('data-copy'), 'បានចម្លងលេខគណនី ✓'); });
  });

  /* ───── RSVP: the reply card gets sealed ───── */
  var rsvpCard = $('eu-rsvp');
  var thanks = $('eu-rsvp-thanks');
  kit.rsvp({
    opts: $('eu-rsvp-opts'), form: $('eu-rsvp-form'), note: $('eu-rsvp-note'),
    url: root.getAttribute('data-rsvp-url') || null,
    onDone: function (status, ok) {
      thanks.textContent = !ok ? 'មានបញ្ហាបន្តិច សូមព្យាយាមម្ដងទៀត' : (status === 'yes' ? 'Merci ! សូមអរគុណ — ជួបគ្នានៅថ្ងៃមង្គល ♥' : 'សូមអរគុណដែលបានជូនដំណឹង។');
      if (!ok || !rsvpCard) return;
      rsvpCard.classList.remove('is-sealed');
      void rsvpCard.offsetWidth;
      rsvpCard.classList.add('is-sealed');
      later(function () {
        kit.sfx('pop', .35);
        var seal = rsvpCard.querySelector('.eu-seal--rsvp');
        if (seal) { var c = center(seal); kit.burst(c.x, c.y, { n: 14, colors: ['#8b2f3c', '#d8b878', '#f0cfc4'] }); }
        if (window.InvFlowers && status === 'yes') { var r = rsvpCard.getBoundingClientRect(); window.InvFlowers.drop(r.left + r.width / 2, r.top, 1); }
      }, 250);
    }
  });

  /* ───── postcards: tap flips to the photo side ───── */
  root.querySelectorAll('.eu-pc.can-flip').forEach(function (pc) {
    var flip = function () {
      var on = pc.classList.toggle('is-flipped');
      pc.setAttribute('aria-pressed', on ? 'true' : 'false');
      kit.sfx('card', .35);
    };
    pc.addEventListener('click', flip);
    pc.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); flip(); }
    });
  });

  /* ───── dress-code spools: a little spin + a puff of that colour ───── */
  root.querySelectorAll('.eu-spool').forEach(function (s) {
    s.addEventListener('click', function () {
      s.classList.remove('is-spin'); void s.offsetWidth; s.classList.add('is-spin');
      kit.sfx('tap', .3);
      var col = getComputedStyle(s.parentNode).getPropertyValue('--c').trim() || '#d8b878';
      var c = center(s);
      kit.burst(c.x, c.y, { n: 8, chars: ['●', '✦'], colors: [col], spread: 50 });
    });
  });

  /* ───── gift envelope ───── */
  var env = $('eu-env'), envBtn = $('eu-env-open');
  if (env && envBtn) {
    envBtn.addEventListener('click', function () {
      if (env.classList.contains('is-open')) return;
      env.classList.add('is-open');
      envBtn.setAttribute('aria-expanded', 'true');
      var hint = $('eu-env-hint'); if (hint) hint.style.visibility = 'hidden';
      kit.sfx('envelope', .45);
      later(function () {
        kit.sfx('chime', .3);
        var c = center(env);
        kit.burst(c.x, c.y - 30, { n: 16, colors: GOLD });
      }, 1100);
    });
  }

  /* ───── finale: throw petals ───── */
  var petals = $('eu-petals');
  if (petals) {
    petals.addEventListener('click', function () {
      kit.sfx('chime', .3); kit.sfx('rustle', .35);
      var c = center(petals);
      kit.burst(c.x, c.y, { n: 18, chars: ['❀', '♥', '✿'], colors: ['#e9c4bd', '#d8b878', '#8b2f3c', '#fff'] });
      if (!window.InvFlowers) return;
      for (var i = 0; i < 9; i++) {
        (function (i) {
          setTimeout(function () { window.InvFlowers.drop(Math.random() * innerWidth, -20 + Math.random() * innerHeight * .3, 1.2); }, i * 90);
        })(i);
      }
    });
  }

  /* ───── reveals: seals press on, postmarks stamp (soft sounds) ───── */
  var onReveal = function (el) {
    if (el.hasAttribute('data-eu-seal')) later(function () { kit.sfx('pop', .22); }, 700);
    if (el.hasAttribute('data-eu-postmark')) later(function () { kit.sfx('tap', .18); }, 750);
  };

  /* ───── hero photo drifts with the scroll ───── */
  var heroImg = $('eu-hero-img');
  if (heroImg && !reduce) {
    kit.onScroll(function (s) {
      if (s.y > s.vh * 1.4) return;
      heroImg.style.setProperty('--hy', (s.y * .08).toFixed(1) + 'px');
    });
  }


  /* ───────────── THE GARDEN: swaying flowers + butterflies (behind both scenes) ─────────────
     Pieces of the same picture (wisteria strands from the top, flower clumps from the bottom) sit exactly on the
     picture and turn round their root: a slow breeze of two unrelated sines + a damped spring that gusts kick.
     Butterflies fly from flower to flower; landing, their wing beats push that clump, and flying past brushes the
     flowers they pass. Regions are fractions of the portrait picture: [x0, x1, bottom] / [x0, x1, top, bottom, floating]. */
  var garden = (function () {
    var wrap = $('eu-garden'), stage = $('eu-stage'), img = $('eu-stage-img'), box = $('eu-flowers'), fliesBox = $('eu-flies');
    var noop = function () {};
    if (!wrap || !stage || !img) return { start: noop, gust: noop, gustAll: noop, scatter: noop, zoom: noop, leaveCover: noop, bloom: noop };

    var STRANDS = [[0, .14, .31], [.10, .25, .27], [.21, .37, .23], [.38, .51, .15], [.49, .62, .17], [.62, .76, .23], [.72, .88, .26], [.85, 1, .31]];
    var BEDS = [[0, .2, .74, 1], [.16, .36, .72, 1], [.32, .5, .76, 1], [.5, .68, .76, 1], [.64, .84, .72, 1], [.8, 1, .74, 1], [0, .28, .46, .72, 1], [.74, 1, .5, .76, 1]];
    var pieces = [], flies = [], isWide = null, src = '', running = false, coverOn = !!cover, lastRustle = 0;

    var add = function (x0, x1, y0, y1, pivot, floating) {
      x0 = Math.max(0, x0); x1 = Math.min(1, x1);
      var w = x1 - x0, h = y1 - y0, el = document.createElement('div'), st = el.style;
      el.className = 'eu-fl';
      st.left = (x0 * 100) + '%'; st.top = (y0 * 100) + '%'; st.width = (w * 100) + '%'; st.height = (h * 100) + '%';
      st.backgroundImage = 'url("' + src + '")';
      st.backgroundSize = (100 / w) + '% ' + (100 / h) + '%';
      st.backgroundPosition = (w < 1 ? x0 / (1 - w) * 100 : 0) + '% ' + (h < 1 ? y0 / (1 - h) * 100 : 0) + '%';
      var vert = pivot === 'top' ? 'linear-gradient(180deg,#000 0,#000 76%,transparent 100%)'
        : floating ? 'linear-gradient(180deg,transparent 0,#000 24%,#000 78%,transparent 100%)'
          : 'linear-gradient(180deg,transparent 0,#000 26%,#000 100%)';
      var mask = 'linear-gradient(90deg,transparent 0,#000 20%,#000 80%,transparent 100%),' + vert;
      st.webkitMaskImage = mask; st.maskImage = mask;
      st.transformOrigin = pivot === 'top' ? '50% 0' : '50% 100%';
      box.appendChild(el);
      pieces.push({ el: el, x: x0 + w / 2, y: pivot === 'top' ? y1 * .7 : y0 + h * .3, top: pivot === 'top',
        a: 0, v: 0, shown: 99, ph: Math.random() * 6.28, sp: .7 + Math.random() * .6, amp: pivot === 'top' ? .75 : .55 });
    };

    var build = function () {
      var wide = matchMedia('(min-aspect-ratio: 1/1)').matches, cur = img.currentSrc || img.src;
      if (wide === isWide && cur === src) return;
      isWide = wide; src = cur; box.textContent = ''; pieces = [];
      if (!wide) {
        STRANDS.forEach(function (s) { add(s[0], s[1], 0, s[2] + .02, 'top'); });
        BEDS.forEach(function (b) { add(b[0], b[1], b[2], b[3], 'bottom', b[4]); });
        return;
      }
      // landscape picture: the portrait scene is the middle tile (x .348 → .652), soft mirrored wings either side
      var L = .348, T = .304, m = function (x) { return L + x * T; }, x;
      STRANDS.forEach(function (s) { add(m(s[0]), m(s[1]), 0, s[2] + .02, 'top'); });
      BEDS.forEach(function (b) { add(m(b[0]), m(b[1]), b[2], b[3], 'bottom', b[4]); });
      for (x = 0; x < L - .03; x += .075) { add(x, x + .09, 0, .31, 'top'); add(1 - x - .09, 1 - x, 0, .31, 'top'); }
      for (x = 0; x < L - .03; x += .09) { add(x, x + .11, .74, 1, 'bottom'); add(1 - x - .11, 1 - x, .74, 1, 'bottom'); }
    };

    // where a piece is on screen right now
    var screenOf = function (p, r) { return { x: r.left + p.x * r.width, y: r.top + p.y * r.height }; };
    var kick = function (p, dir, power) { p.v += (p.top ? -dir : dir) * power; };
    // a puff of air at (x, y): pieces near it bend away from it (or towards `dir` when given)
    var gust = function (x, y, power, radius, dir) {
      var r = stage.getBoundingClientRect(), R = radius || 260;
      pieces.forEach(function (p) {
        var s = screenOf(p, r), dx = s.x - x, dy = s.y - y, f = Math.exp(-(dx * dx + dy * dy) / (R * R));
        if (f < .02) return;
        kick(p, dir || (dx >= 0 ? 1 : -1), power * f * (.8 + Math.random() * .4));
      });
    };
    // a wind crossing the whole garden from one side
    var gustAll = function (power, dir) {
      pieces.forEach(function (p) {
        var x = dir < 0 ? 1 - p.x : p.x;
        setTimeout(function () { kick(p, dir || 1, power * (.7 + Math.random() * .6)); }, (x * 380) | 0);
      });
    };

    /* butterflies */
    var COLORS = [['#f9c4d6', '#e88aac'], ['#d8c7f6', '#a98ee0'], ['#c3dbf3', '#86aedc'], ['#fbe5b3', '#ecbd6a']];
    var wing = function (id, c) {
      var g = 'eu-wg' + id;
      return '<svg viewBox="0 0 50 100"><defs><linearGradient id="' + g + '" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#fff"/><stop offset=".35" stop-color="' + c[0] + '"/><stop offset="1" stop-color="' + c[1] + '"/></linearGradient></defs>'
        + '<path d="M0 48C8 12 38-2 48 12c7 16-12 34-48 38z" fill="url(#' + g + ')" stroke="rgba(110,80,110,.35)" stroke-width="1"/>'
        + '<path d="M0 53c26 2 44 14 38 32-6 14-28 8-38-28z" fill="url(#' + g + ')" stroke="rgba(110,80,110,.35)" stroke-width="1"/>'
        + '<circle cx="32" cy="20" r="3.4" fill="#fff" opacity=".7"/><circle cx="22" cy="72" r="2.4" fill="#fff" opacity=".6"/></svg>';
    };
    var makeFlies = function () {
      var n = matchMedia('(min-aspect-ratio: 1/1)').matches ? 4 : 3;
      for (var i = 0; i < n; i++) {
        var c = COLORS[i % COLORS.length], el = document.createElement('div');
        el.className = 'eu-bfly';
        el.innerHTML = '<span class="w l">' + wing(i + 'l', c) + '</span><span class="w r">' + wing(i + 'r', c) + '</span><i></i>';
        el.style.setProperty('--f', (.13 + Math.random() * .06).toFixed(3) + 's');
        fliesBox.appendChild(el);
        var side = i % 2 ? 1 : -1;
        flies.push({ el: el, x: side > 0 ? innerWidth + 40 : -40, y: innerHeight * (.3 + Math.random() * .4), vx: -side * 60, vy: 0,
          mode: 'wait', t: 0, target: null, tx: 0, ty: 0, head: 0, ph: Math.random() * 6.28, depth: (.8 + Math.random() * .4).toFixed(2), brush: 0, fan: 0 });
      }
    };
    var pickTarget = function (f) {
      var r = stage.getBoundingClientRect(), W = innerWidth, H = innerHeight;
      f.el.classList.remove('is-rest');
      for (var tries = 0; tries < 12; tries++) {
        var p = pieces[(Math.random() * pieces.length) | 0];
        if (!p || p === f.target) continue;
        var s = screenOf(p, r), tx = s.x + (Math.random() - .5) * 40, ty = s.y + (p.top ? 20 : -10) + (Math.random() - .5) * 30;
        if (tx < 24 || tx > W - 24 || ty < 24 || ty > H - 24) continue;
        f.target = p; f.tx = tx; f.ty = ty; f.mode = 'fly';
        return;
      }
      f.target = null; f.tx = W * (.2 + Math.random() * .6); f.ty = H * (.2 + Math.random() * .6); f.mode = 'fly';
    };
    var scatter = function () {
      flies.forEach(function (f) {
        var a = Math.random() * 6.28;
        f.vx = Math.cos(a) * 420; f.vy = Math.sin(a) * 420 - 120; f.mode = 'fly'; f.target = null; f.el.classList.remove('is-rest');
        f.tx = f.x + Math.cos(a) * innerWidth; f.ty = f.y + Math.sin(a) * innerHeight;
        setTimeout(function () { pickTarget(f); }, 1600 + Math.random() * 1200);
      });
    };
    var stepFlies = function (dt, t) {
      flies.forEach(function (f) {
        if (f.mode === 'wait') return;
        if (f.mode === 'rest') {
          f.t -= dt; f.fan -= dt;
          if (f.fan <= 0 && f.target) { f.fan = .5 + Math.random() * .5; kick(f.target, Math.random() < .5 ? -1 : 1, .9); }   // wings fanning the flower
          f.x += Math.sin(t * 2.3 + f.ph) * 6 * dt; f.y += Math.cos(t * 1.9 + f.ph) * 5 * dt;
          f.head += (Math.sin(t * .8 + f.ph) * 14 - f.head) * dt * 2;
          if (f.t <= 0) pickTarget(f);
        } else {
          var dx = f.tx - f.x, dy = f.ty - f.y, d = Math.sqrt(dx * dx + dy * dy) || 1;
          var wander = Math.sin(t * 2.7 + f.ph) * .9 + Math.sin(t * 5.1 + f.ph * 2) * .35;
          var ux = dx / d, uy = dy / d, c = Math.cos(wander), s = Math.sin(wander);
          var speed = 115 * (d < 90 ? .35 + d / 140 : 1);
          var wx = (ux * c - uy * s) * speed, wy = (ux * s + uy * c) * speed + Math.sin(t * 9 + f.ph) * 22;   // bobbing flight
          f.vx += (wx - f.vx) * Math.min(1, dt * 2.4); f.vy += (wy - f.vy) * Math.min(1, dt * 2.4);
          f.x += f.vx * dt; f.y += f.vy * dt;
          var want = Math.atan2(f.vy, f.vx) * 57.3 + 90, diff = ((want - f.head + 540) % 360) - 180;
          f.head += diff * Math.min(1, dt * 5);
          // brushing past: the wings' air bends the flowers it passes
          f.brush -= dt;
          if (f.brush <= 0) { f.brush = .22; gust(f.x, f.y, 1.1, 110, f.vx >= 0 ? 1 : -1); }
          if (d < 14 && f.target) {
            f.mode = 'rest'; f.t = 1.4 + Math.random() * 2.2; f.fan = .3; f.el.classList.add('is-rest');
            kick(f.target, f.vx >= 0 ? 1 : -1, 4.2);                                   // the landing push
            gust(f.x, f.y, 1.6, 150, f.vx >= 0 ? 1 : -1);
            var now = performance.now();
            if (coverOn && now - lastRustle > 4500) { lastRustle = now; kit.sfx('rustle', .1); }
          } else if (d < 14) pickTarget(f);
        }
        f.el.style.transform = 'translate3d(' + f.x.toFixed(1) + 'px,' + f.y.toFixed(1) + 'px,0) rotate(' + f.head.toFixed(1) + 'deg) scale(' + f.depth + ')';
      });
    };

    var t0 = 0, last = 0, acc = 0;
    var frame = function (now) {
      if (!running) return;
      requestAnimationFrame(frame);
      if (document.hidden) { last = now; return; }
      var dt = Math.min(.05, (now - last) / 1000), t = (now - t0) / 1000;
      last = now;
      // flowers move slowly: ~30 updates a second is plenty and halves the work; butterflies keep every frame
      acc += dt;
      if (acc >= 1 / 32) {
        var step = acc; acc = 0;
        var breeze = .65 + .35 * Math.sin(t * .23) + .15 * Math.sin(t * .61);
        for (var i = 0; i < pieces.length; i++) {
          var p = pieces[i];
          p.v += (-13 * p.a - 2.4 * p.v) * step;
          p.a += p.v * step;
          if (p.a > 7) p.a = 7; else if (p.a < -7) p.a = -7;
          var ang = (Math.sin(t * p.sp * 1.1 + p.ph) * .6 + Math.sin(t * p.sp * .47 + p.ph * 1.7) * .4) * p.amp * breeze + p.a;
          if (Math.abs(ang - p.shown) < .004) continue;                      // nothing you could see changed
          p.shown = ang;
          p.el.style.transform = 'rotate(' + ang.toFixed(3) + 'deg) skewX(' + (ang * .45).toFixed(3) + 'deg)';
        }
      }
      stepFlies(dt, t);
    };

    var startedOnce = false;
    var start = function () {
      if (startedOnce) return;
      startedOnce = true;
      var go = function () {
        wrap.classList.add('is-in');
        if (reduce) return;                       // reduced motion: the still picture only
        build();
        makeFlies();
        flies.forEach(function (f, i) { setTimeout(function () { pickTarget(f); }, 700 + i * 800); });
        running = true; t0 = last = performance.now();
        requestAnimationFrame(frame);
        var rt = 0;
        addEventListener('resize', function () { clearTimeout(rt); rt = setTimeout(build, 200); });
      };
      if (img.complete && img.naturalWidth) go();
      else {
        img.addEventListener('load', go, { once: true });
        img.addEventListener('error', function () { wrap.classList.add('is-in'); }, { once: true });
      }
    };

    return {
      start: start, gust: gust, gustAll: gustAll, scatter: scatter,
      zoom: function (s, instant) {
        if (instant) { stage.style.transition = 'none'; stage.style.setProperty('--zs', s); void stage.offsetWidth; stage.style.transition = ''; }
        else stage.style.setProperty('--zs', s);
      },
      leaveCover: function () { coverOn = false; },
      // 1 = light blooms out of the arch, 0 = it fades away, -1 = cleared
      bloom: function (on) { wrap.classList.toggle('is-bloom', on === 1); wrap.classList.toggle('is-bloom-out', on === 0); }
    };
  })();

  /* ───────────── THE COVER FILM: intro once, then a seamless loop until «open» ─────────────
     Intro = bg-p09 0–16 s. Loop = 10–16 s, built to start and end on the 15 s frame: [15→16 s dissolving into 10→11 s]
     + [11→15 s], so the jump back from 16 s to 10 s is a soft 1 s dissolve, never a cut. Hand-over: at intro 15 s the
     loop starts in step with it (its first second IS 15→16 s) and the intro fades off over that second. The cover words
     come in 6 s after page load (COVER_DELAY, the cover section below); a tap during the intro skips straight to the
     loop and shows them. Never stuck: no autoplay (iOS Low Power Mode), an error, or nothing playing
     after 4.5 s → the film fades away and the still garden (with its swaying flowers) is the cover instead. While the
     film plays the garden sleeps; it starts on «open» (or on a failure), ready for the page. */
  var film = (function () {
    var el = $('eu-film'), intro = $('eu-film-intro'), loop = $('eu-film-loop');
    var api = { active: false, skip: function () {}, leave: function () {} };
    var drop = function (v) { if (!v) return; try { v.pause(); v.removeAttribute('src'); v.load(); } catch (e) {} };
    if (!el || !loop) { garden.start(); return api; }
    if (reduce) { el.classList.add('is-failed'); garden.start(); setTimeout(function () { el.remove(); }, 700); return api; }

    var k = matchMedia('(min-aspect-ratio: 1/1)').matches ? 'wide' : 'tall';
    var prep = function (v, src) { v.muted = true; v.defaultMuted = true; v.playsInline = true; v.src = src; };
    var failed = false, looping = false;
    api.active = true;

    var fail = function () {
      if (failed || !api.active) return;
      failed = true; api.active = false;
      el.classList.add('is-failed');
      garden.start();
      setTimeout(function () { drop(intro); drop(loop); el.remove(); }, 700);
    };
    var HANDOVER = 1;                          // seconds: the loop takes over 1 s before the intro ends
    var toLoop = function (at) {
      if (looping || failed) return;
      looping = true;
      if (at > 0) { try { loop.currentTime = at; } catch (e) {} }   // keep the loop in step with the intro
      var shown = false;
      var showLoop = function () {
        if (shown) return;
        shown = true;
        el.classList.add('is-looping');          // the intro fades off over 1 s (CSS) while both play the same frames
        if (intro) setTimeout(function () { drop(intro); }, 1200);
      };
      loop.addEventListener('playing', showLoop, { once: true });
      var p = loop.play();
      if (p && p.catch) p.catch(fail);
      var wd = setTimeout(function () { if (!shown) fail(); }, 4500);
      loop.addEventListener('playing', function () { clearTimeout(wd); }, { once: true });
    };

    prep(loop, el.getAttribute('data-loop-' + k));
    loop.addEventListener('error', fail);

    if (intro) {
      intro.poster = el.getAttribute('data-poster-' + k);
      prep(intro, el.getAttribute('data-intro-' + k));
      var bar = $('eu-intro-bar'), started = false;
      var wd = setTimeout(function () { if (!started) fail(); }, 4500);
      intro.addEventListener('playing', function () { started = true; clearTimeout(wd); });
      intro.addEventListener('timeupdate', function () {
        var d = intro.duration || 16, t = intro.currentTime;
        if (bar) bar.style.transform = 'scaleX(' + Math.min(1, t / d).toFixed(3) + ')';
        if (t >= d - HANDOVER) toLoop(Math.min(HANDOVER - .05, t - (d - HANDOVER)));
      });
      intro.addEventListener('ended', function () { toLoop(0); });
      intro.addEventListener('error', fail);
      var p = intro.play();
      if (p && p.catch) p.catch(fail);
      api.skip = function () { toLoop(0); };
    } else {
      loop.poster = el.getAttribute('data-poster-' + k);
      toLoop();
    }

    // back from another tab / app: carry on looping
    document.addEventListener('visibilitychange', function () {
      if (!document.hidden && api.active && looping && loop.paused) { var p = loop.play(); if (p && p.catch) p.catch(function () {}); }
    });

    // «open»: the film moves into the arch and fades into the light
    api.leave = function () {
      api.active = false;
      el.classList.add('is-leaving');
      setTimeout(function () { drop(intro); drop(loop); el.remove(); }, 2600);
    };
    return api;
  })();

  // on the page: a quick scroll is a breeze through the garden
  if (!reduce) {
    var windT = 0;
    kit.onScroll(function (s) {
      var now = performance.now();
      if (Math.abs(s.velocity) < 14 || now - windT < 350) return;
      windT = now;
      garden.gustAll(Math.min(3, Math.abs(s.velocity) * .07), s.velocity > 0 ? 1 : -1);
    });
  }

  var shown = false, revealing = false;
  var show = function () { if (!shown) { shown = true; root.classList.add('is-open'); } };
  var reveal = function () { if (!revealing) { revealing = true; kit.reveal('.ik-r', onReveal); } };
  var start = function () { show(); reveal(); };

  if (!cover) { garden.start(); garden.leaveCover(); start(); }
  if (cover) {

  /* ───────────── COVER ───────────── */
  kit.lock(true);

  // everything on the cover (headline, the frame with the couple, names, date, guest, «open») appears together 6 s
  // after the invitation opens — counted from page load, so it is the same whether the intro played, was skipped or
  // fell back to the still garden. Until then .eu-intro-on holds the words; the frame waits for .is-shown.
  // A tap on the cover shows them at once; reduced motion shows them straight away.
  var COVER_DELAY = 6000;
  var oval = $('eu-oval');
  var revealCover = function () {
    if (cover.classList.contains('is-opening')) return;
    root.classList.remove('eu-intro-on');
    if (!oval || oval.classList.contains('is-shown')) return;
    oval.classList.add('is-shown');
    if (reduce) return;
    later(function () {
      var c = center(oval);
      kit.burst(c.x, c.y, { n: 16, chars: ['✦', '✧', '•'], colors: ['#ffffff', '#ebdcd0', '#cec0a6'], spread: 140 });
      kit.sfx('chime', .22);                     // only heard once the guest has tapped (the kit waits for a gesture)
    }, 1200);
  };
  setTimeout(revealCover, reduce ? 0 : Math.max(0, COVER_DELAY - performance.now()));

  // a tap is a gust of wind from the finger
  cover.addEventListener('click', function (e) {
    if (e.target.closest('button, a') || cover.classList.contains('is-opening')) return;
    if (root.classList.contains('eu-intro-on')) { film.skip(); revealCover(); return; }   // a tap: straight to the loop + the words
    kit.sfx('rustle', .22);
    garden.gust(e.clientX, e.clientY, 6, 300);
    kit.burst(e.clientX, e.clientY, { n: 7, chars: ['❀', '✿', '•'], colors: ['#f4b9cc', '#cdb8f2', '#b9d3f0', '#fff'], spread: 60 });
  });

  var openBtn = $('eu-open');
  openBtn.addEventListener('click', function () {
    if (cover.classList.contains('is-opening')) return;
    openBtn.disabled = true;
    kit.startSong();
    kit.sfx('reveal', .4);

    if (reduce) {
      start();
      cover.classList.add('is-gone');
      kit.lock(false);
      garden.leaveCover();
      setTimeout(function () { cover.remove(); }, 900);
      return;
    }

    cover.classList.add('is-opening');
    var text = $('eu-cover-text'), plaque = $('eu-plaque');
    if (text.animate) {
      text.animate([{ opacity: 1, transform: 'translateX(-50%)', filter: 'blur(0)' }, { opacity: 0, transform: 'translateX(-50%) translateY(-50px) scale(1.05)', filter: 'blur(8px)' }],
        { duration: 850, easing: 'cubic-bezier(.5,0,.75,0)', fill: 'forwards' });
      plaque.animate([{ opacity: 1, transform: 'translateX(-50%)' }, { opacity: 0, transform: 'translateX(-50%) translateY(40px) scale(.92)' }],
        { duration: 650, easing: 'ease-in', fill: 'forwards' });
    } else {
      text.style.opacity = 0; plaque.style.opacity = 0;
    }

    var withFilm = film.active;
    garden.start();                              // the page's garden wakes up now (no-op when it already runs)

    // a gust from below bends every flower; the butterflies scatter; petals lift
    later(function () {
      kit.sfx('whoosh', .4); kit.sfx('rustle', .3);
      garden.gustAll(5.5, 1);
      garden.gust(innerWidth / 2, innerHeight, 5, 500);
      garden.scatter();
      kit.burst(innerWidth / 2, innerHeight * .55, { n: 22, chars: ['❀', '✿', '♥'], colors: ['#f4b9cc', '#cdb8f2', '#b9d3f0', '#fbe5b3'], spread: 180 });
    }, 250);

    // walk into the arch under a bloom of light (the film, when it plays, moves in and melts into that light)
    later(function () {
      if (withFilm) film.leave(); else garden.zoom(1.6);
      garden.bloom(1);
      kit.sfx('chime', .3);
    }, withFilm ? 650 : 900);

    // in the light: the page takes the cover's place, the garden steps back, the light fades
    later(function () {
      show();
      cover.classList.add('is-gone');
      garden.leaveCover();
      kit.settle(function () {
        garden.zoom(1, true);
        garden.bloom(0);
        kit.lock(false);
        reveal();
        later(function () {
          cover.remove();
          garden.bloom(-1);
          var names = $('eu-hero-names');
          if (names) { var c = center(names); kit.burst(c.x, c.y, { n: 16, colors: ['#e9c4bd', '#d8b878', '#cdb8f2'] }); kit.sfx('chime', .25); }
        }, 1300);
      });
    }, 2400);
  });
  }

  /* ───────────── TOP FRAME (scene 2): the wisteria over the top of the page ─────────────
     Same motion as the garden's flowers: each strand pivots at its top and leans a little (rotate + skew) on two
     unrelated sines + a damped spring that gusts kick. Wide strands overlap with soft sides over a still copy, so
     the flowers stay whole. A breeze crosses every few seconds; scrolling nudges them. */
  (function () {
    var box = $('eu-top');
    if (!box) return;
    var CALM = reduce ? .35 : 1;                  // reduced motion: only a slow, small sway (no gusts, no petals)
    var N = 9, W = 2.1 / N, pieces = [], running = false, t0 = 0, last = 0, acc = 0;
    var SOFT = 'linear-gradient(90deg,transparent 0,#000 26%,#000 74%,transparent 100%)';
    var HARD_L = 'linear-gradient(90deg,#000 0,#000 74%,transparent 100%)';   // hard left side, soft right
    var HARD_R = 'linear-gradient(90deg,transparent 0,#000 26%,#000 100%)';   // soft left side, hard right
    box.querySelectorAll('.eu-top-half').forEach(function (half) {
      var h = +half.getAttribute('data-half');
      for (var i = 0; i < N; i++) {
        var x0 = Math.max(0, (i + .5) / N - W / 2), x1 = Math.min(1, (i + .5) / N + W / 2), w = x1 - x0;
        var xs = (h + x0) / 2, wp = w / 2, el = document.createElement('i'), st = el.style;
        el.className = 'eu-top-s';
        st.left = (x0 * 100) + '%'; st.width = (w * 100) + '%';
        st.backgroundSize = (100 / wp) + '% 100%'; st.backgroundPosition = (xs / (1 - wp) * 100) + '% 0';
        // the outer side of the first / last strand of a half (screen edge, middle gap) has nothing to blend with
        var m = null;
        if (h === 0 && i === 0) m = HARD_L;
        else if (h === 0 && i === N - 1) m = HARD_R;
        else if (h === 1 && i === 0) m = HARD_L;
        else if (h === 1 && i === N - 1) m = HARD_R;
        m = m || SOFT;
        st.webkitMaskImage = m; st.maskImage = m;
        half.appendChild(el);
        pieces.push({ el: el, x: (h + (i + .5) / N) / 2, a: 0, v: 0, shown: 99, ph: Math.random() * 6.28, sp: 1 + Math.random() * 1.1, amp: 4.2 + Math.random() * 2.2, ph2: Math.random() * 6.28, dir: Math.random() < .5 ? 1 : -1 });
      }
    });
    box.classList.add('is-live');

    var wind = 0, windDir = 1;                                           // the current gust: it also carries the petals
    var gustAll = function (power, dir) {
      wind = Math.max(wind, power * .35); windDir = dir || 1;
      pieces.forEach(function (p) {
        var x = dir < 0 ? 1 - p.x : p.x;
        setTimeout(function () { p.v += (dir || 1) * power * (.7 + Math.random() * .6); }, (x * 700) | 0);
      });
    };
    var nextGust = 2.5;
    // loose wisteria petals: they come off the hanging bunches, flutter in the gusts and drift down
    var PETALS = ['#cdb8f2', '#b79ae6', '#e9c4e0', '#f4e6b4', '#d9c6f7'], petals = [], nextPetal = .8;
    var spawnPetal = function (burst) {
      var half = box.children[Math.random() < .5 ? 0 : 1], r = half.getBoundingClientRect();
      var pe = null;
      for (var k = 0; k < petals.length; k++) if (!petals[k].on) { pe = petals[k]; break; }
      if (!pe) { if (petals.length >= 26) return; var el = document.createElement('b'); el.className = 'eu-top-petal'; box.appendChild(el); petals.push(pe = { el: el }); }
      var sz = 7 + Math.random() * 7;
      pe.on = true; pe.age = 0; pe.life = 7 + Math.random() * 5; pe.ph = Math.random() * 6.28; pe.sw = .8 + Math.random() * 1.2;
      pe.x = r.left + r.width * (.1 + Math.random() * .85); pe.y = r.top + r.height * (.15 + Math.random() * .55);
      pe.vx = (Math.random() - .5) * 10 + (burst ? windDir * 60 : 0); pe.vy = 8 + Math.random() * 10;
      pe.rot = Math.random() * 360; pe.vr = (Math.random() - .5) * 140; pe.sz = sz;
      pe.el.style.width = sz + 'px'; pe.el.style.height = (sz * .78) + 'px'; pe.el.style.background = 'linear-gradient(135deg,#fff8 0,' + PETALS[(Math.random() * PETALS.length) | 0] + ' 70%)';
    };
    var stepPetals = function (dt, t) {
      for (var k = 0; k < petals.length; k++) {
        var pe = petals[k]; if (!pe.on) continue;
        pe.age += dt;
        pe.vx += (windDir * wind * 38 - pe.vx * .8) * dt + Math.sin(t * pe.sw + pe.ph) * 14 * dt;
        pe.vy += (14 - pe.vy * .6) * dt;
        pe.x += pe.vx * dt; pe.y += pe.vy * dt; pe.rot += pe.vr * dt;
        var o = Math.min(1, pe.age * 2, (pe.life - pe.age) / 1.5);
        if (pe.age > pe.life || pe.y > innerHeight + 20 || o <= 0) { pe.on = false; pe.el.style.opacity = 0; continue; }
        pe.el.style.opacity = (o * .9).toFixed(2);
        pe.el.style.transform = 'translate3d(' + pe.x.toFixed(1) + 'px,' + pe.y.toFixed(1) + 'px,0) rotate(' + pe.rot.toFixed(0) + 'deg) scaleX(' + (.55 + .45 * Math.abs(Math.cos(pe.age * 2.4 + pe.ph))).toFixed(2) + ')';
      }
    };
    var frame = function (now) {
      if (!running) return;
      requestAnimationFrame(frame);
      if (document.hidden) { last = now; return; }
      var dt = Math.min(.05, (now - last) / 1000), t = (now - t0) / 1000;
      last = now; acc += dt;
      wind *= Math.max(0, 1 - dt * .9);
      if (!reduce && t > nextPetal) { nextPetal = t + .6 + Math.random() * 1.4; spawnPetal(false); }
      if (!reduce && t > nextGust) { nextGust = t + 3.5 + Math.random() * 4; gustAll(3 + Math.random() * 2.5, Math.random() < .5 ? 1 : -1); }
      if (acc < 1 / 32) return;
      var step = acc; acc = 0;
      var breeze = .65 + .35 * Math.sin(t * .23) + .15 * Math.sin(t * .61);
      for (var i = 0; i < pieces.length; i++) {
        var p = pieces[i];
        p.v += (-13 * p.a - 2.4 * p.v) * step;
        p.a += p.v * step;
        if (p.a > 7) p.a = 7; else if (p.a < -7) p.a = -7;
        var ang = p.dir * (Math.sin(t * p.sp + p.ph) * .6 + Math.sin(t * p.sp * .43 + p.ph2) * .4) * p.amp * CALM * (.8 + .2 * breeze) + p.a;
        if (Math.abs(ang - p.shown) < .004) continue;
        p.shown = ang;
        p.el.style.transform = 'rotate(' + ang.toFixed(3) + 'deg) skewX(' + (ang * .9).toFixed(3) + 'deg)';
      }
    };
    var start = function () {
      if (running) return;
      running = true; t0 = last = performance.now();
    // the opening breeze: two big gusts across the wisteria and a few petals blown loose
    nextGust = 7;
    if (!reduce) setTimeout(function () { gustAll(8, 1); kit.sfx('rustle', .18); for (var q = 0; q < 7; q++) setTimeout(function () { spawnPetal(true); }, q * 160); }, 700);
      if (!reduce) setTimeout(function () { gustAll(6, -1); kit.sfx('rustle', .12); }, 2300);
      requestAnimationFrame(frame);
    };
    // scrolling pushes the flowers a little, the way the page moves through the air
    var lastY = scrollY, lastKick = 0;
    addEventListener('scroll', function () {
      var d = scrollY - lastY; lastY = scrollY;
      var now = performance.now();
      if (reduce || !running || now - lastKick < 120 || Math.abs(d) < 6) return;
      lastKick = now;
      var pw = Math.min(2.2, Math.abs(d) / 40);
      pieces.forEach(function (p) { p.v += (Math.random() < .5 ? 1 : -1) * pw * (.6 + Math.random() * .8); });
    }, { passive: true });
    if (root.classList.contains('is-open')) start();
    else new MutationObserver(function (m, ob) { if (root.classList.contains('is-open')) { ob.disconnect(); start(); } }).observe(root, { attributes: true, attributeFilter: ['class'] });
  })();

  /* ───────────── DRAGONFLIES (scene 2): a few small cute dragonflies fly over the whole screen ─────────────
     Built here (no markup): a fixed layer above the page, never blocks a tap. Each one steers toward a random spot,
     hovers a moment with a little jitter, then goes on; it turns to face where it flies and its four wings buzz.
     They come in from the screen edges once the invitation is open. Off with reduced motion. */
  (function () {
    if (reduce) return;
    var COLORS = [['#46c6c0', '#1f8f9b'], ['#f08fb5', '#c2557f'], ['#9a86e8', '#6a54c4'], ['#f2c14e', '#c68a1a']];
    var layer = document.createElement('div');
    layer.className = 'eu-dragons'; layer.setAttribute('aria-hidden', 'true');
    root.appendChild(layer);
    var wing = function (x, y, rot, rx, ry, side, phase, tint) {
      return '<g class="dw ' + side + ' ' + phase + '" style="transform-origin:20px ' + y + 'px"><ellipse cx="' + x + '" cy="' + y + '" rx="' + rx + '" ry="' + ry + '" transform="rotate(' + rot + ' 20 ' + y + ')" fill="url(#g)" stroke="' + tint + '" stroke-width=".5"/></g>';
    };
    var make = function (c, i) {
      var el = document.createElement('div'); el.className = 'eu-dragon';
      var uid = 'dg' + i;
      el.innerHTML = '<svg viewBox="0 0 40 40" width="100%" height="100%" overflow="visible"><defs><linearGradient id="' + uid + '" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#fff" stop-opacity=".92"/><stop offset="1" stop-color="' + c[0] + '" stop-opacity=".38"/></linearGradient></defs>'
        + wing(9, 13, -8, 11, 3.2, 'l', 'a', c[1]).replace('url(#g)', 'url(#' + uid + ')') + wing(31, 13, 8, 11, 3.2, 'r', 'a', c[1]).replace('url(#g)', 'url(#' + uid + ')')
        + wing(11, 18.5, 10, 9.5, 3, 'l', 'b', c[1]).replace('url(#g)', 'url(#' + uid + ')') + wing(29, 18.5, -10, 9.5, 3, 'r', 'b', c[1]).replace('url(#g)', 'url(#' + uid + ')')
        + '<path d="M20 10 C21.8 14 21.2 24 20.6 33 L20 36 L19.4 33 C18.8 24 18.2 14 20 10Z" fill="' + c[1] + '"/>'
        + '<ellipse cx="20" cy="12.5" rx="2.5" ry="3.2" fill="' + c[0] + '"/>'
        + '<circle cx="20" cy="8" r="3" fill="' + c[0] + '"/><circle cx="18.6" cy="7.4" r="1.15" fill="#fff"/><circle cx="21.4" cy="7.4" r="1.15" fill="#fff"/><circle cx="18.7" cy="7.5" r=".55" fill="#2b2230"/><circle cx="21.5" cy="7.5" r=".55" fill="#2b2230"/>'
        + '<path d="M19.2 18 h1.6 M19.3 22 h1.4 M19.4 26 h1.2" stroke="#fff" stroke-opacity=".55" stroke-width=".6"/></svg>';
      layer.appendChild(el);
      return el;
    };
    var D = [], W = innerWidth, H = innerHeight;
    addEventListener('resize', function () { W = innerWidth; H = innerHeight; });
    var pick = function (d) {
      d.tx = W * (.08 + Math.random() * .84); d.ty = H * (.08 + Math.random() * .8);
      d.hover = 0;
    };
    var running = false, last = 0;
    var frame = function (now) {
      if (!running) return;
      requestAnimationFrame(frame);
      var dt = Math.min(.05, (now - last) / 1000); last = now;
      if (document.hidden) return;
      for (var i = 0; i < D.length; i++) {
        var d = D[i];
        if (now < d.start) continue;
        if (d.hold > 0) {                                   // hovering: a tiny jitter, wings keep buzzing
          d.hold -= dt; d.t += dt;
          d.x += Math.sin(d.t * 5 + i) * 6 * dt; d.y += Math.cos(d.t * 4.2 + i * 2) * 5 * dt;
          if (d.hold <= 0) pick(d);
        } else {
          var dx = d.tx - d.x, dy = d.ty - d.y, dist = Math.hypot(dx, dy) || 1;
          var want = Math.atan2(dy, dx) + Math.PI / 2;      // the picture faces up
          var turn = want - d.h; turn = Math.atan2(Math.sin(turn), Math.cos(turn));
          d.h += turn * Math.min(1, dt * 3.2);
          d.t += dt;
          var sp = d.sp * Math.min(1, dist / 90 + .25);
          d.x += Math.sin(d.h) * sp * dt + Math.sin(d.t * 2.3 + i) * 10 * dt;
          d.y += -Math.cos(d.h) * sp * dt + Math.cos(d.t * 1.9 + i) * 8 * dt;
          if (dist < 22) d.hold = Math.random() < .6 ? .6 + Math.random() * 1.6 : 0.01;
        }
        d.el.style.opacity = Math.min(1, (now - d.start) / 900);
        d.el.style.transform = 'translate3d(' + d.x.toFixed(1) + 'px,' + d.y.toFixed(1) + 'px,0) rotate(' + d.h.toFixed(3) + 'rad)';
      }
    };
    var start = function () {
      if (running) return;
      running = true;
      var t = performance.now();
      COLORS.forEach(function (c, i) {
        var left = i % 2 === 0, d = { el: make(c, i), t: Math.random() * 9, h: left ? Math.PI / 2 : -Math.PI / 2, sp: 70 + Math.random() * 50, hold: 0, start: t + 1800 + i * 1400 };
        d.x = left ? -40 : W + 40; d.y = H * (.2 + Math.random() * .5);
        d.el.style.setProperty('--sz', (30 + Math.random() * 10).toFixed(0) + 'px');
        pick(d); D.push(d);
      });
      last = t; requestAnimationFrame(frame);
    };
    if (root.classList.contains('is-open')) start();
    else new MutationObserver(function (m, ob) { if (root.classList.contains('is-open')) { ob.disconnect(); start(); } }).observe(root, { attributes: true, attributeFilter: ['class'] });
  })();
})();
