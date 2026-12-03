// 首页宿主引导：加载通用配置 + 挂载已启用插件 + 绑定顶部固定搜索导航栏与二维码弹窗
(function () {
  const $ = (id) => document.getElementById(id);
  const host = window.SpaceHost;

  const state = {
    siteUrl: location.origin + '/',
    qrReady: false,
  };

  function applySiteConfig(cfg) {
    if (!cfg) return;
    const title = cfg.site_title || 'Local Space';
    document.title = title;
    $('brandTitle').textContent = title;
    $('brandMark').textContent = cfg.brand_mark || 'LS';
    if (cfg.footer_note) $('footerNote').textContent = cfg.footer_note;
  }

  function renderFilterOptions(meta) {
    const tabs = $('categoryTabs');
    const cats = meta.categories || [];
    const totalAll = meta.total_all ?? 0;

    tabs.innerHTML = [
      `<button class="cat-tab is-active" type="button" data-category="all">全部 <em>${totalAll}</em></button>`,
      ...cats.map((c) => (
        `<button class="cat-tab" type="button" data-category="${host.esc(c.name)}">${host.esc(c.name)} <em>${c.count}</em></button>`
      )),
    ].join('');

    const typeSel = $('typeSelect');
    const types = meta.types || [];
    typeSel.innerHTML = '<option value="all">全部类型</option>' + types.map((t) => (
      `<option value="${host.esc(t.key)}">${host.esc(t.label)} (${t.count})</option>`
    )).join('');

    if (meta.default_sort && $('sortSelect')) {
      $('sortSelect').value = meta.default_sort;
    }
  }

  function scrollToFeedIfFar() {
    const feed = document.getElementById('contentFeed');
    const nav = $('stickyNav');
    if (!feed) return;
    const navH = nav ? nav.offsetHeight : 100;
    const top = feed.getBoundingClientRect().top + window.scrollY - navH - 12;
    if (window.scrollY > top + 80) {
      window.scrollTo({ top: Math.max(0, top), behavior: 'smooth' });
    }
  }

  function openQrModal() {
    const modal = $('qrModal');
    if (!modal) return;
    if (!state.qrReady) {
      if (typeof window.QRCode !== 'function') {
        host.toast('二维码组件加载失败');
        return;
      }
      $('qrcode').innerHTML = '';
      new window.QRCode($('qrcode'), {
        text: state.siteUrl,
        width: 196,
        height: 196,
        colorDark: '#0f172a',
        colorLight: '#ffffff',
        correctLevel: window.QRCode.CorrectLevel.M,
      });
      state.qrReady = true;
    }
    $('qrCap').textContent = state.siteUrl;
    modal.hidden = false;
  }

  function closeQrModal() {
    const modal = $('qrModal');
    if (modal) modal.hidden = true;
  }

  document.addEventListener('DOMContentLoaded', async () => {
    // 监听插件发回的事件
    host.on('system:updated', (d) => {
      const net = (d && d.network) || {};
      const nextUrl = net.url || location.origin + '/';
      if (nextUrl !== state.siteUrl) {
        state.siteUrl = nextUrl;
        state.qrReady = false;
      }
      $('navStatusText').textContent = `${net.ip || location.hostname} · 端口 ${net.port || 80} · 在线`;
    });

    host.on('catalog:filters', (meta) => renderFilterOptions(meta));

    host.on('catalog:count', ({ total, q }) => {
      const sc = $('searchCount');
      $('btnClearSearch').hidden = !q;
      if (q) {
        sc.textContent = total + ' 条';
        sc.hidden = false;
      } else {
        sc.hidden = true;
      }
    });

    host.on('nav:reset', () => {
      $('searchInput').value = '';
      $('typeSelect').value = 'all';
      document.querySelectorAll('#categoryTabs .cat-tab').forEach((b) => {
        b.classList.toggle('is-active', b.dataset.category === 'all');
      });
      host.emit('nav:filter', { q: '', category: 'all', type: 'all' });
    });

    // 拉取启用插件包并按插槽挂载
    try {
      const bundle = await window.API.pluginBundle();
      if (bundle && bundle.ok) {
        applySiteConfig(bundle.config);
        await host.mountBundle(bundle);
      }
    } catch (e) {
      host.toast('加载首页插件包失败');
    }

    // 如果系统监控插件被禁用，仍通过 /api/ip.php 更新顶栏地址
    setTimeout(async () => {
      if ($('navStatusText').textContent === '正在连接服务…') {
        try {
          const ip = await window.API.ipInfo();
          state.siteUrl = ip.url || location.origin + '/';
          $('navStatusText').textContent = `${ip.ip || location.hostname} · 在线`;
        } catch (_) {
          $('navStatusText').textContent = location.host + ' · 在线';
        }
      }
    }, 1500);

    // 固定搜索导航交互
    let searchTimer = null;
    const searchInput = $('searchInput');
    searchInput.addEventListener('input', () => {
      clearTimeout(searchTimer);
      searchTimer = setTimeout(() => {
        host.emit('nav:filter', { q: searchInput.value.trim() });
        scrollToFeedIfFar();
      }, 200);
    });

    $('btnClearSearch').addEventListener('click', () => {
      searchInput.value = '';
      host.emit('nav:filter', { q: '' });
      searchInput.focus();
    });

    $('categoryTabs').addEventListener('click', (e) => {
      const btn = e.target.closest('.cat-tab');
      if (!btn) return;
      const cat = btn.dataset.category || 'all';
      document.querySelectorAll('#categoryTabs .cat-tab').forEach((b) => {
        b.classList.toggle('is-active', b === btn);
      });
      host.emit('nav:filter', { category: cat });
      scrollToFeedIfFar();
    });

    $('typeSelect').addEventListener('change', (e) => {
      host.emit('nav:filter', { type: e.target.value || 'all' });
      scrollToFeedIfFar();
    });

    $('sortSelect').addEventListener('change', (e) => {
      host.emit('nav:filter', { sort: e.target.value || 'created' });
    });

    // 快捷键 `/` 与 `Escape`
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') {
        if (!$('qrModal').hidden) { closeQrModal(); return; }
        if (document.activeElement === searchInput && searchInput.value) {
          searchInput.value = '';
          host.emit('nav:filter', { q: '' });
        }
        return;
      }
      if (e.key === '/' && !e.metaKey && !e.ctrlKey && !e.altKey) {
        const tag = ((document.activeElement && document.activeElement.tagName) || '').toLowerCase();
        if (tag !== 'input' && tag !== 'textarea' && tag !== 'select') {
          e.preventDefault();
          searchInput.focus();
          searchInput.select();
        }
      }
    });

    // 工具栏按钮
    $('btnSlotMarkers').addEventListener('click', () => host.toggleSlotMarkers());
    $('btnCopy').addEventListener('click', () => host.copy(state.siteUrl, '已复制访问地址'));
    $('btnQr').addEventListener('click', openQrModal);
    $('btnCloseQr').addEventListener('click', closeQrModal);
    $('btnQrDone').addEventListener('click', closeQrModal);
    $('btnQrCopy').addEventListener('click', () => host.copy(state.siteUrl, '已复制访问地址'));
    $('btnQrShare').addEventListener('click', () => {
      if (navigator.share) {
        navigator.share({ title: document.title, url: state.siteUrl }).catch(() => {});
      } else {
        host.copy(state.siteUrl, '当前设备不支持系统分享，已复制链接');
      }
    });
    $('qrModal').addEventListener('click', (e) => {
      if (e.target === $('qrModal')) closeQrModal();
    });

    // 返回顶部
    const backTop = $('btnBackTop');
    window.addEventListener('scroll', () => {
      backTop.hidden = window.scrollY < 460;
    }, { passive: true });
    backTop.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));
  });
})();
