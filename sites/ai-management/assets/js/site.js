// AI 管理学站点交互：3000 Agent 点阵 / 自检清单 / 点赞与留言 / 导航高亮
(function () {
  'use strict';

  /* ---------- 小工具 ---------- */
  function toast(msg) {
    var el = document.createElement('div');
    el.className = 'toast';
    el.textContent = msg;
    document.body.appendChild(el);
    requestAnimationFrame(function () { el.classList.add('is-show'); });
    setTimeout(function () {
      el.classList.remove('is-show');
      setTimeout(function () { el.remove(); }, 250);
    }, 2200);
  }

  function getJSON(url, options) {
    return fetch(url, options).then(function (r) { return r.json(); });
  }

  /* ---------- fleet：一个人和一整片智能矩阵 ---------- */
  var TAU = Math.PI * 2;

  document.querySelectorAll('[data-fleet]').forEach(function (stage) {
    var canvas = stage.querySelector('[data-fleet-canvas]');
    var nEl = stage.querySelector('[data-fleet-n]');
    if (!canvas || !canvas.getContext) return;
    var ctx = canvas.getContext('2d');
    var reduced = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;

    var W = 0, H = 0, dpr = 1;
    var dots = [];
    var total = Math.max(1, parseInt(stage.dataset.fleetDefault, 10) || 3000);
    var mx = -9999, my = -9999, pointerIn = false;
    var visible = true, fade = 1;

    function fmt(n) { return Math.round(n).toLocaleString('en-US'); }

    function layout(n) {
      var r = canvas.getBoundingClientRect();
      if (!r.width) return;
      dpr = Math.min(2, window.devicePixelRatio || 1);
      W = r.width; H = r.height;
      canvas.width = Math.round(W * dpr);
      canvas.height = Math.round(H * dpr);
      ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

      // 自适应排布：让 n 个点恰好铺满且不超过画布
      var aspect = W / H;
      var cols = Math.max(1, Math.ceil(Math.sqrt(n * aspect)));
      var rows = Math.ceil(n / cols);
      var sx = (W - 28) / cols, sy = (H - 28) / rows;
      var spacing = Math.min(sx, sy);
      var rad = spacing >= 40 ? Math.min(7, spacing * 0.22)
              : spacing >= 18 ? Math.min(3, spacing * 0.18) : 1.35;
      var ox = (W - (cols - 1) * spacing) / 2;
      var oy = (H - (rows - 1) * spacing) / 2;
      dots = [];
      for (var i = 0; i < n; i++) {
        dots.push({
          x: ox + (i % cols) * spacing,
          y: oy + Math.floor(i / cols) * spacing,
          r: rad,
          ph: Math.random() * TAU,
        });
      }
      fade = reduced ? 1 : 0; // 换规模时淡入重建
    }

    function draw(t) {
      ctx.clearRect(0, 0, W, H);
      var useSweep = !pointerIn;
      var sweepX = (t * 0.045) % (W + 260) - 130;
      fade = Math.min(1, fade + 0.05);
      for (var i = 0; i < dots.length; i++) {
        var d = dots[i];
        var e = 0.16 + 0.1 * Math.sin(t * 0.0012 + d.ph);
        if (pointerIn) {
          var dx = mx - d.x, dy = my - d.y;
          var dist = Math.sqrt(dx * dx + dy * dy);
          var halo = Math.max(0, 1 - dist / 96);
          e = Math.max(e, halo * halo);
        } else if (useSweep) {
          e = Math.max(e, Math.max(0, 1 - Math.abs(d.x - sweepX) / 80) * 0.55);
        }
        if (e > 0.3) { // 被“看见”的 Agent 亮成指挥琥珀
          var k = (e - 0.3) / 0.7;
          ctx.fillStyle = 'rgba(' + Math.round(111 + 131 * k) + ',' + Math.round(211 + (-46) * k) + ',' + Math.round(255 + (-190) * k) + ',' + (0.28 + 0.7 * k) * fade + ')';
        } else {
          ctx.fillStyle = 'rgba(111,211,255,' + Math.max(0.07, e) * fade + ')';
        }
        ctx.beginPath();
        ctx.arc(d.x, d.y, d.r + 2.2 * e, 0, TAU);
        ctx.fill();
      }
    }

    function loop(t) {
      if (visible) draw(t);
      requestAnimationFrame(loop);
    }

    if (nEl) nEl.textContent = fmt(total);
    layout(total);
    if (reduced) {
      draw(0);
    } else {
      requestAnimationFrame(loop);
      if ('IntersectionObserver' in window) {
        new IntersectionObserver(function (es) { visible = es[0].isIntersecting; }).observe(stage);
      }
    }

    canvas.addEventListener('pointermove', function (e) {
      var r = canvas.getBoundingClientRect();
      mx = e.clientX - r.left; my = e.clientY - r.top; pointerIn = true;
    });
    canvas.addEventListener('pointerleave', function () { pointerIn = false; });
    if (reduced) canvas.addEventListener('pointermove', function () { draw(0); });

    // 规模切换按钮
    var btns = document.querySelectorAll('[data-scale]');
    var descEl = stage.parentElement.querySelector('[data-fleet-desc]');
    btns.forEach(function (btn) {
      btn.addEventListener('click', function () {
        var n = Math.max(1, parseInt(btn.dataset.scale, 10) || 3000);
        total = n;
        layout(n);
        if (reduced) draw(0);
        if (nEl) nEl.textContent = fmt(n);
        if (descEl && btn.dataset.desc) descEl.textContent = btn.dataset.desc;
        btns.forEach(function (b) { b.classList.toggle('is-on', b === btn); });
      });
    });

    // 视口宽度变化时重排（防抖）
    var rt = null;
    window.addEventListener('resize', function () {
      clearTimeout(rt);
      rt = setTimeout(function () { layout(total); if (reduced) draw(0); }, 200);
    });
  });

  /* ---------- 自检清单：勾选进度存 localStorage ---------- */
  document.querySelectorAll('[data-checklist]').forEach(function (box) {
    var key = box.dataset.checklistKey;
    var boxes = Array.prototype.slice.call(box.querySelectorAll('input[type=checkbox]'));
    var bar = box.querySelector('[data-checklist-bar]');
    var text = box.querySelector('[data-checklist-text]');
    var saved = {};
    try { saved = JSON.parse(localStorage.getItem(key) || '{}') || {}; } catch (e) { saved = {}; }

    function update() {
      var n = 0;
      var state = {};
      boxes.forEach(function (cb, i) {
        cb.closest('li').classList.toggle('is-done', cb.checked);
        if (cb.checked) { n++; state[i] = 1; }
      });
      bar.style.width = (boxes.length ? n / boxes.length * 100 : 0) + '%';
      text.textContent = n + ' / ' + boxes.length + ' 已通过';
      try { localStorage.setItem(key, JSON.stringify(state)); } catch (e) { /* 隐私模式等，忽略 */ }
    }

    boxes.forEach(function (cb, i) {
      cb.checked = !!saved[i];
      cb.addEventListener('change', update);
    });
    box.querySelector('[data-checklist-reset]').addEventListener('click', function () {
      boxes.forEach(function (cb) { cb.checked = false; });
      update();
    });
    update();
  });

  /* ---------- 点赞与留言 ---------- */
  document.querySelectorAll('[data-feedback]').forEach(function (root) {
    var likeUrl = root.dataset.likeUrl;
    var fbUrl = root.dataset.feedbackUrl;
    var likeBtn = root.querySelector('[data-like]');
    var likeCount = root.querySelector('[data-like-count]');
    var form = root.querySelector('[data-feedback-form]');
    var msg = root.querySelector('[data-feedback-msg]');
    var list = root.querySelector('[data-feedback-list]');
    var likedKey = 'proto:' + location.pathname + ':liked';
    var liked = false;
    try { liked = localStorage.getItem(likedKey) === '1'; } catch (e) { liked = false; }

    function renderList(items) {
      list.innerHTML = '';
      (items || []).forEach(function (it) {
        var li = document.createElement('li');
        li.textContent = it.text;
        var small = document.createElement('small');
        small.textContent = String(it.time || '').slice(0, 16).replace('T', ' ');
        li.appendChild(small);
        list.appendChild(li);
      });
    }
    function renderLiked() {
      likeBtn.classList.toggle('is-liked', liked);
      likeBtn.disabled = liked;
    }

    getJSON(likeUrl).then(function (j) { likeCount.textContent = j.ok ? j.count : '–'; }).catch(function () {});
    getJSON(fbUrl).then(function (j) { if (j.ok) renderList(j.list); }).catch(function () {});
    renderLiked();

    likeBtn.addEventListener('click', function () {
      likeBtn.disabled = true;
      getJSON(likeUrl, { method: 'POST' })
        .then(function (j) {
          if (!j.ok) throw new Error(j.msg || '点赞失败');
          liked = true;
          try { localStorage.setItem(likedKey, '1'); } catch (e) { /* 忽略 */ }
          likeCount.textContent = j.count;
          renderLiked();
          toast('谢谢点赞，这也是一次「真值反馈」');
        })
        .catch(function (err) {
          toast(err.message);
          likeBtn.disabled = false;
        });
    });

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var ta = form.elements.text;
      var text = ta.value.trim();
      if (!text) return;
      var btn = form.querySelector('button[type=submit]');
      btn.disabled = true;
      msg.textContent = '提交中…';
      getJSON(fbUrl, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ text: text }),
      })
        .then(function (j) {
          if (!j.ok) throw new Error(j.msg || '提交失败');
          ta.value = '';
          msg.textContent = '已记录';
          renderList(j.list || []);
        })
        .catch(function (err) { msg.textContent = err.message; })
        .then(function () { btn.disabled = false; });
    });
  });

  /* ---------- 导航高亮：滚到哪个区块，就亮哪个锚点 ---------- */
  var navLinks = document.querySelectorAll('[data-nav] a[data-nav-target]');
  if (navLinks.length && 'IntersectionObserver' in window) {
    var byId = {};
    navLinks.forEach(function (a) { byId[a.dataset.navTarget] = a; });
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        var a = byId[en.target.id];
        if (a && en.isIntersecting) {
          navLinks.forEach(function (x) { x.classList.remove('is-active'); });
          a.classList.add('is-active');
        }
      });
    }, { rootMargin: '-20% 0px -65% 0px' });
    Object.keys(byId).forEach(function (id) {
      var el = document.getElementById(id);
      if (el) io.observe(el);
    });
  }
})();
