/* Paper Christmas — resources/views/invitations/templates/christmas/starlight.blade.php
   · everything with [data-swing] hangs from its top and swings like a pendulum: a soft breeze that never repeats, a push
     when tapped / hovered, when the page is scrolled and when the invitation opens. The JS writes --sw (degrees); the CSS
     adds the resting tilt. Only pieces on screen are moved; none with reduced motion.
   · the hero is the cover: «បើកលិខិតអញ្ជើញ» starts the music, sets everything swinging and shows the page.
   Built on window.InviteKit (public/js/invitations/shared/invite-kit.js). */
(function () {
  'use strict';
  var root = document.getElementById('sl');
  if (!root || !window.InviteKit) return;
  var $ = function (id) { return document.getElementById(id); };
  var data = {};
  try { data = JSON.parse(($('sl-data') || {}).textContent || '{}'); } catch (e) { data = {}; }
  var accent = data.accent || '#c9a35a';
  var openAtStart = root.classList.contains('is-open');
  var kit = window.InviteKit({ root: root, cover: !openAtStart });
  var stars = { chars: ['✦', '★', '❄'], colors: [accent, '#a3282b', '#2f5a3a'] };

  /* ───────── swinging paper ───────── */
  var swings = Array.prototype.map.call(root.querySelectorAll('[data-swing]'), function (el) {
    return { el: el, a: 0, v: 0, ph: Math.random() * 40, k: parseFloat(el.getAttribute('data-swing')) || 1, on: true, shown: 0 };
  });
  var push = function (s, amount) { s.v += amount / Math.sqrt(s.k); };
  var pushAll = function (amount) { swings.forEach(function (s, i) { push(s, (i % 2 ? -1 : 1) * amount * (.7 + Math.random() * .6)); }); };

  if (!kit.reduce && swings.length) {
    if ('IntersectionObserver' in window) {
      var io = new IntersectionObserver(function (entries) {
        entries.forEach(function (en) { var s = swings.find(function (x) { return x.el === en.target; }); if (s) s.on = en.isIntersecting; });
      }, { rootMargin: '80px' });
      swings.forEach(function (s) { io.observe(s.el); });
    }
    var last = performance.now(), t = 0;
    var tick = function (now) {
      requestAnimationFrame(tick);
      var dt = Math.min(.05, (now - last) / 1000); last = now; t += dt;
      for (var i = 0; i < swings.length; i++) {
        var s = swings[i];
        if (!s.on) continue;
        var stiff = 11 / s.k, damp = .55;
        var wind = (Math.sin(t * .9 + s.ph) * .55 + Math.sin(t * 1.73 + s.ph * 1.3) * .3 + Math.sin(t * .37 + s.ph * .7) * .5) * 60 / s.k;
        s.v += (-stiff * s.a - damp * s.v + wind) * dt;
        s.a += s.v * dt;
        if (s.a > 40) { s.a = 40; s.v *= -.5; } else if (s.a < -40) { s.a = -40; s.v *= -.5; }
        if (Math.abs(s.a - s.shown) > .02) { s.shown = s.a; s.el.style.setProperty('--sw', s.a.toFixed(2) + 'deg'); }
      }
    };
    requestAnimationFrame(tick);

    // scrolling gives the visible pieces a little wind
    kit.onScroll(function (o) {
      var f = Math.max(-20, Math.min(20, o.velocity)) * .55;
      if (Math.abs(f) > .5) swings.forEach(function (s) { if (s.on) push(s, f * (.6 + (s.ph % 1) * .8)); });
    });
    // a tap or a brush of the mouse pushes one piece
    swings.forEach(function (s) {
      s.el.addEventListener('pointerdown', function (e) {
        var r = s.el.getBoundingClientRect();
        push(s, (e.clientX < r.left + r.width / 2 ? 1 : -1) * 160);
      });
      s.el.addEventListener('pointerenter', function (e) {
        if (e.pointerType !== 'mouse') return;
        push(s, (e.movementX || (Math.random() - .5) * 10) * 4);
      });
    });
  }
  // hanging lamps + stars: a sound on tap (after the invitation is opened)
  root.querySelectorAll('.sl-hang').forEach(function (b) {
    b.addEventListener('click', function () {
      kit.sfx(b.getAttribute('data-sfx-swing') || 'pop', .3);
      var orn = b.querySelector('.orn');
      if (orn && b.classList.contains('sl-hang-ball')) { orn.classList.remove('spin'); void orn.getBoundingClientRect(); orn.classList.add('spin'); }
      var r = (orn || b).getBoundingClientRect();
      kit.burst(r.left + r.width / 2, r.top + r.height / 2, { n: 12, chars: ['✦', '★'], colors: [accent, '#ffffff', '#a3282b'] });
    });
  });

  // Santa's sleigh: every pass flies a new random curve (side, height, wobble, speed, size),
  // tilting with its heading and dropping gold sparkles. A tap rings the bells.
  var sky = $('sl-sky'), sleigh = $('sl-sleigh');
  if (sky && sleigh) {
    sleigh.addEventListener('click', function () {
      kit.sfx('jingle', .35);
      sleigh.classList.remove('is-ring'); void sleigh.offsetWidth; sleigh.classList.add('is-ring');
      var r = sleigh.getBoundingClientRect();
      kit.burst(r.left + r.width / 2, r.top + r.height / 2, { n: 14, chars: ['✦', '★'], colors: [accent, '#ffffff', '#a3282b'] });
    });
  }
  if (sky && sleigh && !kit.reduce) {
    var rnd = function (a, b) { return a + Math.random() * (b - a); };
    var fl = null, skyOn = true, lastSpk = 0, ang = 0;
    if ('IntersectionObserver' in window) new IntersectionObserver(function (e) { skyOn = e[0].isIntersecting; }).observe(sky);

    var newFlight = function (now) {
      // over the cover the sleigh stays behind the title; in the content it gets the whole screen
      var hero = $('sl-top');
      var inContent = root.classList.contains('is-open') && hero && hero.getBoundingClientRect().bottom < innerHeight * .5;
      sky.classList.toggle('in-content', !!inContent);
      var W = sky.clientWidth, H = sky.clientHeight, sc = inContent ? rnd(.6, .95) : rnd(.72, 1.12);
      var w = sleigh.offsetWidth * sc, h = sleigh.offsetHeight * sc, top = h / 2 + 4, bot = Math.max(top + 1, H - h / 2 - 4);
      var dir = Math.random() < .5 ? 1 : -1, x0 = -w / 2 - 30, x1 = W + w / 2 + 30;
      fl = {
        lo: top, hi: bot,
        t0: now, dur: (x1 - x0) / rnd(55, 95) * 1000, dir: dir, sc: sc, w: w, h: h,
        x0: dir > 0 ? x0 : x1, x1: dir > 0 ? x1 : x0,
        y: [rnd(top, bot), rnd(top, bot), rnd(top, bot), rnd(top, bot)],   // bezier heights
        wa: rnd(4, 16), wk: rnd(1.5, 3.5), wp: rnd(0, 6.28),                 // wobble
        loop: Math.random() < .3 ? rnd(.35, .65) : -1                          // sometimes a swoop
      };
      sleigh.classList.add('is-flying');
    };
    var at = function (f, t) {
      var u = 1 - t, y = f.y;
      var by = u * u * u * y[0] + 3 * u * u * t * y[1] + 3 * u * t * t * y[2] + t * t * t * y[3];
      var x = f.x0 + (f.x1 - f.x0) * t;
      by += Math.sin(t * Math.PI * 2 * f.wk + f.wp) * f.wa;
      if (f.loop > 0) by -= Math.exp(-Math.pow((t - f.loop) / .07, 2)) * f.h * .9;  // quick climb and drop
      return [x, Math.max(f.lo, Math.min(f.hi, by))];   // stay inside the band
    };
    var spark = function (x, y) {
      var i = document.createElement('i');
      var star = Math.random() < .3;
      i.className = 'sl-spk' + (star ? ' st' : '');
      if (star) i.textContent = '✦';
      i.style.cssText = 'left:' + x.toFixed(1) + 'px;top:' + y.toFixed(1) + 'px;--z:' + rnd(3, 6).toFixed(1) + 'px';
      i.addEventListener('animationend', function () { i.remove(); });
      sky.appendChild(i);
    };
    var gap = 0;
    var fly = function (now) {
      requestAnimationFrame(fly);
      if (!skyOn || document.hidden) { if (fl) fl.t0 += 16; return; }
      if (!fl) { if (now >= gap) newFlight(now); else return; }
      var t = (now - fl.t0) / fl.dur;
      if (t >= 1) { fl = null; sleigh.classList.remove('is-flying'); gap = now + rnd(1200, 3800); return; }
      var p = at(fl, t), q = at(fl, Math.min(1, t + .004));
      var dx = (q[0] - p[0]) * fl.dir, dy = q[1] - p[1];
      var target = Math.max(-28, Math.min(28, Math.atan2(dy, Math.abs(dx) || .001) * 57.3));
      ang += (target - ang) * .12;
      sleigh.style.transform = 'translate(' + (p[0] - sleigh.offsetWidth / 2).toFixed(1) + 'px,' + (p[1] - sleigh.offsetHeight / 2).toFixed(1) + 'px) scale(' + (fl.dir * fl.sc).toFixed(3) + ',' + fl.sc.toFixed(3) + ') rotate(' + ang.toFixed(2) + 'deg)';
      if (now - lastSpk > 70) {
        lastSpk = now;
        var len = Math.hypot(q[0] - p[0], dy) || 1;
        spark(p[0] - (q[0] - p[0]) / len * fl.w * .5 + rnd(-4, 4), p[1] - dy / len * fl.w * .5 + fl.h * .25 + rnd(-4, 4));
      }
    };
    gap = performance.now() + 1200;
    requestAnimationFrame(fly);
  }

  // the nativity: a tap rings a chime and the star of Bethlehem sparkles
  var nat = $('sl-nat');
  if (nat) nat.addEventListener('click', function () {
    kit.sfx('chime', .3);
    nat.classList.remove('is-ring'); void nat.offsetWidth; nat.classList.add('is-ring');
    var st = nat.querySelector('.sl-nat-star').getBoundingClientRect();
    kit.burst(st.left + st.width / 2, st.top + st.height / 2, { n: 18, chars: ['✦', '★'], colors: [accent, '#f3d58a', '#ffffff'] });
  });

  // the presents on the snow hop when tapped
  document.querySelectorAll('[data-gift]').forEach(function (g) {
    g.addEventListener('click', function () {
      kit.sfx('pop', .3);
      g.classList.remove('hop'); void g.offsetWidth; g.classList.add('hop');
      var r = g.getBoundingClientRect();
      kit.burst(r.left + r.width / 2, r.top + r.height / 3, { n: 8, chars: ['✦', '★'], colors: [accent, '#a3282b', '#ffffff'] });
    });
  });

  // paper snow over the whole page, falling forever: far flakes small, faint and slow; near flakes big, soft and quicker
  var snow = $('sl-snow');
  if (snow && !kit.reduce) {
    var html = '';
    var count = innerWidth > 860 ? 60 : 42;
    for (var n = 0; n < count; n++) {
      var z = Math.random();                                   // 0 = far, 1 = near
      var size = z > .9 ? 7 + Math.random() * 4 : 2.5 + z * 5;
      var t = z > .9 ? 7 + Math.random() * 3 : 16 - z * 7 + Math.random() * 4;
      html += '<i style="--l:' + (Math.random() * 100).toFixed(1) + '%;--s:' + size.toFixed(1) + 'px;--t:' + t.toFixed(1) + 's;--d:-' + (Math.random() * t).toFixed(1)
        + 's;--o:' + (.45 + z * .5).toFixed(2) + (z > .9 ? ';--b:1px' : '') + '"></i>';
    }
    snow.innerHTML = html;
  }

  /* ───────── page behaviour ───────── */
  kit.lightbox();
  if ($('sl-count')) kit.countdown($('sl-count'));
  root.querySelectorAll('[data-copy]').forEach(function (b) {
    b.addEventListener('click', function () { kit.copy(b.getAttribute('data-copy'), 'បានចម្លងលេខគណនី ✓'); });
  });
  root.querySelectorAll('[data-swatch]').forEach(function (b) { b.addEventListener('click', function () { kit.sfx('pop', .3); }); });
  var mapBox = $('sl-map');
  if (mapBox) mapBox.querySelector('[data-map]').addEventListener('click', function () {
    kit.sfx('paper', .3);
    mapBox.innerHTML = '<iframe src="' + mapBox.getAttribute('data-src') + '" loading="lazy" title="ផែនទី"></iframe>';
  });
  root.querySelectorAll('[data-door]').forEach(function (b) {
    b.addEventListener('click', function () {
      var open = b.getAttribute('aria-expanded') !== 'true';
      b.setAttribute('aria-expanded', open ? 'true' : 'false');
      kit.sfx(open ? 'card' : 'tap', .35);
      if (open) { var r = b.getBoundingClientRect(); kit.burst(r.left + r.width / 2, r.top + r.height / 2, { n: 10, chars: stars.chars, colors: stars.colors }); }
    });
  });
  var thanks = $('sl-rsvp-thanks');
  if ($('sl-rsvp-opts')) kit.rsvp({
    opts: $('sl-rsvp-opts'), form: $('sl-rsvp-form'), note: $('sl-rsvp-note'), url: data.rsvpUrl || null,
    onDone: function (status, ok) {
      thanks.textContent = !ok ? 'មានបញ្ហាបន្តិច សូមព្យាយាមម្ដងទៀត' : (status === 'yes' ? 'អរគុណ! ជួបគ្នានៅរាត្រីណូអែល 🎄' : 'សូមអរគុណដែលបានជូនដំណឹង។ រីករាយបុណ្យណូអែល!');
      if (ok) { var r = thanks.getBoundingClientRect(); kit.burst(r.left + r.width / 2, r.top, { n: 16, chars: stars.chars, colors: stars.colors }); }
    },
  });
  var wish = $('sl-wish');
  if (wish) wish.addEventListener('click', function () {
    kit.sfx('jingle', .3);
    setTimeout(function () { kit.sfx('chime', .25); }, 200);
    var r = wish.getBoundingClientRect();
    kit.burst(r.left + r.width / 2, r.top, { n: 24, chars: stars.chars, colors: stars.colors });
    pushAll(60);
  });

  /* ───────── cover → open ───────── */
  // the cover bar is fixed while closed: keep its height free at the bottom of the hero
  var bar = document.querySelector('.sl-cover-bar');
  var fitBar = function () { if (bar && !root.classList.contains('is-open')) root.style.setProperty('--bar', bar.offsetHeight + 'px'); };
  fitBar();
  window.addEventListener('resize', fitBar);
  if (document.fonts && document.fonts.ready) document.fonts.ready.then(fitBar);
  var start = function () { kit.settle(function () { kit.reveal('.ik-r'); }); };
  var openBtn = $('sl-open');
  if (!openAtStart && openBtn) {
    kit.lock(true);
    // wrap the screen like a present, open the page behind the paper, then unwrap it
    var unwrap = function (openPage) {
      if (kit.reduce) { openPage(); return; }
      var ov = document.createElement('div');
      ov.className = 'sl-wrap';
      ov.setAttribute('aria-hidden', 'true');
      ov.innerHTML = '<div class="wl"></div><div class="wr"></div>'
        + '<svg class="bow" viewBox="0 0 170 124"><path d="M85 58Q38 2 16 26T85 58Q132 2 154 26T85 58z" fill="#f3d58a"/>'
        + '<path d="M85 58Q50 22 30 32M85 58Q120 22 140 32" fill="none" stroke="#b8913f" stroke-width="3" stroke-linecap="round"/>'
        + '<path d="M85 58L56 118l14-6 6 12zM85 58l29 60-14-6-6 12z" fill="#e2bd66"/><circle cx="85" cy="58" r="13" fill="#c9a35a"/><circle cx="81" cy="54" r="4" fill="#f8e4ad"/></svg>';
      root.appendChild(ov);
      void ov.offsetWidth;
      ov.classList.add('is-in');
      kit.sfx('whoosh', .3);
      setTimeout(function () { kit.sfx('paper', .3); }, 420);
      setTimeout(function () {                     // fully wrapped: swap the page underneath
        openPage();
        ov.classList.add('is-tied');
        kit.sfx('pop', .3);
      }, 680);
      setTimeout(function () {                     // unwrap
        ov.classList.add('is-out');
        kit.sfx('reveal', .28);
        kit.burst(innerWidth / 2, innerHeight / 2, { n: 30, chars: stars.chars, colors: stars.colors });
        pushAll(95);
        start();
      }, 1350);
      setTimeout(function () { ov.remove(); }, 2300);
    };

    openBtn.addEventListener('click', function () {
      if (root.classList.contains('is-open') || openBtn.disabled) return;
      openBtn.disabled = true;
      openBtn.classList.add('is-press');
      kit.startSong();
      kit.sfx('jingle', .3);
      var r = openBtn.getBoundingClientRect();
      kit.burst(r.left + r.width / 2, r.top, { n: 16, chars: stars.chars, colors: stars.colors });
      setTimeout(function () {
        unwrap(function () {
          root.classList.add('is-open');
          kit.lock(false);
          var page = $('sl-page');
          if (page && !kit.reduce) window.scrollTo({ top: page.getBoundingClientRect().top + window.scrollY - 8, behavior: 'instant' });
          if (kit.reduce) start();
        });
      }, 180);
    });
  } else {
    root.classList.add('is-open');
    start();
  }
})();
