(function () {
  const FALLBACK_GRADIENTS = [
    'linear-gradient(135deg, #1d4ed8 0%, #0284c7 100%)',
    'linear-gradient(135deg, #0f766e 0%, #059669 100%)',
    'linear-gradient(135deg, #6d28d9 0%, #2563eb 100%)',
    'linear-gradient(135deg, #be185d 0%, #ea580c 100%)',
    'linear-gradient(135deg, #1e293b 0%, #334155 100%)',
    'linear-gradient(135deg, #0369a1 0%, #4f46e5 100%)',
  ];

  function hashIdx(str, mod) {
    let h = 0;
    for (let i = 0; i < str.length; i++) h = ((h << 5) - h + str.charCodeAt(i)) | 0;
    return Math.abs(h) % mod;
  }

  window.SpaceHost.registerPlugin('site-catalog', {
    mount(ctx) {
      const { root, config, siteConfig, host } = ctx;
      const q = (name) => root.querySelector('[data-sc="' + name + '"]');
      const esc = host.esc;

      const pageSize = Math.max(4, Number(config.page_size ?? siteConfig.page_size ?? 12));
      const defaultCols = String(config.default_cols ?? siteConfig.default_grid_cols ?? 4);
      const showUpdatedBadge = config.show_updated_badge !== false;

      if (config.title && q('sectionTitle')) {
        q('sectionTitle').textContent = config.title;
      }

      const st = {
        q: '',
        category: 'all',
        type: 'all',
        sort: config.default_sort || 'created',
        offset: 0,
        total: 0,
        totalAll: 0,
        loadedCount: 0,
        hasMore: false,
        loading: false,
        seq: 0,
        filtersEmitted: false,
      };

      function buildFallbackCover(item) {
        const bg = FALLBACK_GRADIENTS[hashIdx(item.id || item.title, FALLBACK_GRADIENTS.length)];
        const glyph = (item.title || item.id || 'S').trim().charAt(0).toUpperCase();
        return `
          <div class="sc-cover-fallback" style="background:${bg}" data-glyph="${esc(glyph)}">
            <span>${esc(item.category || item.type_label || '原型站')}</span>
            <strong>${esc(item.title)}</strong>
          </div>`;
      }

      function createCardElement(item) {
        const a = document.createElement('a');
        a.className = 'sc-card';
        a.href = item.url;

        const typeCls = item.type ? ' is-' + item.type.replace(/[^a-z0-9_-]/gi, '') : '';
        const coverInner = item.cover
          ? `<img src="${esc(item.cover)}" alt="${esc(item.title)}" loading="lazy" decoding="async">`
          : buildFallbackCover(item);

        const createdText = item.created || item.updated || '--';
        const showUpd = showUpdatedBadge && item.updated && item.created && item.updated !== item.created;
        const authorText = item.author || item.author_handle || ('/' + item.id);

        a.innerHTML = `
          <div class="sc-cover">
            ${coverInner}
            <span class="sc-badge${typeCls}">${esc(item.type_label || '原型站')}</span>
            <span class="sc-ver">v${esc(item.version || '0.1.0')}</span>
          </div>
          <div class="sc-body">
            <div class="sc-kicker-row">
              <span class="sc-cat">${esc(item.category || '精选专题')}</span>
              <span class="sc-times" title="创建时间：${esc(createdText)}${item.updated ? ' · 最近更新：' + esc(item.updated) : ''}">
                <span class="sc-created">创建 ${esc(createdText)}</span>
                ${showUpd ? `<span class="sc-updated-tag">· 更 ${esc(item.updated.slice(5))}</span>` : ''}
              </span>
            </div>
            <h3 class="sc-title">${esc(item.title)}</h3>
            <p class="sc-desc">${esc(item.desc || '点击进入浏览完整交互内容。')}</p>
            <div class="sc-foot">
              <span class="sc-author">${esc(authorText)}</span>
              <span class="sc-go">进入浏览 →</span>
            </div>
          </div>`;

        const img = a.querySelector('.sc-cover img');
        if (img) {
          img.addEventListener('error', () => {
            const cover = a.querySelector('.sc-cover');
            if (!cover) return;
            img.remove();
            cover.insertAdjacentHTML('afterbegin', buildFallbackCover(item));
          }, { once: true });
        }
        return a;
      }

      function renderSkeletons(count) {
        const grid = q('cardsGrid');
        const frag = document.createDocumentFragment();
        for (let i = 0; i < count; i++) {
          const el = document.createElement('div');
          el.className = 'sc-skeleton';
          el.innerHTML = `
            <div class="sc-sk-cover"></div>
            <div class="sc-sk-body">
              <div class="sc-sk-line w-40"></div>
              <div class="sc-sk-line w-85"></div>
              <div class="sc-sk-line w-100"></div>
            </div>`;
          frag.appendChild(el);
        }
        grid.innerHTML = '';
        grid.appendChild(frag);
      }

      function updateChrome() {
        const hasFilter = st.q !== '' || st.category !== 'all' || st.type !== 'all';
        q('btnResetFilters').hidden = !hasFilter;

        const parts = [];
        if (st.category !== 'all') parts.push(`分类「${st.category}」`);
        if (st.type !== 'all') parts.push(`类型「${st.type}」`);
        if (st.q !== '') parts.push(`关键词「${st.q}」`);

        if (st.total === 0) {
          q('feedSummary').textContent = parts.length ? `${parts.join(' · ')} · 暂无匹配结果` : '暂无原型站点';
        } else {
          const scope = parts.length ? parts.join(' · ') + ' · ' : '全站收录 · ';
          q('feedSummary').textContent = `${scope}已展示 ${st.loadedCount} / ${st.total} 个图文站点`;
        }

        q('emptyState').hidden = st.total > 0 || st.loading;
        q('loadingMore').hidden = !st.loading;
        q('btnLoadMore').hidden = st.loading || !st.hasMore;

        const endEl = q('feedEnd');
        if (!st.loading && !st.hasMore && st.total > 0) {
          endEl.textContent = `— 已加载全部 ${st.total} 个图文站点 —`;
          endEl.hidden = false;
        } else {
          endEl.hidden = true;
        }

        host.emit('catalog:count', { total: st.total, loaded: st.loadedCount, q: st.q });
      }

      async function loadPage(reset) {
        if (reset) {
          st.offset = 0;
          st.loadedCount = 0;
          st.hasMore = false;
          st.loading = true;
          renderSkeletons(8);
          updateChrome();
        } else {
          if (st.loading || !st.hasMore) return;
          st.loading = true;
          updateChrome();
        }

        const seq = ++st.seq;
        try {
          const data = await window.API.pluginCall('site-catalog', 'list', {
            q: st.q,
            category: st.category === 'all' ? '' : st.category,
            type: st.type === 'all' ? '' : st.type,
            sort: st.sort,
            offset: st.offset,
            limit: pageSize,
          });
          if (seq !== st.seq) return;

          if (!st.filtersEmitted) {
            st.filtersEmitted = true;
            host.emit('catalog:filters', {
              total_all: data.total_all ?? data.total ?? 0,
              categories: data.categories || [],
              types: data.types || [],
              default_sort: st.sort,
            });
            host.emit('catalog:meta', {
              total_all: data.total_all ?? data.total ?? 0,
              categories_count: (data.categories || []).length,
              latest_updated: data.latest_updated || '--',
            });
          }

          const sites = data.sites || [];
          const grid = q('cardsGrid');
          if (reset) grid.innerHTML = '';
          const frag = document.createDocumentFragment();
          sites.forEach((item) => frag.appendChild(createCardElement(item)));
          grid.appendChild(frag);

          st.total = Number(data.total ?? sites.length);
          st.totalAll = Number(data.total_all ?? st.total);
          st.offset = Number(data.next_offset ?? (st.offset + sites.length));
          st.loadedCount += sites.length;
          st.hasMore = Boolean(data.has_more);
        } catch (e) {
          if (seq !== st.seq) return;
          if (reset) q('cardsGrid').innerHTML = '';
          host.toast('图文卡片加载失败，请重试');
        } finally {
          if (seq === st.seq) {
            st.loading = false;
            updateChrome();
            checkAutoFill();
          }
        }
      }

      function checkAutoFill() {
        if (!st.hasMore || st.loading) return;
        const sentinel = q('sentinel');
        if (!sentinel) return;
        if (sentinel.getBoundingClientRect().top < window.innerHeight + 220) {
          loadPage(false);
        }
      }

      // 无限下拉观察器
      let observer = null;
      const sentinel = q('sentinel');
      if (sentinel && typeof IntersectionObserver === 'function') {
        observer = new IntersectionObserver((entries) => {
          if (entries.some((e) => e.isIntersecting) && st.hasMore && !st.loading) {
            loadPage(false);
          }
        }, { rootMargin: '280px 0px' });
        observer.observe(sentinel);
      }

      // 密度列数切换
      const savedCols = localStorage.getItem('space_grid_cols') || defaultCols;
      const applyCols = (cols) => {
        const c = cols === '3' ? '3' : '4';
        q('cardsGrid').dataset.cols = c;
        localStorage.setItem('space_grid_cols', c);
        root.querySelectorAll('[data-sc-cols]').forEach((b) => {
          b.classList.toggle('is-active', b.dataset.scCols === c);
        });
      };
      applyCols(savedCols);
      root.querySelectorAll('[data-sc-cols]').forEach((btn) => {
        btn.addEventListener('click', () => applyCols(btn.dataset.scCols));
      });

      // 监听固定搜索导航栏发出的查询事件
      const offFilter = host.on('nav:filter', (patch) => {
        if (!patch) return;
        let changed = false;
        ['q', 'category', 'type', 'sort'].forEach((k) => {
          if (patch[k] !== undefined && patch[k] !== st[k]) {
            st[k] = patch[k];
            changed = true;
          }
        });
        if (changed) loadPage(true);
      });

      const triggerReset = () => host.emit('nav:reset');
      q('btnResetFilters').addEventListener('click', triggerReset);
      q('btnEmptyReset').addEventListener('click', triggerReset);
      q('btnLoadMore').addEventListener('click', () => loadPage(false));

      loadPage(true);

      return () => {
        if (observer) observer.disconnect();
        if (offFilter) offFilter();
      };
    },
  });
})();
