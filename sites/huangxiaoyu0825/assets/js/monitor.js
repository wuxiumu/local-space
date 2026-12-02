// 数据监控页：每 30 秒轮询 api/status，签名变化 = 有新同步批次进页面
// 签名含义见 api/status.php：最新帖 id + posts.jsonl 行数 + 文件 mtime
(function () {
  'use strict';
  var box = document.querySelector('[data-status]');
  if (!box) return;

  var url = box.dataset.api;
  var banner = document.getElementById('liveBanner');
  var timeEl = document.getElementById('pollTime');
  var baseline = null;
  var stored = null;
  try { stored = localStorage.getItem('hx0825_sig'); } catch (e) {}

  function showBanner(j) {
    if (!banner) return;
    var s = banner.querySelector('[data-live-synced]');
    if (s) s.textContent = j.synced_at + '，共 ' + j.collected_count + ' 条';
    banner.hidden = false;
    banner.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
  }

  function check() {
    fetch(url, { headers: { Accept: 'application/json' } })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        if (!j.ok) throw new Error(j.msg || '接口异常');
        if (timeEl) timeEl.textContent = new Date().toLocaleTimeString();
        if (baseline === null) {
          // 首次：若本地记住了上次的签名且已变化，说明刷新前就有新数据
          if (stored && stored !== j.signature) showBanner(j);
          baseline = j.signature;
        } else if (j.signature !== baseline) {
          baseline = j.signature;
          showBanner(j);
        }
        try { localStorage.setItem('hx0825_sig', j.signature); } catch (e) {}
      })
      .catch(function () { if (timeEl) timeEl.textContent = '检查失败，稍后重试'; });
  }

  var rb = document.querySelector('[data-reload]');
  if (rb) rb.addEventListener('click', function () { location.reload(); });

  check();
  setInterval(check, 30000);
})();
