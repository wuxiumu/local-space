// AI 高质量陪伴深度解读站交互：复制提示词 / 516周末交互点阵 / 图片放大 / 行动清单 / 点赞留言 / 导航高亮 / 双层视图
(function () {
  'use strict';

  function copyText(text) {
    var ta = document.createElement('textarea');
    ta.value = text;
    ta.setAttribute('readonly', '');
    ta.style.cssText = 'position:fixed;top:-1000px;opacity:0';
    document.body.appendChild(ta);
    ta.select();
    ta.setSelectionRange(0, ta.value.length);
    var ok = false;
    try { ok = document.execCommand('copy'); } catch (e) { ok = false; }
    document.body.removeChild(ta);
    return ok;
  }

  var toastEl = null;
  var toastTimer = null;
  function toast(msg) {
    if (!toastEl) {
      toastEl = document.createElement('div');
      toastEl.className = 'toast';
      document.body.appendChild(toastEl);
    }
    toastEl.textContent = msg;
    toastEl.classList.add('is-show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () { toastEl.classList.remove('is-show'); }, 2200);
  }

  function getJSON(url, options) {
    return fetch(url, options).then(function (r) { return r.json(); });
  }

  /* ---------- 复制提示词 ---------- */
  document.querySelectorAll('[data-copy-prompt]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      btn.disabled = true;
      var card = btn.closest('[data-prompt]');
      getJSON(btn.dataset.copyUrl)
        .then(function (j) {
          if (!j.ok || !j.text) throw new Error(j.msg || '接口没有返回文本');
          return j.text;
        })
        .catch(function () {
          var scope = card || document;
          var parts = [];
          scope.querySelectorAll('.prompt-sec').forEach(function (sec) {
            var h = sec.querySelector('h3');
            var pre = sec.querySelector('pre');
            parts.push((h && !h.classList.contains('is-muted') ? h.textContent + '\n' : '') + (pre ? pre.textContent : ''));
          });
          return parts.join('\n\n');
        })
        .then(function (text) {
          var ok = copyText(text);
          toast(ok ? '已复制提示词，共 ' + text.replace(/\s/g, '').length + ' 字' : '复制失败，请手动选择文本');
          btn.disabled = false;
        });
    });
  });

  /* ---------- 516 个亲子周末交互点阵图 ---------- */
  document.querySelectorAll('[data-weekends]').forEach(function (root) {
    var range = root.querySelector('[data-wk-range]');
    var ageText = root.querySelector('[data-wk-age-text]');
    var usedEl = root.querySelector('[data-wk-used]');
    var pctEl = root.querySelector('[data-wk-pct]');
    var leftEl = root.querySelector('[data-wk-left]');
    var teenEl = root.querySelector('[data-wk-teen]');
    var grid = root.querySelector('[data-wk-grid]');
    var pills = Array.prototype.slice.call(root.querySelectorAll('[data-wk-set]'));

    // 分段模型（总计 516 个周末）：0-5岁 244 | 5-6岁 44 | 小学6年(6-12) 180 | 初中3年(12-15) 36 | 高中3年(15-18) 12
    var STAGES = [
      { from: 0, to: 5, weeks: 244, cls: 'is-pre', name: '0–5 岁学龄前' },
      { from: 5, to: 6, weeks: 44, cls: 'is-bridge', name: '5–6 岁幼小衔接' },
      { from: 6, to: 12, weeks: 180, cls: 'is-elem', name: '小学 6 年' },
      { from: 12, to: 15, weeks: 36, cls: 'is-mid', name: '初中 3 年' },
      { from: 15, to: 18, weeks: 12, cls: 'is-high', name: '高中 3 年' }
    ];
    var TOTAL = 516;
    var dots = [];
    var frag = document.createDocumentFragment();
    var idx = 0;
    STAGES.forEach(function (st) {
      for (var i = 0; i < st.weeks; i++) {
        var span = document.createElement('span');
        span.className = 'wk-dot ' + st.cls;
        span.dataset.stageCls = st.cls;
        span.title = '第 ' + (idx + 1) + ' 个亲子周末 · ' + st.name;
        frag.appendChild(span);
        dots.push(span);
        idx++;
      }
    });
    grid.appendChild(frag);

    function calcUsed(age) {
      var used = 0;
      STAGES.forEach(function (st) {
        if (age >= st.to) {
          used += st.weeks;
        } else if (age > st.from) {
          used += Math.round(((age - st.from) / (st.to - st.from)) * st.weeks);
        }
      });
      return Math.max(0, Math.min(TOTAL, used));
    }

    function render(age) {
      age = Math.max(0, Math.min(18, Number(age) || 0));
      var used = calcUsed(age);
      var left = TOTAL - used;
      var pct = Math.round((used / TOTAL) * 100);
      var teenLeft = Math.max(0, TOTAL - Math.max(used, 244 + 44 + 180));

      ageText.textContent = (age % 1 === 0 ? age : age.toFixed(1)) + ' 岁';
      usedEl.textContent = String(used);
      pctEl.textContent = pct + '%';
      leftEl.textContent = String(left);
      teenEl.textContent = String(teenLeft);

      for (var i = 0; i < dots.length; i++) {
        dots[i].className = 'wk-dot ' + (i < used ? 'is-used' : dots[i].dataset.stageCls);
      }
      pills.forEach(function (p) {
        p.classList.toggle('is-on', Number(p.dataset.wkSet) === age);
      });
    }

    range.addEventListener('input', function () { render(range.value); });
    pills.forEach(function (p) {
      p.addEventListener('click', function () {
        range.value = p.dataset.wkSet;
        render(p.dataset.wkSet);
      });
    });
    render(root.dataset.defaultAge || 5);
  });

  /* ---------- 图片放大 ---------- */
  document.querySelectorAll('[data-lightbox]').forEach(function (btn) {
    var dlg = document.getElementById(btn.dataset.lightbox);
    if (!dlg) return;
    btn.addEventListener('click', function () { dlg.showModal(); });
    dlg.addEventListener('click', function () { dlg.close(); });
  });

  /* ---------- 影院级视频卡交互：播放/进度/倍速/循环/影院放大弹窗 ---------- */
  var allVideos = [];
  function fmtSec(sec) {
    if (!isFinite(sec) || sec < 0) return '0:00';
    var s = Math.floor(sec);
    var m = Math.floor(s / 60);
    var r = s % 60;
    return m + ':' + (r < 10 ? '0' : '') + r;
  }
  function pauseOthers(except) {
    allVideos.forEach(function (v) {
      if (v !== except && !v.paused) v.pause();
    });
  }

  document.querySelectorAll('[data-video-card]').forEach(function (card) {
    var v = card.querySelector('[data-v-el]');
    var overlay = card.querySelector('[data-v-overlay]');
    var toggleBtn = card.querySelector('[data-v-toggle]');
    var timeEl = card.querySelector('[data-v-time]');
    var range = card.querySelector('[data-v-range]');
    var muteBtn = card.querySelector('[data-v-mute]');
    var speedBtn = card.querySelector('[data-v-speed]');
    var loopBtn = card.querySelector('[data-v-loop]');
    var theaterBtn = card.querySelector('[data-v-theater]');
    var modal = card.querySelector('[data-v-modal]');
    var modalEl = card.querySelector('[data-v-modal-el]');
    var closeBtn = card.querySelector('[data-v-close]');
    if (!v) return;

    allVideos.push(v);
    if (modalEl) allVideos.push(modalEl);

    var SPEEDS = [1, 0.75, 1.25];
    var speedIdx = 0;
    var seeking = false;

    function syncUI() {
      var playing = !v.paused && !v.ended;
      card.classList.toggle('is-playing', playing);
      if (toggleBtn) toggleBtn.textContent = playing ? '⏸ 暂停' : '▶ 播放';
      if (timeEl) {
        var dur = isFinite(v.duration) && v.duration > 0 ? fmtSec(v.duration) : (timeEl.textContent.split('/')[1] || '0:00').trim();
        timeEl.textContent = fmtSec(v.currentTime) + ' / ' + dur;
      }
      if (range && !seeking && isFinite(v.duration) && v.duration > 0) {
        range.value = String(Math.round((v.currentTime / v.duration) * 1000));
      }
      if (muteBtn) {
        muteBtn.textContent = v.muted ? '🔇 静音' : '🔊 有声';
        muteBtn.classList.toggle('is-on', v.muted);
      }
      if (loopBtn) {
        loopBtn.textContent = v.loop ? '🔁 循环开' : '🔁 单次';
        loopBtn.classList.toggle('is-on', v.loop);
      }
    }

    function togglePlay() {
      if (v.paused || v.ended) {
        pauseOthers(v);
        v.play().catch(function () {});
      } else {
        v.pause();
      }
    }

    if (overlay) overlay.addEventListener('click', togglePlay);
    v.addEventListener('click', togglePlay);
    if (toggleBtn) toggleBtn.addEventListener('click', togglePlay);

    ['play', 'pause', 'ended', 'timeupdate', 'loadedmetadata', 'volumechange'].forEach(function (ev) {
      v.addEventListener(ev, syncUI);
    });

    if (range) {
      range.addEventListener('pointerdown', function () { seeking = true; });
      range.addEventListener('pointerup', function () { seeking = false; });
      range.addEventListener('input', function () {
        if (isFinite(v.duration) && v.duration > 0) {
          v.currentTime = (Number(range.value) / 1000) * v.duration;
          syncUI();
        }
      });
      range.addEventListener('change', function () { seeking = false; });
    }

    if (muteBtn) muteBtn.addEventListener('click', function () {
      v.muted = !v.muted;
      syncUI();
    });

    if (speedBtn) speedBtn.addEventListener('click', function () {
      speedIdx = (speedIdx + 1) % SPEEDS.length;
      var rate = SPEEDS[speedIdx];
      v.playbackRate = rate;
      if (modalEl) modalEl.playbackRate = rate;
      speedBtn.textContent = rate === 1 ? '1× 正常' : (rate === 0.75 ? '0.75× 跟读' : '1.25× 稍快');
      speedBtn.classList.toggle('is-on', rate !== 1);
    });

    if (loopBtn) loopBtn.addEventListener('click', function () {
      v.loop = !v.loop;
      if (modalEl) modalEl.loop = v.loop;
      syncUI();
    });

    if (theaterBtn && modal && modalEl) {
      function seekSafe(el, t) {
        if (!t || t <= 0) return;
        if (el.readyState >= 1) {
          try { el.currentTime = t; } catch (e) {}
        } else {
          el.addEventListener('loadedmetadata', function onMeta() {
            el.removeEventListener('loadedmetadata', onMeta);
            try { el.currentTime = t; } catch (e) {}
          });
        }
      }

      theaterBtn.addEventListener('click', function () {
        var cur = v.currentTime || 0;
        v.pause();
        pauseOthers(modalEl);
        modalEl.muted = v.muted;
        modalEl.loop = v.loop;
        modalEl.playbackRate = v.playbackRate;
        modal.showModal();
        seekSafe(modalEl, cur);
        modalEl.play().catch(function () {});
      });

      function closeTheater() {
        var cur = modalEl.currentTime || 0;
        modalEl.pause();
        if (modal.open) modal.close();
        seekSafe(v, cur);
        syncUI();
      }

      if (closeBtn) closeBtn.addEventListener('click', closeTheater);
      modal.addEventListener('cancel', function (e) {
        e.preventDefault();
        closeTheater();
      });
      modal.addEventListener('click', function (e) {
        if (e.target === modal) closeTheater();
      });
    }

    syncUI();
  });

  /* ---------- 行动清单 ---------- */
  document.querySelectorAll('[data-checklist]').forEach(function (box) {
    var key = box.dataset.checklistKey;
    var boxes = Array.prototype.slice.call(box.querySelectorAll('input[type=checkbox]'));
    var bar = box.querySelector('[data-checklist-bar]');
    var text = box.querySelector('[data-checklist-text]');
    var saved = {};
    try { saved = JSON.parse(localStorage.getItem(key) || '{}') || {}; } catch (e) { saved = {}; }

    function update() {
      var n = 0;
      var state = {};
      boxes.forEach(function (cb, i) {
        cb.closest('li').classList.toggle('is-done', cb.checked);
        if (cb.checked) { n++; state[i] = 1; }
      });
      bar.style.width = (boxes.length ? n / boxes.length * 100 : 0) + '%';
      text.textContent = n + ' / ' + boxes.length + ' 已完成';
      try { localStorage.setItem(key, JSON.stringify(state)); } catch (e) {}
    }

    boxes.forEach(function (cb, i) {
      cb.checked = !!saved[i];
      cb.addEventListener('change', update);
    });
    var resetBtn = box.querySelector('[data-checklist-reset]');
    if (resetBtn) {
      resetBtn.addEventListener('click', function () {
        boxes.forEach(function (cb) { cb.checked = false; });
        update();
      });
    }
    update();
  });

  /* ---------- 点赞与留言 ---------- */
  document.querySelectorAll('[data-feedback]').forEach(function (root) {
    var likeUrl = root.dataset.likeUrl;
    var fbUrl = root.dataset.feedbackUrl;
    var likeBtn = root.querySelector('[data-like]');
    var likeCount = root.querySelector('[data-like-count]');
    var form = root.querySelector('[data-feedback-form]');
    var msg = root.querySelector('[data-feedback-msg]');
    var list = root.querySelector('[data-feedback-list]');
    var likedKey = 'proto:' + location.pathname + ':liked';
    var liked = false;
    try { liked = localStorage.getItem(likedKey) === '1'; } catch (e) { liked = false; }

    function renderList(items) {
      list.innerHTML = '';
      (items || []).forEach(function (it) {
        var li = document.createElement('li');
        li.textContent = it.text;
        var small = document.createElement('small');
        small.textContent = String(it.time || '').slice(0, 16).replace('T', ' ');
        li.appendChild(small);
        list.appendChild(li);
      });
    }
    function renderLiked() {
      likeBtn.classList.toggle('is-liked', liked);
      likeBtn.disabled = liked;
    }

    getJSON(likeUrl).then(function (j) { likeCount.textContent = j.ok ? j.count : '–'; }).catch(function () {});
    getJSON(fbUrl).then(function (j) { if (j.ok) renderList(j.list); }).catch(function () {});
    renderLiked();

    likeBtn.addEventListener('click', function () {
      likeBtn.disabled = true;
      getJSON(likeUrl, { method: 'POST' })
        .then(function (j) {
          if (!j.ok) throw new Error(j.msg || '点赞失败');
          liked = true;
          try { localStorage.setItem(likedKey, '1'); } catch (e) {}
          likeCount.textContent = j.count;
          renderLiked();
          toast('谢谢点赞');
        })
        .catch(function (err) {
          toast(err.message);
          likeBtn.disabled = false;
        });
    });

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var ta = form.elements.text;
      var text = ta.value.trim();
      if (!text) return;
      var btn = form.querySelector('button[type=submit]');
      btn.disabled = true;
      msg.textContent = '提交中…';
      getJSON(fbUrl, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ text: text }),
      })
        .then(function (j) {
          if (!j.ok) throw new Error(j.msg || '提交失败');
          ta.value = '';
          msg.textContent = '已记录';
          renderList(j.list || []);
        })
        .catch(function (err) { msg.textContent = err.message; })
        .then(function () { btn.disabled = false; });
    });
  });

  /* ---------- 导航高亮 ---------- */
  var navLinks = document.querySelectorAll('[data-nav] a[data-nav-target]');
  if (navLinks.length && 'IntersectionObserver' in window) {
    var byId = {};
    navLinks.forEach(function (a) { byId[a.dataset.navTarget] = a; });
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        var a = byId[en.target.id];
        if (a && en.isIntersecting) {
          navLinks.forEach(function (x) { x.classList.remove('is-active'); });
          a.classList.add('is-active');
        }
      });
    }, { rootMargin: '-20% 0px -65% 0px' });
    Object.keys(byId).forEach(function (id) {
      var el = document.getElementById(id);
      if (el) io.observe(el);
    });
  }
})();

/* ---------- 双层视图切换：本站解读 / 原文对照 ---------- */
(function () {
  var root = document.querySelector('[data-layers]');
  if (!root) return;
  var btns = Array.prototype.slice.call(document.querySelectorAll('[data-view-btn]'));
  if (!btns.length) return;
  var key = 'proto:' + (root.dataset.siteId || 'site') + ':view';
  function setView(v) {
    if (v !== 'compare') v = 'read';
    root.setAttribute('data-view', v);
    document.body.classList.toggle('is-compare', v === 'compare');
    btns.forEach(function (b) { b.classList.toggle('is-on', b.getAttribute('data-view-btn') === v); });
    try { localStorage.setItem(key, v); } catch (e) {}
  }
  btns.forEach(function (b) { b.addEventListener('click', function () { setView(b.getAttribute('data-view-btn')); }); });
  var saved = 'read';
  try { saved = localStorage.getItem(key) || 'read'; } catch (e) {}
  setView(saved);
})();
