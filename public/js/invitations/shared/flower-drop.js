/* Falling flowers — resources/views/components/flower-drop.blade.php (taken from River Love's petal fall).
   Each petal/leaf is a flat shape spinning on all three axes. Its rotation matrix maps straight onto a 2D
   canvas transform (a flat shape seen in 3D = an affine transform), and the same matrix's normal lights it:
   the side facing the light glows, the back is darker, edge-on it almost disappears. Depth (z) sets size,
   speed, fade and focus blur; scrolling and touch push the near ones more.
   window.InvFlowers: drop(x, y, scale), pause(), resume(). */
(function () {
  'use strict';

  var reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
  var api = { drop: function () {}, pause: function () {}, resume: function () {} };
  window.InvFlowers = api;

  var init = function () {
    var canvas = document.querySelector('[data-inv-flowers]');
    if (!canvas || !canvas.getContext || reduce || canvas.getAttribute('data-ready')) return;
    canvas.setAttribute('data-ready', '1');

    var ctx = canvas.getContext('2d');
    var dpr = Math.min(window.devicePixelRatio || 1, 2);
    var W = 0, H = 0, items = [], drops = [];
    var rand = function (a, b) { return a + Math.random() * (b - a); };
    var toRgb = function (hex, d) {
      return /^#([0-9a-f]{6})$/i.test(hex || '')
        ? [parseInt(hex.slice(1, 3), 16), parseInt(hex.slice(3, 5), 16), parseInt(hex.slice(5, 7), 16)] : d;
    };
    var rgb = toRgb(canvas.getAttribute('data-color'), [232, 120, 154]);
    var leafHex = canvas.getAttribute('data-leaves') || '';
    var rose = canvas.getAttribute('data-shape') === 'rose';
    var orchid = canvas.getAttribute('data-shape') === 'orchid';
    var density = parseFloat(canvas.getAttribute('data-density')) || 1;
    var sizeK = parseFloat(canvas.getAttribute('data-size')) || 1;
    var deep = rgb.map(function (v) { return Math.round(v * .28); }); // the petal colour in deep shadow
    var tint = function (c, t) { // t > 0 → towards white, t < 0 → towards the deep shade
      return 'rgb(' + c.map(function (v, i) {
        return Math.round(t >= 0 ? v + (255 - v) * t : v + (deep[i] - v) * -t);
      }).join(',') + ')';
    };

    /* ---- sprites, drawn once: [front, back, light, shadow] for each kind ---- */
    var SP = 96; // sprite size (px); shapes are drawn in a -1..1 box scaled to it
    var sprite = function (draw, blur) {
      var c = document.createElement('canvas');
      c.width = c.height = SP;
      var g = c.getContext('2d');
      if (blur && 'filter' in g) g.filter = 'blur(' + blur + 'px)';
      g.translate(SP / 2, SP / 2);
      g.scale(SP * .38, SP * .38);
      draw(g);
      return c;
    };
    var blossomPath = function (g) { // cherry-blossom petal, notch at the tip
      g.beginPath();
      g.moveTo(0, 1);
      g.bezierCurveTo(-.95, .5, -.9, -.62, -.24, -1);
      g.quadraticCurveTo(-.08, -.86, 0, -.7);
      g.quadraticCurveTo(.08, -.86, .24, -1);
      g.bezierCurveTo(.9, -.62, .95, .5, 0, 1);
      g.closePath();
    };
    var rosePath = function (g) { // round rose petal: narrow at the base, wide soft top with a tiny dip
      g.beginPath();
      g.moveTo(0, 1);
      g.bezierCurveTo(-.7, .82, -1.02, .05, -.8, -.55);
      g.bezierCurveTo(-.62, -1.02, -.15, -1.05, 0, -.9);
      g.bezierCurveTo(.15, -1.05, .62, -1.02, .8, -.55);
      g.bezierCurveTo(1.02, .05, .7, .82, 0, 1);
      g.closePath();
    };
    var leafPath = function (g) {
      g.beginPath();
      g.moveTo(0, -1.05);
      g.bezierCurveTo(.62, -.6, .6, .5, 0, 1);
      g.bezierCurveTo(-.6, .5, -.62, -.6, 0, -1.05);
      g.closePath();
    };
    var petalPath = rose ? rosePath : blossomPath;
    var petalArt = function (base, back) {
      return function (g) {
        petalPath(g);
        var gr = g.createRadialGradient(0, .95, .05, 0, .1, 1.25); // deeper colour at the base, pale at the rim
        gr.addColorStop(0, tint(base, back ? -.25 : -.05));
        gr.addColorStop(.45, tint(base, back ? .15 : .35));
        gr.addColorStop(1, tint(base, back ? .45 : .82));
        g.fillStyle = gr; g.fill();
        g.save(); g.clip();
        g.strokeStyle = tint(base, back ? -.15 : .05); g.globalAlpha = .22; g.lineWidth = .025;
        if (rose) { // a soft crease down the middle and a light cupped rim
          g.beginPath(); g.moveTo(0, .95); g.quadraticCurveTo(.06, .1, 0, -.75); g.stroke();
          g.globalAlpha = .18; g.strokeStyle = '#fff'; g.lineWidth = .09;
          g.beginPath(); g.moveTo(-.75, -.5); g.bezierCurveTo(-.55, -.95, .55, -.95, .75, -.5); g.stroke();
        } else { // fine veins
          for (var k = -2; k <= 2; k++) { g.beginPath(); g.moveTo(0, .95); g.quadraticCurveTo(k * .22, .1, k * .3, -.8); g.stroke(); }
        }
        g.restore();
      };
    };
    var leafArt = function (base, back) {
      return function (g) {
        leafPath(g);
        var gr = g.createLinearGradient(-.6, -1, .6, 1);
        gr.addColorStop(0, back ? '#9fbf86' : '#bfe39a');
        gr.addColorStop(.55, base);
        gr.addColorStop(1, back ? '#4f7a3c' : '#5f9444');
        g.fillStyle = gr; g.fill();
        g.strokeStyle = back ? 'rgba(230,245,210,.35)' : 'rgba(255,255,240,.6)'; g.lineWidth = .045;
        g.beginPath(); g.moveTo(0, -.95); g.quadraticCurveTo(.05, 0, 0, 1.1); g.stroke(); // midrib + stem
        g.lineWidth = .025;
        for (var k = 0; k < 4; k++) {
          var y = -.6 + k * .38;
          g.beginPath(); g.moveTo(0, y + .15); g.quadraticCurveTo(.2, y, .4, y - .12); g.stroke();
          g.beginPath(); g.moveTo(0, y + .15); g.quadraticCurveTo(-.2, y, -.4, y - .12); g.stroke();
        }
      };
    };
    var solid = function (path, color) { return function (g) { path(g); g.fillStyle = color; g.fill(); }; };

    /* ---- 3D moth orchid: a real mesh (curved, cupped petals), turned by the same rotation matrix, projected with
       perspective and lit per face (soft wrap light + a little sheen), painted back to front. ---- */
    var smooth = function (a, b, x) { x = Math.max(0, Math.min(1, (x - a) / (b - a))); return x * x * (3 - 2 * x); };
    var mix = function (c1, c2, t) { return [c1[0] + (c2[0] - c1[0]) * t, c1[1] + (c2[1] - c1[1]) * t, c1[2] + (c2[2] - c1[2]) * t]; };
    var UR = [0, .42, .78, .96], NV = 4;
    var buildMesh = function (shift) {
      var pearl = mix(rgb, [255, 255, 255], .72 + shift * .25), blush = [244, 206, 221], gold = [236, 226, 150];
      var blushK = .2 - shift * .4;
      var petalCol = function (u, v) {
        var c = mix(gold, pearl, smooth(.02, .3, u));
        if (blushK > 0) c = mix(c, blush, blushK * smooth(.15, .5, u) * (1 - smooth(.55, 1, u)) * (1 - Math.abs(v) * .6));
        c = mix(c, [255, 255, 255], smooth(.6, 1, u) * .6);
        return mix(c, [250, 247, 252], Math.abs(v) * .22); // paler, thinner rim
      };
      var lipCol = function (u) { return u < .4 ? mix([243, 201, 76], [221, 140, 178], smooth(0, .4, u)) : mix([221, 140, 178], [166, 62, 126], smooth(.4, 1, u)); };
      //        angle  length width rise  cup  curl colour
      var parts = [
        [0, .9, .3, .26, .16, .25, petalCol], [2.28, .84, .27, .26, .16, .25, petalCol], [-2.28, .84, .27, .26, .16, .25, petalCol], // sepals
        [1.5, .93, .52, .46, .3, .2, petalCol], [-1.5, .93, .52, .46, .3, .2, petalCol], // broad petals, in front
        [Math.PI, .5, .22, .2, .12, .3, lipCol] // lip
      ];
      var verts = [], quads = [], row = NV + 1;
      parts.forEach(function (p) {
        var base = verts.length / 3, sa = Math.sin(p[0]), ca = Math.cos(p[0]);
        UR.forEach(function (u) {
          var w = p[2] * 1.82 * Math.pow(u, .55) * Math.pow(1 - u, .35);
          for (var j = 0; j <= NV; j++) {
            var v = -1 + 2 * j / NV, X = v * w, Y = u * p[1];
            var Z = p[3] * u * p[1] + p[4] * w * v * v - p[5] * u * u * u * p[1] * .35;
            verts.push(Y * sa + X * ca, -Y * ca + X * sa, Z);
          }
        });
        for (var i = 0; i < UR.length - 1; i++) for (var j = 0; j < NV; j++) {
          var i0 = base + i * row + j, i1 = i0 + 1, i2 = i0 + row + 1, i3 = i0 + row;
          var P = function (k) { return [verts[k * 3], verts[k * 3 + 1], verts[k * 3 + 2]]; };
          var p0 = P(i0), p1 = P(i1), p2 = P(i2), p3 = P(i3);
          var e1 = [p2[0] - p0[0], p2[1] - p0[1], p2[2] - p0[2]], e2 = [p3[0] - p1[0], p3[1] - p1[1], p3[2] - p1[2]];
          var n = [e1[1] * e2[2] - e1[2] * e2[1], e1[2] * e2[0] - e1[0] * e2[2], e1[0] * e2[1] - e1[1] * e2[0]];
          var nl = Math.hypot(n[0], n[1], n[2]) || 1; n = [n[0] / nl, n[1] / nl, n[2] / nl];
          if (n[2] < 0) n = [-n[0], -n[1], -n[2]]; // the face that looks at the viewer when the bloom is upright
          var um = (UR[i] + UR[i + 1]) / 2, vm = -1 + (2 * j + 1) / NV;
          quads.push({ a: i0, b: i1, c: i2, d: i3, n: n, m: [(p0[0] + p2[0]) / 2, (p0[1] + p2[1]) / 2, (p0[2] + p2[2]) / 2], col: p[6](um, vm) });
        }
      });
      return { v: new Float32Array(verts), q: quads };
    };
    var PX = new Float32Array(400), PY = new Float32Array(400);
    var HALF = (function () { var h = [LIGHT0()[0], LIGHT0()[1], LIGHT0()[2] + 1], n = Math.hypot(h[0], h[1], h[2]); return [h[0] / n, h[1] / n, h[2] / n]; })();
    function LIGHT0() { var l = [-.45, -.6, .66], n = Math.hypot(l[0], l[1], l[2]); return [l[0] / n, l[1] / n, l[2] / n]; }
    var drawOrchid = function (p, m, flip) {
      var mesh = p.kind.mesh, V = mesh.v, nv = V.length / 3, S = p.size, F = 7, L = LIGHT0();
      var Z = new Float32Array(nv);
      for (var i = 0; i < nv; i++) {
        var x = V[i * 3], y = V[i * 3 + 1], z = V[i * 3 + 2];
        var zz = m[6] * x + m[7] * y + m[8] * z, k = F / (F - zz) * S;
        PX[i] = p.x + (m[0] * x + m[1] * y + m[2] * z) * k; PY[i] = p.y + (m[3] * x + m[4] * y + m[5] * z) * k; Z[i] = zz;
      }
      var Q = mesh.q, ord = [], dep = [];
      for (var q = 0; q < Q.length; q++) { dep[q] = Z[Q[q].a] + Z[Q[q].c]; ord.push(q); }
      ord.sort(function (u, v) { return dep[u] - dep[v]; });
      ctx.globalAlpha = Math.min(1, p.alpha + .25);
      ctx.lineJoin = 'round'; ctx.lineWidth = .6 * dpr;
      for (var o = 0; o < ord.length; o++) {
        var f = Q[ord[o]], n = f.n;
        var NX = m[0] * n[0] + m[1] * n[1] + m[2] * n[2], NY = m[3] * n[0] + m[4] * n[1] + m[5] * n[2], NZ = m[6] * n[0] + m[7] * n[1] + m[8] * n[2];
        var back = NZ < 0; if (back) { NX = -NX; NY = -NY; NZ = -NZ; }
        var lam = NX * L[0] + NY * L[1] + NZ * L[2];
        var sh = .56 + .5 * (lam * .5 + .5) - (back ? .06 : 0);
        var sp = Math.max(0, NX * HALF[0] + NY * HALF[1] + NZ * HALF[2]); sp = Math.pow(sp, 18) * .3 * 255;
        var c = f.col, col = 'rgb(' + Math.min(255, c[0] * sh + sp | 0) + ',' + Math.min(255, c[1] * sh + sp | 0) + ',' + Math.min(255, c[2] * sh + sp | 0) + ')';
        ctx.fillStyle = col; ctx.strokeStyle = col;
        ctx.beginPath(); ctx.moveTo(PX[f.a], PY[f.a]); ctx.lineTo(PX[f.b], PY[f.b]); ctx.lineTo(PX[f.c], PY[f.c]); ctx.lineTo(PX[f.d], PY[f.d]); ctx.closePath();
        ctx.fill(); if (S > 10) ctx.stroke();
      }
      // the pearl-like column in the heart, on top while the face looks at us
      var cz = m[8] * .12, ck = F / (F - cz) * S, cxp = p.x + m[2] * .12 * ck, cyp = p.y + m[5] * .12 * ck;
      ctx.globalAlpha = 1; ctx.fillStyle = '#d9b95a'; ctx.beginPath(); ctx.arc(cxp, cyp, .11 * ck, 0, 6.2832); ctx.fill();
      ctx.fillStyle = '#fff3b8'; ctx.beginPath(); ctx.arc(cxp - .03 * ck, cyp - .035 * ck, .06 * ck, 0, 6.2832); ctx.fill();
    };

    var kinds = [];
    [.0, .2, .4].forEach(function (shift) { // three petal tones from the colour
      if (orchid) { kinds.push({ leaf: false, mesh: buildMesh(shift) }); return; }
      var base = rgb.map(function (v) { return Math.round(v + (255 - v) * shift); });
      kinds.push({ leaf: false, art: [petalArt(base, false), petalArt(base, true), solid(petalPath, '#fff'), solid(petalPath, tint(rgb, -1))] });
    });
    if (leafHex) {
      var lr = toRgb(leafHex, [140, 192, 104]);
      [leafHex, 'rgb(' + lr.map(function (v) { return Math.round(v * .86); }).join(',') + ')'].forEach(function (c) { // two greens
        kinds.push({ leaf: true, art: [leafArt(c, false), leafArt(c, true), solid(leafPath, '#fffbe8'), solid(leafPath, '#1d3315')] });
      });
    }
    // 0 = sharp, 1 = soft (far), 2 = very soft (bokeh, very near)
    kinds.forEach(function (k) {
      if (!k.art) return;
      k.sp = [0, 1.6, 4].map(function (b) { return k.art.map(function (a) { return sprite(a, b); }); });
    });
    var petalKinds = kinds.filter(function (k) { return !k.leaf; });
    var leafKinds = kinds.filter(function (k) { return k.leaf; });
    var pick = function (pool) { return pool[(Math.random() * pool.length) | 0]; };

    var LIGHT = (function () { var l = [-.45, -.6, .66], n = Math.hypot(l[0], l[1], l[2]); return [l[0] / n, l[1] / n, l[2] / n]; })();

    var spawn = function (p, fromTop) {
      var leaf = leafKinds.length > 0 && Math.random() < .24;
      p.kind = pick(leaf ? leafKinds : petalKinds);
      // depth: mostly middle distance, a few far, a rare big one right in front of the lens
      var r = Math.random();
      p.z = r < .12 ? rand(.92, 1) : r < .4 ? rand(0, .3) : rand(.3, .9);
      p.size = (leaf ? 19 : 16) * (.45 + p.z * 1.35) * rand(.85, 1.2) * sizeK;
      p.focus = p.z > .9 ? 2 : p.z < .22 ? 1 : 0;
      p.alpha = p.z > .9 ? .55 : .5 + p.z * .5;
      p.x = rand(-40, W + 40);
      p.y = fromTop ? rand(-H * .2, -30) : rand(-30, H);
      p.fall = rand(.45, .8) * (.5 + p.z * 1.1);
      p.drift = rand(.05, .3) * (.5 + p.z);
      p.swing = rand(.6, 1.6);
      p.swingSpeed = rand(.008, .018);
      p.phase = rand(0, Math.PI * 2);
      // tilt (x) rocks back and forth; turn (y) is a slow spin, so most of the time it shows its face and
      // every few seconds it rolls over; z is the gentle in-plane twirl
      p.tilt = rand(.5, 1.1); p.tiltSpeed = rand(.012, .026); p.tiltPhase = rand(0, Math.PI * 2);
      p.ay = rand(0, Math.PI * 2); p.az = rand(0, Math.PI * 2);
      p.vay = rand(.006, .022) * (Math.random() < .5 ? -1 : 1);
      p.vaz = rand(-.014, .014);
      p.ax = 0;
      p.pushX = 0; p.pushY = 0;
      if (orchid) { p.fall *= .7; p.vay *= .55; p.vaz *= .5; p.swing *= 1.2; }
      return p;
    };

    var resize = function () {
      W = window.innerWidth; H = window.innerHeight;
      canvas.width = Math.round(W * dpr); canvas.height = Math.round(H * dpr);
      var want = Math.round(Math.max(24, Math.min(W < 640 ? 40 : 70, Math.round((W * H) / 19000))) * density);
      while (items.length < want) items.push(spawn({}, false));
      if (items.length > want) items.length = want;
      items.sort(function (a, b) { return a.z - b.z; });
    };

    // scroll wind: when the page moves, near petals move with it more than far ones (parallax)
    var lastScroll = window.scrollY;
    window.addEventListener('scroll', function () {
      var d = window.scrollY - lastScroll;
      lastScroll = window.scrollY;
      for (var i = 0; i < items.length; i++) items[i].pushY -= d * (.15 + items[i].z * .55);
    }, { passive: true });
    // a finger or mouse brushes nearby petals aside
    var pointer = null;
    window.addEventListener('pointermove', function (e) { pointer = { x: e.clientX, y: e.clientY, vx: e.movementX || 0, vy: e.movementY || 0 }; }, { passive: true });

    // a handful dropped at a point: they pop up and out, then fall like the others and are gone
    api.drop = function (x, y, scale) {
      scale = scale || 1;
      var n = 7 + ((Math.random() * 3) | 0);
      var nLeaves = leafKinds.length ? 1 + ((Math.random() * 2) | 0) : 0;
      for (var i = 0; i < n; i++) {
        var leaf = i >= n - nLeaves; // the last one or two are leaves
        var p = spawn({}, false);
        p.kind = pick(leaf ? leafKinds : petalKinds);
        p.z = rand(.55, .85); p.focus = 0; p.alpha = .95;
        p.size = (leaf ? 18 : 15) * scale * rand(.85, 1.15) * sizeK;
        var ang = (i / n) * Math.PI * 2 + rand(-.3, .3), r = rand(8, 22) * scale;
        p.x = x + Math.cos(ang) * r; p.y = y + Math.sin(ang) * r;
        p.pushX = Math.cos(ang) * rand(1.4, 3.2);
        p.pushY = Math.sin(ang) * rand(1, 2.4) - rand(2.2, 3.6); // a little hop up before gravity wins
        p.fall = rand(.9, 1.5);
        p.vay *= 2.2; p.vaz *= 2; // fresh petals spin harder at first
        drops.push(p);
      }
      if (drops.length > 160) drops.splice(0, drops.length - 160);
    };

    var t = 0, K = 1;
    // move one petal and draw it; returns false once it has left the screen
    var step = function (p) {
      p.ax = Math.sin(t * p.tiltSpeed + p.tiltPhase) * p.tilt * (orchid ? .85 : 1); p.ay += p.vay * K; p.az += p.vaz * K;
      var ayE = orchid ? Math.sin(p.ay) * 1.0 : p.ay; // an orchid sways face-up instead of flipping edge-on

      // rotation matrix R = Rz · Ry · Rx
      var cx = Math.cos(p.ax), sx = Math.sin(p.ax), cy = Math.cos(ayE), sy = Math.sin(ayE), cz = Math.cos(p.az), sz = Math.sin(p.az);
      var r00 = cz * cy, r01 = cz * sy * sx - sz * cx, r02 = cz * sy * cx + sz * sx;
      var r10 = sz * cy, r11 = sz * sy * sx + cz * cx, r12 = sz * sy * cx - cz * sx;
      var r22 = cy * cx;

      // lying flat it catches the air: falls slower and glides sideways; edge-on it drops
      var flat = Math.abs(r12);
      var sway = Math.sin(t * p.swingSpeed + p.phase);
      p.y += (p.fall * (1.25 - flat * .6) + p.pushY) * K;
      p.x += (p.drift + sway * p.swing * (.4 + flat * .8) + p.pushX) * K;
      p.pushX *= Math.pow(.92, K); p.pushY *= Math.pow(.88, K);

      if (pointer) {
        var dx = p.x - pointer.x, dy = p.y - pointer.y, dist = dx * dx + dy * dy;
        if (dist < 14400) { var f = (1 - dist / 14400) * (.2 + p.z * .5); p.pushX += pointer.vx * f * .12 + Math.sign(dx) * f; p.pushY += pointer.vy * f * .12; }
      }
      if (p.y > H + 60 || p.y < -H * .6 || p.x < -120 || p.x > W + 120) return false;

      // lighting from the face normal (third column); the back face shows the back sprite
      var nx = r02, ny = r12, nz = r22;
      var front = nz >= 0;
      var lam = (nx * LIGHT[0] + ny * LIGHT[1] + nz * LIGHT[2]) * (front ? 1 : -1);
      var edge = Math.abs(nz);

      if (p.kind.mesh) { drawOrchid(p, [r00, r01, r02, r10, r11, r12, -sy, cy * sx, r22]); return true; }
      var s = p.size / (SP * .38);
      ctx.setTransform(r00 * s * dpr, r10 * s * dpr, r01 * s * dpr, r11 * s * dpr, p.x * dpr, p.y * dpr);
      var sp = p.kind.sp[p.focus];
      var o = -SP / 2;
      ctx.globalAlpha = p.alpha * (.55 + .45 * Math.min(1, edge * 1.8)); // edge-on = thin and faint
      ctx.drawImage(sp[front ? 0 : 1], o, o);
      if (lam > .35) { ctx.globalAlpha = p.alpha * (lam - .35) * .75; ctx.drawImage(sp[2], o, o); } // the glint
      var dark = (1 - Math.max(0, lam)) * .32;
      if (dark > .02) { ctx.globalAlpha = p.alpha * dark; ctx.drawImage(sp[3], o, o); } // turned away
      return true;
    };

    var paused = false, last = 0;
    var frame = function (now) {
      if (paused) return;
      K = last ? Math.min(2.5, Math.max(.4, (now - last) / 16.667)) : 1; last = now || 0;
      t += K;
      ctx.setTransform(1, 0, 0, 1, 0, 0);
      ctx.clearRect(0, 0, canvas.width, canvas.height);
      for (var i = 0; i < items.length; i++) if (!step(items[i])) spawn(items[i], true); // recycle → falls forever
      for (var j = drops.length - 1; j >= 0; j--) if (!step(drops[j])) drops.splice(j, 1); // fallen → gone
      ctx.globalAlpha = 1;
      requestAnimationFrame(frame);
    };
    api.pause = function () { paused = true; };
    api.resume = function () { if (paused) { paused = false; last = 0; requestAnimationFrame(frame); } };

    resize();
    window.addEventListener('resize', resize);
    requestAnimationFrame(frame);

    /* a tap drops petals where the finger was. click (not pointerdown) so a scroll or swipe never sets it
       off; keyboard clicks (no position) skip it. */
    if (canvas.getAttribute('data-tap') === '1') {
      document.addEventListener('click', function (e) {
        if (!e.detail || (e.clientX === 0 && e.clientY === 0)) return;
        api.drop(e.clientX, e.clientY, .85 + Math.random() * .3);
      }, true);
    }

    /* the shared scratch card bursts into petals when revealed; a memory-map pin lets a few fall */
    if (canvas.getAttribute('data-bursts') === '1') {
      document.addEventListener('inv-scratch:reveal', function (e) {
        var r = e.target.getBoundingClientRect();
        api.drop(r.left + r.width / 2, r.top + r.height * .45, 1.2);
      });
      document.addEventListener('inv-map:open', function (e) {
        var pin = e.target.querySelectorAll('.inv-map__pin')[e.detail && e.detail.index];
        if (!pin) return;
        var r = pin.getBoundingClientRect();
        api.drop(r.left + r.width / 2, r.top + r.height / 2, .6);
      });
    }
  };

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
  else init();
})();
