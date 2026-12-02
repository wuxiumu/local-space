// AI 起号 7 步路线：复制提示词 / 验收清单 / 点赞与留言 / 导航与步骤条高亮
(function () {
  'use strict';

  /* ---------- 小工具 ---------- */

  // 局域网 http 不是安全上下文，navigator.clipboard 多半不可用，统一走 textarea + execCommand
  function copyText(text) {
    var ta = document.createElement('textarea');
    ta.value = text;
    ta.setAttribute('readonly', '');
    ta.style.cssText = 'position:fixed;top:-1000px;opacity:0';
    document.body.appendChild(ta);
    ta.select();
    ta.setSelectionRange(0, ta.value.length);
    var ok = false;
    try { ok = document.execCommand('copy'); } catch (e) { ok = false; }
    document.body.removeChild(ta);
    return ok;
  }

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

  /* ---------- 复制提示词：按钮 data-copy="#step-1-prompt"，直接复制页面上渲染好的 pre ---------- */
  document.querySelectorAll('[data-copy]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var pre = document.querySelector(btn.dataset.copy);
      if (!pre) { toast('找不到要复制的提示词'); return; }
      var text = pre.textContent;
      var ok = copyText(text);
      toast(ok ? '已复制提示词（' + text.replace(/\s/g, '').length + ' 字），粘给 AI 即用' : '复制失败，请手动选择文本');
    });
  });

  /* ---------- 验收清单：勾选进度存 localStorage（key 带站点与块 id） ---------- */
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
      text.textContent = n + ' / ' + boxes.length + ' 已完成';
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

  /* ---------- 高亮：滚到哪个区块，顶部导航与步骤条就亮哪个 ---------- */
  var spyLinks = document.querySelectorAll('[data-nav] a[data-nav-target], a[data-rail-target]');
  if (spyLinks.length && 'IntersectionObserver' in window) {
    var byId = {};
    spyLinks.forEach(function (a) {
      var id = a.dataset.navTarget || a.dataset.railTarget;
      (byId[id] = byId[id] || []).push(a);
    });
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (!en.isIntersecting || !byId[en.target.id]) return;
        spyLinks.forEach(function (x) { x.classList.remove('is-active'); });
        byId[en.target.id].forEach(function (x) { x.classList.add('is-active'); });
      });
    }, { rootMargin: '-15% 0px -70% 0px' });
    Object.keys(byId).forEach(function (id) {
      var el = document.getElementById(id);
      if (el) io.observe(el);
    });
  }
})();
