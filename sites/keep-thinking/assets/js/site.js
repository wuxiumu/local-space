// 「保持独立思考」精读站交互：阅读进度条 / 认知投降光谱 / 6 问手风琴 / 保命习惯清单 / 点赞与留言 / 导航高亮
(function () {
  'use strict';

  /* ---------- 小工具 ---------- */

  var toastEl = null;
  var toastTimer = null;
  function toast(msg) {
    if (!toastEl) {
      toastEl = document.createElement('div');
      toastEl.className = 'toast';
      document.body.appendChild(toastEl);
    }
    toastEl.textContent = msg;
    toastEl.classList.add('is-show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () { toastEl.classList.remove('is-show'); }, 2200);
  }

  function getJSON(url, options) {
    return fetch(url, options).then(function (r) { return r.json(); });
  }

  /* ---------- 阅读进度条 ---------- */
  var progressBars = document.querySelectorAll('[data-reading-bar]');
  if (progressBars.length) {
    var ticking = false;
    function updateProgress() {
      ticking = false;
      var doc = document.documentElement;
      var total = doc.scrollHeight - window.innerHeight;
      var p = total > 0 ? Math.min(1, Math.max(0, (window.scrollY || doc.scrollTop) / total)) : 0;
      progressBars.forEach(function (bar) { bar.style.width = (p * 100).toFixed(2) + '%'; });
    }
    window.addEventListener('scroll', function () {
      if (!ticking) { ticking = true; window.requestAnimationFrame(updateProgress); }
    }, { passive: true });
    window.addEventListener('resize', updateProgress);
    updateProgress();
  }

  /* ---------- 认知投降光谱：点节点切换下方详情 ---------- */
  document.querySelectorAll('[data-spectrum]').forEach(function (root) {
    var nodes = root.querySelectorAll('[data-spectrum-node]');
    var descs = root.querySelectorAll('[data-spectrum-desc]');
    nodes.forEach(function (btn) {
      btn.addEventListener('click', function () {
        var i = +btn.dataset.spectrumNode;
        nodes.forEach(function (b, k) {
          b.classList.toggle('is-on', k === i);
          b.setAttribute('aria-pressed', k === i ? 'true' : 'false');
        });
        descs.forEach(function (d, k) { d.classList.toggle('is-on', k === i); });
      });
    });
  });

  /* ---------- 6 问手风琴：同一时间只展开一个 ---------- */
  document.querySelectorAll('[data-qa]').forEach(function (root) {
    var items = root.querySelectorAll('.qa-item');
    items.forEach(function (item) {
      var btn = item.querySelector('.qa-q');
      btn.addEventListener('click', function () {
        var wasOpen = item.classList.contains('is-open');
        items.forEach(function (it) {
          it.classList.remove('is-open');
          it.querySelector('.qa-q').setAttribute('aria-expanded', 'false');
        });
        if (!wasOpen) {
          item.classList.add('is-open');
          btn.setAttribute('aria-expanded', 'true');
        }
      });
    });
  });

  /* ---------- 保命习惯清单：勾选进度存 localStorage（key 带站点与块 id） ---------- */
  document.querySelectorAll('[data-checklist]').forEach(function (box) {
    var key = box.dataset.checklistKey;
    var suffix = box.dataset.checklistSuffix || ' 已完成';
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
      text.textContent = n + ' / ' + boxes.length + suffix;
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
          toast('谢谢点赞');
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
