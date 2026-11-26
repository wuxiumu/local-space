// 首页：地址跳转 / 复制 / 分享 / 二维码
(function () {
  let SITE_URL = '';

  const toast = document.getElementById('toast');
  let toastTimer = null;
  function showToast(msg) {
    toast.textContent = msg;
    toast.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => toast.classList.remove('show'), 1800);
  }

  function copyText(text) {
    if (navigator.clipboard) {
      navigator.clipboard.writeText(text).then(
        () => showToast('已复制：' + text),
        () => fallbackCopy(text)
      );
    } else {
      fallbackCopy(text);
    }
  }
  function fallbackCopy(text) {
    const ta = document.createElement('textarea');
    ta.value = text;
    ta.style.position = 'fixed';
    ta.style.opacity = '0';
    document.body.appendChild(ta);
    ta.select();
    try {
      document.execCommand('copy');
      showToast('已复制：' + text);
    } catch (e) {
      showToast('复制失败，请手动选择');
    }
    document.body.removeChild(ta);
  }

  function bindIp(info) {
    SITE_URL = info.url || location.origin + '/';
    const link = document.getElementById('siteUrl');
    link.textContent = SITE_URL;
    link.href = SITE_URL;
    document.getElementById('qrCap').textContent = SITE_URL;
    document.getElementById('smbUrl').textContent = 'smb://' + (info.ip || '') + '/Sites';
  }

  document.addEventListener('DOMContentLoaded', async () => {
    try {
      bindIp(await API.ipInfo());
    } catch (e) {
      bindIp({ url: location.origin + '/', ip: '' });
    }

    document.getElementById('btnCopy').addEventListener('click', () => copyText(SITE_URL));

    document.getElementById('btnShare').addEventListener('click', () => {
      if (navigator.share) {
        navigator.share({ title: document.title, url: SITE_URL }).catch(() => {});
      } else {
        copyText(SITE_URL);
        showToast('此设备不支持系统分享，已改为复制链接');
      }
    });

    let qrReady = false;
    document.getElementById('btnQr').addEventListener('click', () => {
      const box = document.getElementById('qrBox');
      if (box.style.display === 'block') { box.style.display = 'none'; return; }
      if (!qrReady) {
        if (typeof QRCode !== 'function') { showToast('二维码插件加载失败（CDN 不可用）'); return; }
        new QRCode(document.getElementById('qrcode'), {
          text: SITE_URL,
          width: 160,
          height: 160,
          colorDark: '#1f2933',
          colorLight: '#ffffff',
          correctLevel: QRCode.CorrectLevel.M,
        });
        qrReady = true;
      }
      box.style.display = 'block';
    });
  });
})();
