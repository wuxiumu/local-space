// 全局图片查看器：点任意 [data-gallery] 里的图 / 弹窗轮播图 → 全屏查看，←→ 或滑动切换
// 对外接口：window.hxLightbox.open(items, index)，items = [{src, href?, video?}]
(function () {
  'use strict';

  var lb, img, counter, link, items = [], ci = 0;

  function ensure() {
    if (lb) return;
    lb = document.createElement('div');
    lb.className = 'hx-lb';
    lb.hidden = true;
    lb.innerHTML =
      '<button class="lb-close" type="button" aria-label="关闭">×</button>' +
      '<button class="lb-nav lb-prev" type="button" aria-label="上一张">‹</button>' +
      '<img alt="放大查看">' +
      '<button class="lb-nav lb-next" type="button" aria-label="下一张">›</button>' +
      '<div class="lb-bar"><span class="lb-count"></span><a class="lb-link" target="_blank" rel="noopener">在 X 看原帖 ↗</a></div>';
    document.body.appendChild(lb);
    img = lb.querySelector('img');
    counter = lb.querySelector('.lb-count');
    link = lb.querySelector('.lb-link');

    lb.addEventListener('click', function (e) {
      if (e.target === lb || e.target.classList.contains('lb-close')) close();
    });
    lb.querySelector('.lb-prev').addEventListener('click', function () { show(ci - 1); });
    lb.querySelector('.lb-next').addEventListener('click', function () { show(ci + 1); });
    document.addEventListener('keydown', function (e) {
      if (lb.hidden) return;
      if (e.key === 'Escape') close();
      if (e.key === 'ArrowLeft') show(ci - 1);
      if (e.key === 'ArrowRight') show(ci + 1);
    });
    var tx = null;
    lb.addEventListener('touchstart', function (e) { tx = e.touches[0].clientX; }, { passive: true });
    lb.addEventListener('touchend', function (e) {
      if (tx === null) return;
      var dx = e.changedTouches[0].clientX - tx;
      if (Math.abs(dx) > 40) show(ci + (dx < 0 ? 1 : -1));
      tx = null;
    }, { passive: true });
  }

  function show(i) {
    ci = (i + items.length) % items.length;
    img.src = items[ci].src;
    counter.textContent = (ci + 1) + ' / ' + items.length + (items[ci].video ? ' · 视频预览（视频请到 X 观看）' : '');
    link.href = items[ci].href || '#';
    link.style.visibility = items[ci].href ? '' : 'hidden';
  }

  function close() {
    if (!lb || lb.hidden) return;
    lb.hidden = true;
    document.body.classList.remove('lb-open');
  }

  window.hxLightbox = {
    isOpen: function () { return lb && !lb.hidden; },
    open: function (list, index) {
      if (!list || !list.length) return;
      ensure();
      items = list;
      lb.hidden = false;
      document.body.classList.add('lb-open');
      show(index || 0);
    },
    close: close
  };

  // 详情页图集：事件委托，点 data-lb-index 的图打开整组
  document.addEventListener('click', function (e) {
    var item = e.target.closest && e.target.closest('[data-gallery] [data-lb-index]');
    if (!item) return;
    e.preventDefault();
    var gallery = item.closest('[data-gallery]');
    var list = Array.prototype.map.call(gallery.querySelectorAll('[data-lb-index]'), function (n) {
      var im = n.querySelector('img');
      return { src: im ? im.src : '', href: n.dataset.href || '', video: n.dataset.video === '1' };
    });
    window.hxLightbox.open(list, parseInt(item.dataset.lbIndex, 10) || 0);
  });
})();
