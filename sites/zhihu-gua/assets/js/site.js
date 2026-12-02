// 知乎吃瓜档案交互：吸顶版块标签切换 / 点瓜弹窗速看 / 点赞与留言 / 导航高亮
(function () {
  'use strict';

  /* ---------- 小工具 ---------- */
  var toastEl = null, toastTimer = null;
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
  function el(tag, cls, text) {
    var n = document.createElement(tag);
    if (cls) n.className = cls;
    if (text != null) n.textContent = text;
    return n;
  }

  /* ---------- 吸顶版块标签 + 面板切换 + 弹窗速看 ---------- */
  var root = document.querySelector('.gua-topics');
  if (root) {
    var searchInput = document.getElementById('guaSearch');
    var search = searchInput.closest('[role="search"]');
    var searchList = document.getElementById(searchInput.getAttribute('aria-controls'));
    var searchStatus = search.querySelector('[role="status"]');
    function normalize(text) {
      return text.normalize('NFKC').toLowerCase();
    }
    var searchIndex = Array.from(root.querySelectorAll('.gua-item'), function (item) {
      return {
        title: item.dataset.melonTitle,
        topic: item.dataset.melonTopic,
        href: item.dataset.detail,
        text: normalize(item.dataset.melonTitle + ' ' + item.dataset.melonTopic)
      };
    });
    searchInput.addEventListener('input', function () {
      var query = normalize(searchInput.value).trim();
      searchList.hidden = !query;
      searchList.replaceChildren();
      searchStatus.textContent = '';
      if (!query) return;
      var terms = query.split(/\s+/);
      var matches = searchIndex.filter(function (item) {
        return terms.every(function (term) { return item.text.includes(term); });
      });
      var shown = matches.slice(0, 12);
      searchStatus.textContent = matches.length
        ? '找到 ' + matches.length + ' 道问题' + (matches.length > shown.length ? '，显示前 ' + shown.length + ' 道' : '')
        : '没有找到匹配的问题';
      shown.forEach(function (item) {
        var result = el('li');
        var link = el('a', '', item.title);
        link.href = item.href;
        result.append(link, el('small', 'gua-search-topic', item.topic));
        searchList.appendChild(result);
      });
    });
    search.hidden = false;

    var tabbar = root.querySelector('.gua-tabbar');
    var tabs = Array.prototype.slice.call(root.querySelectorAll('.gua-tab'));
    var panels = {};
    root.querySelectorAll('.gua-panel').forEach(function (p) { panels[p.dataset.guaPanel] = p; });

    function tabbarOffsetY() {
      // root 保持在文档原位，吸顶后的标签条不能用于计算原始位置。
      var stickyTop = parseFloat(getComputedStyle(tabbar).top) || 0;
      return Math.max(0, root.getBoundingClientRect().top + window.scrollY - stickyTop);
    }
    function activate(id) {
      if (!Object.hasOwn(panels, id)) return;
      var activeTab = null;
      tabs.forEach(function (t) {
        var on = t.dataset.guaTab === id;
        if (on) activeTab = t;
        t.classList.toggle('is-active', on);
        t.setAttribute('aria-selected', String(on));
        t.tabIndex = on ? 0 : -1;
      });
      Object.keys(panels).forEach(function (k) { panels[k].classList.toggle('is-active', k === id); });
      if (activeTab) {
        var row = tabbar.getBoundingClientRect();
        var current = activeTab.getBoundingClientRect();
        if (current.left < row.left) tabbar.scrollLeft += current.left - row.left;
        if (current.right > row.right) tabbar.scrollLeft += current.right - row.right;
      }
    }
    function selectTab(tab) {
      activate(tab.dataset.guaTab);
      try { history.replaceState(null, '', tab.hash); } catch (e) { /* 忽略 */ }
      var offset = tabbarOffsetY();
      if (window.scrollY > offset + 8) {
        var behavior = matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth';
        window.scrollTo({ top: offset, behavior: behavior });
      }
    }
    function tabFromHash() {
      var match = /^#(?:gp|tab)-(.+)$/.exec(location.hash);
      return match && tabs.find(function (t) { return t.dataset.guaTab === match[1]; });
    }
    tabbar.setAttribute('role', 'tablist');
    tabs.forEach(function (tab) {
      var panel = panels[tab.dataset.guaTab];
      tab.setAttribute('role', 'tab');
      tab.setAttribute('aria-controls', panel.id);
      panel.setAttribute('role', 'tabpanel');
      panel.setAttribute('aria-labelledby', tab.id);
    });
    var initialTab = tabFromHash();
    root.classList.add('gua-enhanced');
    activate((initialTab || tabs[0]).dataset.guaTab);
    if (initialTab) {
      window.addEventListener('load', function () {
        requestAnimationFrame(function () {
          if (tabFromHash() !== initialTab) return;
          activate(initialTab.dataset.guaTab);
          window.scrollTo({ top: tabbarOffsetY(), behavior: 'instant' });
        });
      }, { once: true });
    }

    tabbar.addEventListener('click', function (e) {
      var tab = e.target.closest('.gua-tab');
      if (!tab || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
      e.preventDefault();
      selectTab(tab);
    });
    tabbar.addEventListener('keydown', function (e) {
      var index = tabs.indexOf(e.target);
      if (index === -1) return;
      switch (e.key) {
        case 'ArrowLeft': index = (index + tabs.length - 1) % tabs.length; break;
        case 'ArrowRight': index = (index + 1) % tabs.length; break;
        case 'Home': index = 0; break;
        case 'End': index = tabs.length - 1; break;
        case ' ': break;
        default: return;
      }
      e.preventDefault();
      tabs[index].focus({ preventScroll: true });
      selectTab(tabs[index]);
    });
    window.addEventListener('hashchange', function () {
      var tab = tabFromHash();
      if (!tab) return;
      activate(tab.dataset.guaTab);
      window.scrollTo({ top: tabbarOffsetY(), behavior: 'instant' });
    });

    /* ----- 点瓜弹窗速看 ----- */
    var dlg = document.getElementById('guaModal');
    root.querySelectorAll('.gua-q-link').forEach(function (link) {
      link.setAttribute('aria-haspopup', 'dialog');
      link.setAttribute('aria-controls', dlg.id);
    });
    var api = root.dataset.melonApi || '';
    var body = dlg.querySelector('.gua-modal-body');
    var titleEl = dlg.querySelector('#guaModalTitle');
    var topicEl = dlg.querySelector('#guaModalTopic');
    var detailLink = dlg.querySelector('.gua-modal-detail');
    var zhihuLink = dlg.querySelector('.gua-modal-zhihu');
    var seq = 0;

    function render(j) {
      body.textContent = '';
      if (j.interpret && j.interpret.length) {
        var secA = el('section', 'gua-m-angles');
        secA.appendChild(el('h4', '', '本站解读'));
        j.interpret.forEach(function (a) {
          var row = el('div', 'gua-m-angle');
          row.appendChild(el('b', '', a.k));
          row.appendChild(el('span', '', a.v));
          secA.appendChild(row);
        });
        body.appendChild(secA);
      }
      if (j.answers && j.answers.length) {
        var sec = el('section', 'gua-m-ans');
        sec.appendChild(el('h4', '', '热答摘录 · 本站共收录 ' + j.total + ' 条'));
        j.answers.forEach(function (a, i) {
          var art = el('article', 'gua-m-item');
          var head = el('div', 'gua-m-head');
          head.appendChild(el('span', 'gua-m-no', String(i + 1)));
          head.appendChild(el('b', '', a.author || '匿名'));
          head.appendChild(el('small', '', '高赞 ' + a.votes + (a.comments ? ' · ' + a.comments + ' 评论' : '')));
          art.appendChild(head);
          art.appendChild(el('p', '', a.text + '…'));
          sec.appendChild(art);
        });
        body.appendChild(sec);
      }
      if (!(j.answers && j.answers.length) && !(j.interpret && j.interpret.length)) {
        body.appendChild(el('p', '', '没有收录可速看的内容，可前往详情页或知乎原帖。'));
      }
    }
    function openMelon(item) {
      var qid = item.dataset.melon;
      titleEl.textContent = item.dataset.melonTitle || '';
      topicEl.textContent = item.dataset.melonTopic || '';
      detailLink.href = item.dataset.detail || '#';
      zhihuLink.href = item.dataset.melonUrl || '#';
      body.textContent = '';
      body.appendChild(el('p', 'gua-loading', '正在加载摘录…'));
      var token = ++seq;
      if (!dlg.open) dlg.showModal();
      getJSON(api + (api.indexOf('?') >= 0 ? '&' : '?') + 'q=' + encodeURIComponent(qid))
        .then(function (j) {
          if (token !== seq || !dlg.open) return;
          if (!j.ok) { body.textContent = ''; body.appendChild(el('p', '', j.msg || '暂时无法加载摘录。')); return; }
          render(j);
        })
        .catch(function () {
          if (token !== seq || !dlg.open) return;
          body.textContent = '';
          body.appendChild(el('p', '', '暂时无法加载摘录，请打开详情页。'));
        });
    }
    root.addEventListener('click', function (e) {
      var item = e.target.closest('.gua-item');
      if (!item) return;
      if (e.target.closest('.gua-ext')) return; // 知乎原帖照常直出
      var link = e.target.closest('.gua-q-link');
      if (link && (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0)) return; // 中键/修饰键走浏览器默认（新标签开详情页）
      e.preventDefault();
      openMelon(item);
    });
    dlg.addEventListener('click', function (e) {
      var r = dlg.getBoundingClientRect();
      var inside = e.clientX >= r.left && e.clientX <= r.right && e.clientY >= r.top && e.clientY <= r.bottom;
      if (e.target === dlg && !inside) dlg.close();
    });
    dlg.querySelector('.gua-modal-x').addEventListener('click', function () { dlg.close(); });
  }

  /* ---------- 点赞与留言 ---------- */
  document.querySelectorAll('[data-feedback]').forEach(function (box) {
    var likeUrl = box.dataset.likeUrl;
    var fbUrl = box.dataset.feedbackUrl;
    var likeBtn = box.querySelector('[data-like]');
    var likeCount = box.querySelector('[data-like-count]');
    var form = box.querySelector('[data-feedback-form]');
    var msg = box.querySelector('[data-feedback-msg]');
    var list = box.querySelector('[data-feedback-list]');
    var likedKey = 'proto:' + location.pathname + ':liked';
    var liked = false;
    try { liked = localStorage.getItem(likedKey) === '1'; } catch (e) { liked = false; }

    function renderList(items) {
      list.textContent = '';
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
        .catch(function (err) { toast(err.message); likeBtn.disabled = false; });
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
      var node = document.getElementById(id);
      if (node) io.observe(node);
    });
  }
})();
