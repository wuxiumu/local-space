// 首页插件宿主引擎：插槽渲染、样式/脚本动态加载、插件事件总线与 AI 插件位标注模式
(function () {
  const registry = new Map();
  const listeners = new Map();
  const loadedStyles = new Set();
  const loadedScripts = new Set();
  const cleanups = [];
  let toastTimer = null;

  function esc(s) {
    return String(s ?? '').replace(/[&<>"']/g, (c) => ({
      '&': '&amp;',
      '<': '&lt;',
      '>': '&gt;',
      '"': '&quot;',
      "'": '&#39;',
    }[c]));
  }

  function toast(msg) {
    const el = document.getElementById('toast');
    if (!el) return;
    el.textContent = msg;
    el.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => el.classList.remove('show'), 2200);
  }

  function copy(text, label) {
    if (!text) return;
    const tip = (label || '已复制') + '：' + text;
    if (navigator.clipboard) {
      navigator.clipboard.writeText(text).then(
        () => toast(tip),
        () => fallbackCopy(text, tip)
      );
    } else {
      fallbackCopy(text, tip);
    }
  }

  function fallbackCopy(text, tip) {
    const ta = document.createElement('textarea');
    ta.value = text;
    ta.style.position = 'fixed';
    ta.style.opacity = '0';
    document.body.appendChild(ta);
    ta.select();
    try {
      document.execCommand('copy');
      toast(tip);
    } catch (e) {
      toast('复制失败，请手动选择');
    }
    document.body.removeChild(ta);
  }

  function on(event, fn) {
    if (!listeners.has(event)) listeners.set(event, new Set());
    listeners.get(event).add(fn);
    return () => {
      const set = listeners.get(event);
      if (set) set.delete(fn);
    };
  }

  function emit(event, payload) {
    const set = listeners.get(event);
    if (!set) return;
    set.forEach((fn) => {
      try { fn(payload); } catch (err) { console.error('[SpaceHost event error]', event, err); }
    });
  }

  function loadStyleOnce(url) {
    if (!url || loadedStyles.has(url)) return Promise.resolve();
    loadedStyles.add(url);
    return new Promise((resolve) => {
      const link = document.createElement('link');
      link.rel = 'stylesheet';
      link.href = url;
      link.onload = () => resolve();
      link.onerror = () => resolve();
      document.head.appendChild(link);
    });
  }

  function loadScriptOnce(url) {
    if (!url || loadedScripts.has(url)) return Promise.resolve();
    loadedScripts.add(url);
    return new Promise((resolve) => {
      const s = document.createElement('script');
      s.src = url;
      s.async = false;
      s.onload = () => resolve();
      s.onerror = () => resolve();
      document.body.appendChild(s);
    });
  }

  function setSlotMarkers(enabled) {
    document.body.classList.toggle('show-slot-markers', Boolean(enabled));
    localStorage.setItem('space_slot_markers', enabled ? '1' : '0');
    const btn = document.getElementById('btnSlotMarkers');
    if (btn) btn.classList.toggle('is-active', Boolean(enabled));
    emit('host:markers', Boolean(enabled));
  }

  function toggleSlotMarkers() {
    const next = !document.body.classList.contains('show-slot-markers');
    setSlotMarkers(next);
    toast(next ? '已开启「插件位标注」模式（方便定位并复制路径给 AI）' : '已关闭插件位标注');
  }

  function createPluginWrapper(plugin) {
    const wrap = document.createElement('div');
    wrap.className = 'plugin-box';
    wrap.dataset.pluginId = plugin.id;
    wrap.dataset.pluginSlot = plugin.slot;
    wrap.dataset.pluginPath = plugin.path;

    // 插件位标注栏（仅在开启「插件位」模式时显示，便于人工与 AI 快速定位）
    const ribbon = document.createElement('div');
    ribbon.className = 'plugin-marker-bar';
    ribbon.innerHTML = `
      <span class="pm-meta">
        <span class="pm-badge">插件</span>
        <strong>${esc(plugin.name)}</strong>
        <code>${esc(plugin.path)}/</code>
        <span class="pm-slot">插槽: ${esc(plugin.slot)} · 权重: ${esc(plugin.order)}</span>
      </span>
      <span class="pm-actions">
        <button type="button" class="pm-btn" data-pm-copy="${esc(plugin.path)}/">复制路径给AI</button>
        <a class="pm-btn" href="${esc(plugin.assets.download_url)}">下载ZIP</a>
        <a class="pm-btn" href="/admin.html#plugin=${encodeURIComponent(plugin.id)}">后台编辑</a>
      </span>`;

    ribbon.querySelector('[data-pm-copy]').addEventListener('click', (e) => {
      const p = e.currentTarget.getAttribute('data-pm-copy');
      copy(p, '已复制插件路径');
    });

    const mountNode = document.createElement('div');
    mountNode.className = 'plugin-mount';
    mountNode.innerHTML = plugin.view_html || '';

    wrap.appendChild(ribbon);
    wrap.appendChild(mountNode);
    return { wrap, mountNode };
  }

  async function mountBundle(bundle) {
    const siteConfig = bundle.config || {};
    const plugins = bundle.plugins || [];

    // 同步插槽标注状态
    const savedMarker = localStorage.getItem('space_slot_markers');
    const initMarker = savedMarker !== null ? savedMarker === '1' : Boolean(siteConfig.show_slot_markers);
    setSlotMarkers(initMarker);

    // 按 slot 挂载
    for (const plugin of plugins) {
      const slotEl = document.querySelector(`[data-plugin-slot="${CSS.escape(plugin.slot)}"]`)
        || document.querySelector('[data-plugin-slot="main"]');
      if (!slotEl) continue;

      if (plugin.assets && plugin.assets.style_url) {
        await loadStyleOnce(plugin.assets.style_url);
      }

      const { wrap, mountNode } = createPluginWrapper(plugin);
      slotEl.appendChild(wrap);

      if (plugin.assets && plugin.assets.script_url) {
        await loadScriptOnce(plugin.assets.script_url);
      }

      const handler = registry.get(plugin.id);
      if (handler && typeof handler.mount === 'function') {
        try {
          const cleanup = await handler.mount({
            root: mountNode,
            plugin,
            config: plugin.config || {},
            siteConfig,
            host: window.SpaceHost,
          });
          if (typeof cleanup === 'function') cleanups.push(cleanup);
        } catch (err) {
          console.error('[SpaceHost mount error]', plugin.id, err);
        }
      }
    }

    emit('host:mounted', { plugins, siteConfig });
  }

  window.SpaceHost = {
    esc,
    toast,
    copy,
    on,
    emit,
    setSlotMarkers,
    toggleSlotMarkers,
    registerPlugin(id, handler) {
      registry.set(id, handler);
    },
    mountBundle,
  };
})();
