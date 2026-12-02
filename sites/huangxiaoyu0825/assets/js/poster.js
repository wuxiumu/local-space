// 帖文详情：一键生成分享海报（正文摘录 + 互动数据 + 本页二维码），PNG 下载
// 依赖 assets/js/vendor/qrcode.min.js（本地化，无 CDN）
(function () {
  'use strict';
  var btn = document.getElementById('posterBtn');
  var modal = document.getElementById('posterModal');
  if (!btn || !modal || typeof QRCode === 'undefined') return;

  var preview = document.getElementById('posterPreview');
  var download = document.getElementById('posterDownload');
  var close = modal.querySelector('.poster-close');
  var W = 750, H = 1040, SCALE = 2;

  function $(sel) { return document.querySelector(sel); }
  function txt(sel, dft) { var e = $(sel); return e ? e.textContent.trim() : (dft || ''); }

  function roundRect(ctx, x, y, w, h, r) {
    ctx.beginPath();
    ctx.moveTo(x + r, y);
    ctx.arcTo(x + w, y, x + w, y + h, r);
    ctx.arcTo(x + w, y + h, x, y + h, r);
    ctx.arcTo(x, y + h, x, y, r);
    ctx.arcTo(x, y, x + w, y, r);
    ctx.closePath();
  }

  // CJK/英文混排逐字测量换行
  function wrapLines(ctx, text, maxW) {
    var lines = [];
    String(text).split('\n').forEach(function (para) {
      var line = '';
      for (var i = 0; i < para.length; i++) {
        var ch = para[i];
        if (ch === ' ' && line === '') continue;
        var test = line + ch;
        if (ctx.measureText(test).width > maxW && line !== '') {
          // 英文单词尽量不拆：断点回退到最后一个空格
          var sp = line.lastIndexOf(' ');
          if (sp > 0 && line.length - sp <= 14 && /[A-Za-z0-9]/.test(ch)) { lines.push(line.slice(0, sp)); line = line.slice(sp + 1) + ch; }
          else { lines.push(line); line = ch; }
        } else line = test;
      }
      lines.push(line);
      lines.push('');   // 段间空行
    });
    return lines;
  }

  function makeQr(url) {
    var holder = document.createElement('div');
    holder.style.cssText = 'position:fixed;left:-9999px;top:0';
    document.body.appendChild(holder);
    new QRCode(holder, { text: url, width: 208, height: 208, correctLevel: QRCode.CorrectLevel.M });
    return new Promise(function (resolve) {
      function grab() {
        var el = holder.querySelector('canvas') || holder.querySelector('img');
        if (el) resolve(el);
        else setTimeout(grab, 50);
      }
      grab();
    });
  }

  function build() {
    var body = txt('.post-body');
    var metrics = txt('.post-metrics').replace(/\s+/g, ' ');
    var date = txt('.post-meta time');
    var id = (location.search.match(/[?&]id=(\d+)/) || [])[1] || '';
    var url = location.href.split('#')[0];

    return makeQr(url).then(function (qr) {
      var canvas = document.createElement('canvas');
      canvas.width = W * SCALE; canvas.height = H * SCALE;
      var ctx = canvas.getContext('2d');
      ctx.scale(SCALE, SCALE);

      // 背景
      var bg = ctx.createLinearGradient(0, 0, W, H);
      bg.addColorStop(0, '#101a2c'); bg.addColorStop(1, '#1c2f4d');
      ctx.fillStyle = bg; ctx.fillRect(0, 0, W, H);

      // 顶部账号行
      var avatar = $('#posterAvatar') || $('.brand-avatar');
      var ax = 44, ay = 40, ar = 26;
      ctx.save();
      ctx.beginPath(); ctx.arc(ax + ar, ay + ar, ar, 0, Math.PI * 2); ctx.clip();
      ctx.fillStyle = '#fff'; ctx.fillRect(ax, ay, ar * 2, ar * 2);
      if (avatar && avatar.complete && avatar.naturalWidth) ctx.drawImage(avatar, ax, ay, ar * 2, ar * 2);
      ctx.restore();
      ctx.beginPath(); ctx.arc(ax + ar, ay + ar, ar + 2, 0, Math.PI * 2);
      ctx.strokeStyle = 'rgba(255,255,255,.35)'; ctx.lineWidth = 2; ctx.stroke();

      ctx.fillStyle = '#ffffff';
      ctx.font = '600 28px -apple-system, "PingFang SC", sans-serif';
      ctx.fillText('黄小鱼｜生财有术', ax + ar * 2 + 18, ay + 24);
      ctx.fillStyle = '#9db2cc';
      ctx.font = '20px -apple-system, "PingFang SC", sans-serif';
      ctx.fillText('@huangxiaoyu0825 · ' + date, ax + ar * 2 + 18, ay + 52);

      // 正文白卡
      var cx = 36, cy = 118, cw = W - 72, chH = H - 118 - 250;
      ctx.fillStyle = '#ffffff';
      roundRect(ctx, cx, cy, cw, chH, 22); ctx.fill();

      ctx.font = '26px -apple-system, "PingFang SC", sans-serif';
      var lines = wrapLines(ctx, body, cw - 64);
      var lh = 42, maxLines = Math.floor((chH - 150 - 60) / lh);
      var ty = cy + 52, drawn = 0, truncated = false;
      for (var i = 0; i < lines.length && drawn < maxLines; i++) {
        if (lines[i] === '') { if (drawn > 0) ty += 14; continue; }
        var line = lines[i];
        if (drawn === maxLines - 1 && i < lines.length - 1 && (lines[i + 1] || '').length) { line = line.slice(0, -1) + '…'; truncated = true; }
        ctx.fillStyle = '#22293a';
        ctx.fillText(line, cx + 32, ty);
        ty += lh; drawn++;
        if (truncated) break;
      }

      // 指标 + 提示
      ctx.fillStyle = '#8a94a6';
      ctx.font = '19px -apple-system, "PingFang SC", sans-serif';
      ctx.fillText(metrics, cx + 32, cy + chH - 64);
      ctx.fillStyle = '#c2cad6';
      ctx.font = '17px -apple-system, "PingFang SC", sans-serif';
      ctx.fillText(truncated ? '内容较长，完整正文请扫码阅读' : '来自本地归档快照 · 持续同步更新', cx + 32, cy + chH - 32);

      // 底部：二维码 + 来源
      var qy = H - 210;
      ctx.fillStyle = '#ffffff';
      roundRect(ctx, cx, qy, 170, 170, 16); ctx.fill();
      try { ctx.drawImage(qr, cx + 9, qy + 9, 152, 152); } catch (e) {}
      ctx.fillStyle = '#9db2cc';
      ctx.font = '18px -apple-system, "PingFang SC", sans-serif';
      ctx.fillText('扫码阅读本页', cx + 186, qy + 40);

      ctx.fillStyle = '#c8d5e4';
      ctx.font = '17px -apple-system, "PingFang SC", sans-serif';
      ctx.fillText('数据来自 https://x.com/huangxiaoyu0825', cx + 186, qy + 84);
      ctx.fillText('只读归档 · 帖子著作权归原作者', cx + 186, qy + 112);
      if (id) { ctx.fillStyle = '#6f839c'; ctx.fillText('id ' + id, cx + 186, qy + 146); }

      var dataUrl = canvas.toDataURL('image/png');
      preview.src = dataUrl;
      download.href = dataUrl;
      download.download = 'huangxiaoyu0825-' + (id || 'poster') + '.png';
      modal.hidden = false;
      document.body.style.overflow = 'hidden';
    });
  }

  btn.addEventListener('click', build);
  function closeM() { modal.hidden = true; document.body.style.overflow = ''; }
  close.addEventListener('click', closeM);
  modal.addEventListener('click', function (e) { if (e.target === modal) closeM(); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeM(); });

  // 列表/外部链接带 ?poster=1 直接打开海报
  if (/[?&]poster=1/.test(location.search)) build();
})();
