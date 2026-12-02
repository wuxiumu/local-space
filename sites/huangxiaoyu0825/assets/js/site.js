// huangxiaoyu0825 帖文档案：类型切换 / 关键词搜索 / 无限下拉加载（瀑布流）/ 导航高亮
(function () {
  'use strict';

  var list = document.querySelector('[data-list]');
  if (!list) return setupNav();

  var cards = Array.prototype.slice.call(list.querySelectorAll('[data-card]'));
  var tabs = Array.prototype.slice.call(document.querySelectorAll('[data-filter]'));
  var searchBox = document.querySelector('[data-search]');
  var countEl = document.querySelector('[data-count] b');
  var moreRow = document.querySelector('.stream-more');
  var moreBtn = document.querySelector('[data-load-more]');
  var scrollHint = document.querySelector('[data-scroll-hint]');
  var sentinel = document.querySelector('[data-sentinel]');
  var emptyEl = document.querySelector('[data-empty]');
  var PAGE = 24;

  var state = { type: 'all', q: '', shown: PAGE };

  // 瀑布流按列平衡排布，隐藏卡片会打乱列高；筛选/搜索时改用简单流式，保证“可见即可读”
  function apply() {
    var visible = 0;
    cards.forEach(function (c) {
      var okType = state.type === 'all' || c.dataset.type === state.type;
      var okQ = !state.q || c.dataset.search.indexOf(state.q) !== -1;
      c._match = okType && okQ;
      if (c._match) visible++;
    });
    var paging = state.type === 'all' && !state.q;
    var seen = 0;
    cards.forEach(function (c) {
      var show = c._match && (!paging || ++seen <= state.shown);
      c.classList.toggle('is-hidden', !show);
    });
    if (countEl) countEl.textContent = String(visible);
    var hasMore = paging && visible > state.shown;
    if (moreRow) moreRow.hidden = !hasMore;
    if (scrollHint) scrollHint.hidden = !hasMore || !ioMode;
    if (moreBtn) moreBtn.hidden = ioMode;
    if (emptyEl) emptyEl.hidden = visible !== 0;
  }

  tabs.forEach(function (btn) {
    btn.addEventListener('click', function () {
      tabs.forEach(function (b) { b.classList.remove('is-active'); });
      btn.classList.add('is-active');
      state.type = btn.dataset.filter;
      apply();
    });
  });

  if (searchBox) {
    var t = null;
    searchBox.addEventListener('input', function () {
      clearTimeout(t);
      t = setTimeout(function () {
        state.q = searchBox.value.trim().toLowerCase();
        apply();
      }, 150);
    });
  }

  if (moreBtn) moreBtn.addEventListener('click', function () { state.shown += PAGE; apply(); });

  // 无限下拉：哨兵进入视口即自动补一页
  var ioMode = !!(sentinel && 'IntersectionObserver' in window);
  if (ioMode) {
    new IntersectionObserver(function (entries) {
      entries.forEach(function (e) {
        if (e.isIntersecting && state.type === 'all' && !state.q) {
          state.shown += PAGE;
          apply();
        }
      });
    }, { rootMargin: '900px 0px' }).observe(sentinel);
  }

  apply();
  setupNav();

  /* 锚点导航高亮（入口页上的 #xx 链接按滚动位置点亮） */
  function setupNav() {
    var links = Array.prototype.slice.call(document.querySelectorAll('[data-nav-target]'));
    if (!links.length || !('IntersectionObserver' in window)) return;
    var byId = {};
    links.forEach(function (a) { byId[a.dataset.navTarget] = a; });
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (e) {
        var a = byId[e.target.id];
        if (!a) return;
        if (e.isIntersecting) {
          links.forEach(function (x) { x.classList.remove('is-active'); });
          a.classList.add('is-active');
        }
      });
    }, { rootMargin: '-40% 0px -55% 0px' });
    Object.keys(byId).forEach(function (id) {
      var el = document.getElementById(id);
      if (el) io.observe(el);
    });
  }
})();
