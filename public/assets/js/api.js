// 统一的前端 API 封装（后端入口：/api/file.php、/api/upload.php、/api/ip.php、/api/proto.php）
// 每次请求的耗时实时刷新右上角 ⚡ 角标
(function () {
  function tick(start) {
    const ms = Math.round(performance.now() - start);
    const el = document.getElementById('loadBadge');
    if (el) el.textContent = '⚡ ' + ms + 'ms';
    return ms;
  }

  window.API = {
    async get(action, params = {}) {
      const t0 = performance.now();
      try {
        const qs = new URLSearchParams({ action, ...params });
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
          body: new URLSearchParams({ action, ...params }).toString(),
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
      return '/api/file.php?' + new URLSearchParams({ action, ...params }).toString();
    },
    async ipInfo() {
      const t0 = performance.now();
      try {
        const res = await fetch('/api/ip.php');
        return await res.json();
      } finally { tick(t0); }
    },
    async protoList() {
      const t0 = performance.now();
      try {
        const res = await fetch('/api/proto.php?action=list');
        return await res.json();
      } finally { tick(t0); }
    },
  };

  // 页面整体加载耗时
  window.addEventListener('load', () => {
    setTimeout(() => {
      const el = document.getElementById('loadBadge');
      if (el && (el.textContent === '⚡ …' || el.textContent === '')) {
        el.textContent = '⚡ 页面 ' + Math.round(performance.now()) + 'ms';
      }
    }, 0);
  });
})();
