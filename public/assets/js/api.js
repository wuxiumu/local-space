// 统一的前端 API 封装（后端入口：/api/file.php、/api/ip.php）
window.API = {
  async get(action, params = {}) {
    const qs = new URLSearchParams({ action, ...params });
    const res = await fetch('/api/file.php?' + qs.toString());
    return res.json();
  },
  async post(action, params = {}) {
    const res = await fetch('/api/file.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: new URLSearchParams({ action, ...params }).toString(),
    });
    return res.json();
  },
  async upload(dir, file) {
    const fd = new FormData();
    fd.append('action', 'upload');
    fd.append('dir', dir);
    fd.append('uploadfile', file);
    const res = await fetch('/api/file.php', { method: 'POST', body: fd });
    return res.json();
  },
  url(action, params = {}) {
    return '/api/file.php?' + new URLSearchParams({ action, ...params }).toString();
  },
  async ipInfo() {
    const res = await fetch('/api/ip.php');
    return res.json();
  },
};
