// 统一的前端 API 封装（后端入口：/api/file.php、/api/upload.php、/api/ip.php、/api/proto.php、/api/system.php、/api/config.php、/api/plugin.php）
// 每次请求的耗时实时刷新 ⚡ 角标
(function () {
  function tick(start) {
    const ms = Math.round(performance.now() - start);
    const el = document.getElementById('loadBadge');
    if (el) el.textContent = '⚡ ' + ms + 'ms';
    return ms;
  }

  function cleanParams(base, params) {
    const out = { ...base };
    Object.keys(params || {}).forEach((k) => {
      const v = params[k];
      if (v !== undefined && v !== null && v !== '') out[k] = String(v);
    });
    return out;
  }

  window.API = {
    async get(action, params = {}) {
      const t0 = performance.now();
      try {
        const qs = new URLSearchParams(cleanParams({ action }, params));
        const res = await fetch('/api/file.php?' + qs.toString());
        return await res.json();
      } finally { tick(t0); }
    },
    async post(action, params = {}) {
      const t0 = performance.now();
      try {
        const res = await fetch('/api/file.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
          body: new URLSearchParams(cleanParams({ action }, params)).toString(),
        });
        return await res.json();
      } finally { tick(t0); }
    },
    async upload(dir, file) {
      const t0 = performance.now();
      try {
        const fd = new FormData();
        fd.append('action', 'upload');
        fd.append('dir', dir);
        fd.append('uploadfile', file);
        const res = await fetch('/api/file.php', { method: 'POST', body: fd });
        return await res.json();
      } finally { tick(t0); }
    },
    async mergeChunk(params) {
      const t0 = performance.now();
      try {
        const res = await fetch('/api/upload.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
          body: new URLSearchParams(params).toString(),
        });
        return await res.json();
      } finally { tick(t0); }
    },
    url(action, params = {}) {
      return '/api/file.php?' + new URLSearchParams(cleanParams({ action }, params)).toString();
    },
    async ipInfo() {
      const t0 = performance.now();
      try {
        const res = await fetch('/api/ip.php');
        return await res.json();
      } finally { tick(t0); }
    },
    async systemInfo() {
      const t0 = performance.now();
      try {
        const res = await fetch('/api/system.php', { cache: 'no-store' });
        return await res.json();
      } finally { tick(t0); }
    },
    async protoList(params = {}) {
      const t0 = performance.now();
      try {
        const qs = new URLSearchParams(cleanParams({ action: 'list' }, params));
        const res = await fetch('/api/proto.php?' + qs.toString());
        return await res.json();
      } finally { tick(t0); }
    },
    async siteConfig() {
      const t0 = performance.now();
      try {
        const res = await fetch('/api/config.php', { cache: 'no-store' });
        return await res.json();
      } finally { tick(t0); }
    },
    async saveSiteConfig(payload) {
      const t0 = performance.now();
      try {
        const res = await fetch('/api/config.php?action=save', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(payload),
        });
        return await res.json();
      } finally { tick(t0); }
    },
    async pluginList() {
      const t0 = performance.now();
      try {
        const res = await fetch('/api/plugin.php?action=list', { cache: 'no-store' });
        return await res.json();
      } finally { tick(t0); }
    },
    async pluginBundle() {
      const t0 = performance.now();
      try {
        const res = await fetch('/api/plugin.php?action=bundle', { cache: 'no-store' });
        return await res.json();
      } finally { tick(t0); }
    },
    async pluginUpdate(id, patch) {
      const t0 = performance.now();
      try {
        const res = await fetch('/api/plugin.php?action=update', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ id, ...patch }),
        });
        return await res.json();
      } finally { tick(t0); }
    },
    async pluginReadFile(id, file) {
      const t0 = performance.now();
      try {
        const qs = new URLSearchParams({ action: 'read_file', id, file });
        const res = await fetch('/api/plugin.php?' + qs.toString(), { cache: 'no-store' });
        return await res.json();
      } finally { tick(t0); }
    },
    async pluginSaveFile(id, file, content) {
      const t0 = performance.now();
      try {
        const res = await fetch('/api/plugin.php?action=save_file', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ id, file, content }),
        });
        return await res.json();
      } finally { tick(t0); }
    },
    async pluginCall(id, op = 'default', params = {}) {
      const t0 = performance.now();
      try {
        const qs = new URLSearchParams(cleanParams({ action: 'call', id, op }, params));
        const res = await fetch('/api/plugin.php?' + qs.toString(), { cache: 'no-store' });
        return await res.json();
      } finally { tick(t0); }
    },
    async pluginPost(id, op = 'default', payload = {}) {
      const t0 = performance.now();
      try {
        const qs = new URLSearchParams({ action: 'call', id, op });
        const res = await fetch('/api/plugin.php?' + qs.toString(), {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(payload || {}),
        });
        return await res.json();
      } finally { tick(t0); }
    },
  };

  window.addEventListener('load', () => {
    setTimeout(() => {
      const el = document.getElementById('loadBadge');
      if (el && (el.textContent === '⚡ …' || el.textContent === '')) {
        el.textContent = '⚡ 页面 ' + Math.round(performance.now()) + 'ms';
      }
    }, 0);
  });
})();
