// 首页笔记弹窗：点卡片默认弹窗看内容，弹窗内「查看全文」才跳详情页
// 数据来自 api/post；无 JS 时卡片仍是直达详情的链接，渐进增强不破坏原有行为
(function () {
  'use strict';

  function cards() { return document.querySelectorAll('[data-card]'); }

  var list = document.querySelector('[data-list]');
  var apiUrl = list && list.dataset.api;
  if (!list || !apiUrl || !cards().length) return;

  var cache = {};
  var modal, panel, loading, elMedia, elBadge, elDate, elText, elMetrics, elNote, elFoot;
  var currentId = null;
  var lastFocus = null;

  /* ---------- 弹层骨架构建 ---------- */
  function ensure() {
    if (modal) return;
    modal = document.createElement('div');
    modal.className = 'note-modal';
    modal.hidden = true;
    modal.innerHTML =
      '<div class="nm-panel" role="dialog" aria-modal="true" aria-label="帖文预览">' +
        '<button class="nm-close" type="button" aria-label="关闭（Esc）">×</button>' +
        '<div class="nm-media"></div>' +
        '<div class="nm-side">' +
          '<div class="nm-head"><span class="nm-badge"></span><time class="nm-date"></time></div>' +
          '<div class="nm-body"><div class="nm-text"></div><p class="nm-note" hidden></p></div>' +
          '<div class="nm-foot"><span class="nm-metrics"></span></div>' +
        '</div>' +
        '<div class="nm-loading" hidden>加载中…</div>' +
      '</div>';
    document.body.appendChild(modal);
    panel = modal.querySelector('.nm-panel');
    elMedia = modal.querySelector('.nm-media');
    modal.querySelector('.nm-text').setAttribute('data-gallery', '');  // 混排插图点图走 lightbox 委托
    elBadge = modal.querySelector('.nm-badge');
    elDate = modal.querySelector('.nm-date');
    elText = modal.querySelector('.nm-text');
    elNote = modal.querySelector('.nm-note');
    elMetrics = modal.querySelector('.nm-metrics');
    elFoot = modal.querySelector('.nm-foot');
    loading = modal.querySelector('.nm-loading');

    modal.addEventListener('click', function (e) { if (e.target === modal) close(); });
    modal.querySelector('.nm-close').addEventListener('click', close);
    // 触摸滑动切换（elMedia 常驻，只绑一次）
    var tx = null;
    elMedia.addEventListener('touchstart', function (e) { tx = e.touches[0].clientX; }, { passive: true });
    elMedia.addEventListener('touchend', function (e) {
      if (tx === null || car.items.length < 2) return;
      var dx = e.changedTouches[0].clientX - tx;
      if (Math.abs(dx) > 40) carShow(car.idx + (dx < 0 ? 1 : -1));
      tx = null;
    }, { passive: true });

    // 键盘挂 document：弹窗是无 tabindex 的 div，焦点不一定在里面，挂自身收不到按键
    document.addEventListener('keydown', function (e) {
      if (!modal || modal.hidden) return;
      if (window.hxLightbox && window.hxLightbox.isOpen()) return;  // lightbox 打开时让位
      if (e.key === 'Escape') close();
      if (e.key === 'ArrowUp') { e.preventDefault(); step(-1); }   // 更新
      if (e.key === 'ArrowDown') { e.preventDefault(); step(1); }  // 更早
    });
    // 弹窗内引用指向：known 的直接换弹窗内容
    modal.addEventListener('click', function (e) {
      var a = e.target.closest && e.target.closest('[data-note-id]');
      if (a) { e.preventDefault(); open(a.dataset.noteId); }
    });
  }

  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }
  function linkify(escaped) {
    return escaped.replace(/https?:\/\/[^\s<]+/g, function (u) {
      return '<a href="' + u + '" target="_blank" rel="noopener">' + u + '</a>';
    });
  }
  function paragraphs(text) {
    var out = '';
    String(text).split(/\n{2,}/).forEach(function (p) {
      p = p.replace(/\s+$/, '');
      if (!p.trim()) return;
      out += '<p>' + linkify(esc(p)).replace(/\n/g, '<br>') + '</p>';
    });
    return out || '<p class="nm-empty">（无正文）</p>';
  }

  function fetchPost(id) {
    if (cache[id]) return Promise.resolve(cache[id]);
    var u = new URL(apiUrl, location.href);
    u.searchParams.set('id', id);
    return fetch(u, { headers: { Accept: 'application/json' } })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        if (!j.ok || !j.post) throw new Error(j.msg || '加载失败');
        cache[id] = j;
        return j;
      });
  }

  var PAL = ['#ff5c6c', '#ff8a4a', '#f0a13a', '#d95fa7', '#5b8cff', '#3dc9a9', '#a56bff', '#f4627a'];

  // 媒体轮播：一次看一张，左右切/滑动，点图进全屏 lightbox
  var car = { items: [], idx: 0, img: null, count: null, prev: null, next: null };
  function carShow(i) {
    if (!car.items.length) return;
    car.idx = (i + car.items.length) % car.items.length;
    var it = car.items[car.idx];
    car.img.src = it.src;
    car.count.textContent = (car.idx + 1) + ' / ' + car.items.length;
    car.prev.hidden = car.next.hidden = car.items.length < 2;
    car.count.hidden = car.items.length < 2;
    car.img.classList.toggle('is-video', !!it.video);
    // 预加载相邻两张，切换不闪白
    if (car.items.length > 1) {
      [-1, 1].forEach(function (d) {
        var n = car.items[(car.idx + d + car.items.length) % car.items.length];
        if (n) { var im = new Image(); im.src = n.src; }
      });
    }
  }
  function carBind() {
    car.prev.addEventListener('click', function () { carShow(car.idx - 1); });
    car.next.addEventListener('click', function () { carShow(car.idx + 1); });
    car.img.addEventListener('click', function () {
      if (window.hxLightbox) window.hxLightbox.open(car.items, car.idx);
    });
  }

  function renderMedia(j) {
    var p = j.post;
    if (p.inline_media) {           // 图已嵌在正文里：左列收起，正文单栏
      elMedia.innerHTML = '';
      panel.classList.add('no-media', 'text-only');
      return;
    }
    panel.classList.remove('text-only');
    var items = [];
    (p.media || []).forEach(function (m) {
      var src = m.local || m.url;
      if (!src) return;
      items.push({ src: src, href: p.url, video: m.type === 'video', label: m.type === 'video' ? '视频预览：请到 X 观看' : '全屏查看' });
    });
    if (!items.length) {
      var h = 0;
      for (var i = 0; i < p.id.length; i++) h = (h * 31 + p.id.charCodeAt(i)) >>> 0;
      elMedia.innerHTML = '<div class="nm-cover-text" style="--cover-bg:' + PAL[h % PAL.length] + '"><span>' +
        esc(p.text.slice(0, 96)) + '</span></div>';
      panel.classList.add('no-media');
      return;
    }
    panel.classList.remove('no-media');
    elMedia.innerHTML =
      '<div class="nm-car">' +
        '<img class="nm-car-img" alt="帖文配图">' +
        '<button class="nm-car-prev" type="button" aria-label="上一张">‹</button>' +
        '<button class="nm-car-next" type="button" aria-label="下一张">›</button>' +
        '<span class="nm-car-count"></span>' +
        '<span class="nm-car-zoom">⤢ 全屏</span>' +
      '</div>';
    car.items = items;
    car.img = elMedia.querySelector('.nm-car-img');
    car.count = elMedia.querySelector('.nm-car-count');
    car.prev = elMedia.querySelector('.nm-car-prev');
    car.next = elMedia.querySelector('.nm-car-next');
    carBind();
    carShow(0);
  }

  function render(j) {
    var p = j.post;
    elBadge.textContent = p.type;
    elBadge.className = 'nm-badge badge-' + ({ '回复': 'reply', '引用': 'quote', '转帖': 'repost' }[p.type] || 'original');
    elDate.textContent = p.date;
    // 长文图文混排：服务端按原文占位还原图位，正文单栏显示（p.body_html）
    elText.innerHTML = (p.article_title ? '<h3>' + esc(p.article_title) + '</h3>' : '') +
      (p.inline_media ? p.body_html : paragraphs(p.text));
    if (p.text_source === 'article.plain_text') {
      elText.innerHTML += '<p class="nm-src-tag">※ X 长文正文快照' + (p.inline_media ? '，插图位置按原文还原' : '') + '</p>';
    }
    var refs = (p.refs || []).map(function (r) {
      var label = r.kind === 'retweeted' ? '转帖自' : (r.kind === 'quoted' ? '引用自' : '回复');
      var href = r.known ? 'javascript:void 0' : 'https://x.com/i/status/' + encodeURIComponent(r.id);
      return label + ' <a ' + (r.known ? 'data-note-id="' + esc(r.id) + '"' : 'target="_blank" rel="noopener"') +
        ' href="' + href + '">' + esc(r.id) + '</a>' + (r.known ? '' : '（未归档）');
    });
    if (refs.length) elText.innerHTML += '<p class="nm-refs">' + refs.join(' · ') + '</p>';

    var m = p.metrics || {};
    elMetrics.textContent = '♥ ' + (m.like_count || 0) + ' · ⟲ ' + (m.retweet_count || m.repost_count || 0) +
      ' · 💬 ' + (m.reply_count || 0) + ' · 🔖 ' + (m.bookmark_count || 0) + ' · 👁 ' + (m.impression_count || 0);

    var more = j.detail_url;
    var noteBits = [];
    if (p.reply_count > 0 && p.comments_collected < p.reply_count) {
      noteBits.push('回复 ' + p.reply_count + ' 条，已同步 ' + p.comments_collected + ' 条');
    }
    elNote.hidden = !noteBits.length;
    elNote.textContent = noteBits.join('，') + '，完整内容请看详情页。';

    elFoot.innerHTML =
      '<a class="btn btn-primary btn-sm" href="' + esc(more) + '">查看全文 →</a>' +
      '<a class="btn btn-ghost btn-sm" href="' + esc(more) + '?poster=1">分享海报</a>' +
      '<a class="btn btn-ghost btn-sm" href="' + esc(p.url) + '" target="_blank" rel="noopener">在 X 原文 ↗</a>' +
      '<span class="nm-step"><button type="button" data-step="-1" title="更新一条（↑）">↑</button>' +
      '<button type="button" data-step="1" title="更早一条（↓）">↓</button></span>';
    elFoot.querySelectorAll('[data-step]').forEach(function (b) {
      b.addEventListener('click', function () { step(parseInt(b.dataset.step, 10)); });
    });
  }

  /* ---------- 打开 / 关闭 / 切换 ---------- */
  function open(id) {
    ensure();
    currentId = id;
    if (!modal.hidden) loading.hidden = false;
    modal.hidden = false;
    document.body.classList.add('nm-open');
    lastFocus = lastFocus || document.activeElement;
    fetchPost(id).then(function (j) {
      loading.hidden = true;
      render(j);
      renderMedia(j);
      panel.scrollTop = 0;
      elText.scrollTop = 0;
    }).catch(function (e) {
      loading.hidden = true;
      elText.innerHTML = '<p class="nm-empty">加载失败：' + esc(e.message) + '</p>';
    });
  }
  function close() {
    if (!modal || modal.hidden) return;
    modal.hidden = true;
    document.body.classList.remove('nm-open');
    if (lastFocus && lastFocus.focus) lastFocus.focus();
  }
  // 在当前筛选可见的卡片间切换（DOM 顺序 = 新→旧）
  function step(dir) {
    var visible = Array.prototype.filter.call(cards(), function (c) { return !c.classList.contains('is-hidden'); });
    var idx = visible.findIndex(function (c) { return c.querySelector('.note-link').href.includes('id=' + currentId); });
    if (idx < 0) return;
    var next = visible[idx + dir];
    if (next) {
      var m = next.querySelector('.note-link').href.match(/id=(\d+)/);
      if (m) open(m[1]);
    }
  }

  /* ---------- 卡片点击：默认弹窗（链接保留，右键/新窗口仍直达详情） ---------- */
  document.addEventListener('click', function (e) {
    var a = e.target.closest && e.target.closest('a.note-link');
    if (!a) return;
    if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) return;  // 放行“新窗口打开”
    var m = a.href.match(/[?&]id=(\d+)/);
    if (!m) return;
    e.preventDefault();
    open(m[1]);
  });
})();
