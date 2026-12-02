  // AI 时代生存笔记：复制提示词 / 图片放大 / 点赞与留言 / 导航按滚动高亮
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

  /* ---------- 复制提示词：从接口取全文，顺便验证接口通不通 ---------- */
  document.querySelectorAll('[data-copy-prompt]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      btn.disabled = true;
      getJSON(btn.dataset.copyUrl)
        .then(function (j) {
          if (!j.ok || !j.text) throw new Error(j.msg || '接口没有返回文本');
          return j.text;
        })
        .catch(function () {
          // 接口不通时的退路：用页面里渲染出来的段落拼一份
          var parts = [];
          document.querySelectorAll('.prompt-sec').forEach(function (sec) {
            var h = sec.querySelector('h3');
            var pre = sec.querySelector('pre');
            parts.push((h && !h.classList.contains('is-muted') ? h.textContent + '\n' : '') + (pre ? pre.textContent : ''));
          });
          return parts.join('\n\n');
        })
        .then(function (text) {
          var ok = copyText(text);
          toast(ok ? '已复制完整提示词，共 ' + text.replace(/\s/g, '').length + ' 字' : '复制失败，请手动选择文本');
          btn.disabled = false;
        });
    });
  });

  /* ---------- 图片放大：原生 <dialog>，点任意处关闭 ---------- */
  document.querySelectorAll('[data-lightbox]').forEach(function (btn) {
    var dlg = document.getElementById(btn.dataset.lightbox);
    if (!dlg) return;
    btn.addEventListener('click', function () { dlg.showModal(); });
    dlg.addEventListener('click', function () { dlg.close(); });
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

  /* ---------- 导航高亮：滚到哪个章节，就亮哪个锚点 ---------- */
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
