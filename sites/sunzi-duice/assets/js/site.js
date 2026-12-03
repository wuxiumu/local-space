// 穿搭衣影解读站交互：复制提示词 / 对比滑块 / 图片放大 / 验收清单 / 点赞与留言 / 导航高亮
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

  /* ---------- 对比滑块：--p 控制原照从左侧露出的宽度 ---------- */
  document.querySelectorAll('[data-compare]').forEach(function (root) {
    var items = root.querySelectorAll('[data-compare-item]');
    var thumbs = root.querySelectorAll('[data-compare-thumb]');

    function show(i) {
      items.forEach(function (el, k) { el.classList.toggle('is-current', k === i); });
      thumbs.forEach(function (el, k) { el.classList.toggle('is-current', k === i); });
    }
    thumbs.forEach(function (b) {
      b.addEventListener('click', function () { show(+b.dataset.compareThumb); });
    });

    items.forEach(function (item) {
      var frame = item.querySelector('.compare-frame');
      var range = item.querySelector('.compare-range');
      var dragging = false;

      function setP(v) {
        v = Math.max(0, Math.min(100, v));
        range.value = v;
        frame.style.setProperty('--p', v + '%');
      }
      function fromEvent(e) {
        var r = frame.getBoundingClientRect();
        setP((e.clientX - r.left) / r.width * 100);
      }
      setP(+range.value);
      range.addEventListener('input', function () { setP(+range.value); });

      // 直接在图上左右拖；CSS 的 touch-action: pan-y 保证竖向滑动仍能滚动页面
      frame.addEventListener('pointerdown', function (e) {
        dragging = true;
        frame.setPointerCapture(e.pointerId);
        fromEvent(e);
      });
      frame.addEventListener('pointermove', function (e) { if (dragging) fromEvent(e); });
      ['pointerup', 'pointercancel', 'lostpointercapture'].forEach(function (ev) {
        frame.addEventListener(ev, function () { dragging = false; });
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

/* ---------- v0.4 视图切换：本站解读 / 原文对照（记忆选择） ---------- */
(function () {
  var root = document.querySelector('[data-layers]');
  if (!root) return;
  var btns = Array.prototype.slice.call(document.querySelectorAll('[data-view-btn]'));
  if (!btns.length) return;
  var key = 'proto:' + (root.dataset.siteId || 'site') + ':view';
  function setView(v) {
    if (v !== 'compare') v = 'read';
    root.setAttribute('data-view', v);
    document.body.classList.toggle('is-compare', v === 'compare');
    btns.forEach(function (b) { b.classList.toggle('is-on', b.getAttribute('data-view-btn') === v); });
    try { localStorage.setItem(key, v); } catch (e) {}
  }
  btns.forEach(function (b) { b.addEventListener('click', function () { setView(b.getAttribute('data-view-btn')); }); });
  var saved = 'read';
  try { saved = localStorage.getItem(key) || 'read'; } catch (e) {}
  setView(saved);
})();

/* ---------- v0.2 孙子兵法·对策站专属：十五策筛选 / 搜索 / 话术一键复制 / MD 原文块 ---------- */
(function () {
  'use strict';

  var $ = function (sel, root) { return (root || document).querySelector(sel); };
  var $$ = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); };

  // 局域网 http 非安全上下文，统一走 textarea + execCommand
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

  /* ---------- 十五策：分类筛选 + 关键词搜索 ---------- */
  var tacticsRoot = $('[data-tactics]');
  if (tacticsRoot) {
    var cards = $$('[data-tcard]', tacticsRoot);
    var emptyTip = $('[data-tempty]', tacticsRoot);
    var searchInput = $('[data-tsearch]', tacticsRoot);
    var activeCat = 'all';

    function applyFilter() {
      var kw = searchInput ? searchInput.value.trim().toLowerCase() : '';
      var visible = 0;
      cards.forEach(function (card) {
        var okCat = activeCat === 'all' || card.dataset.cat === activeCat;
        var okKw = !kw || (card.dataset.kw || '').toLowerCase().indexOf(kw) !== -1;
        var show = okCat && okKw;
        card.classList.toggle('is-hidden', !show);
        if (show) visible++;
      });
      if (emptyTip) emptyTip.hidden = visible !== 0;
    }

    $$('[data-tfilter]', tacticsRoot).forEach(function (btn) {
      btn.addEventListener('click', function () {
        $$('[data-tfilter]', tacticsRoot).forEach(function (b) { b.classList.remove('is-on'); });
        btn.classList.add('is-on');
        activeCat = btn.dataset.tfilter || 'all';
        applyFilter();
      });
    });

    if (searchInput) searchInput.addEventListener('input', applyFilter);
  }

  /* ---------- 十五策：话术一键复制 ---------- */
  $$('[data-copy-text]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var text = btn.dataset.copyText || '';
      if (!text) return;
      var ok = copyText(text);
      if (ok) {
        btn.classList.add('is-done');
        var old = btn.textContent;
        btn.textContent = '✓ 已复制';
        toast('话术已复制，记得用平静的语气说出口');
        setTimeout(function () {
          btn.classList.remove('is-done');
          btn.textContent = old;
        }, 1800);
      } else {
        toast('复制失败，请长按话术手动复制');
      }
    });
  });

  /* ---------- 纯 Markdown 原文块：阅读 / MD 源码切换 + 一键复制 ---------- */
  $$('[data-md-card]').forEach(function (card) {
    var rendered = card.querySelector('[data-md-rendered]');
    var source = card.querySelector('[data-md-source]');
    var toggleBtn = card.querySelector('[data-md-toggle]');
    var copyBtn = card.querySelector('[data-copy-md]');
    var showingSource = false;

    if (toggleBtn && rendered && source) {
      toggleBtn.addEventListener('click', function () {
        showingSource = !showingSource;
        rendered.hidden = showingSource;
        source.hidden = !showingSource;
        toggleBtn.textContent = showingSource ? '看排版视图' : '查看 MD 源码';
      });
    }

    if (copyBtn) {
      copyBtn.addEventListener('click', function () {
        copyBtn.disabled = true;
        var url = copyBtn.dataset.copyUrl;
        fetch(url).then(function (r) { return r.json(); }).then(function (j) {
          if (!j.ok || !j.text) throw new Error(j.msg || '接口未返回内容');
          return j.text;
        }).catch(function () {
          return source ? source.textContent : '';
        }).then(function (text) {
          var ok = copyText(text);
          toast(ok ? '已复制纯 Markdown 原文，共 ' + text.replace(/\s/g, '').length + ' 字' : '复制失败，请切换到 MD 源码手动复制');
          copyBtn.disabled = false;
        });
      });
    }
  });
})();
