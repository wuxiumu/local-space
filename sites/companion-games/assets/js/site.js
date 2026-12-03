// 高质量陪伴系列 · HTML5 亲子小游戏引擎（零外部依赖：Web Audio 合成音效 + SpeechSynthesis 双语朗读 + Canvas 2D）
// 1. 玩偶双语动物园剧场  2. 会动的小画板·魔法复活室  3. 睡前急转弯与故事骰  4. 彩虹泡泡马林巴节奏  5. 家庭陪伴日记
(function () {
  'use strict';

  var $ = function (sel, root) { return (root || document).querySelector(sel); };
  var $$ = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); };

  var DATA = null;
  var dataEl = document.getElementById('companion-games-data');
  if (dataEl) {
    try { DATA = JSON.parse(dataEl.textContent); } catch (e) { DATA = null; }
  }
  if (!DATA) return;
  if (!DATA.storyDice) DATA.storyDice = { places: [], quests: [] };

  var root = $('[data-arcade]');
  if (!root) return;

  var diaryUrl = root.dataset.diaryUrl || '';
  var soundOn = true;
  var nightMode = false;
  var kidName = '七七';
  try { kidName = localStorage.getItem('cg:kid') || '七七'; } catch (e) {}
  var plushie = DATA.plushies[0];

  /* ================= 1. Web Audio 合成音效（无需任何外部音频文件） ================= */
  var audioCtx = null;
  function getAudio() {
    if (!audioCtx) {
      var AC = window.AudioContext || window.webkitAudioContext;
      if (AC) audioCtx = new AC();
    }
    if (audioCtx && audioCtx.state === 'suspended') audioCtx.resume();
    return audioCtx;
  }
  function tone(freq, dur, type, vol, when, endFreq) {
    if (!soundOn) return;
    var c = getAudio();
    if (!c) return;
    var t0 = c.currentTime + (when || 0);
    var osc = c.createOscillator();
    var gain = c.createGain();
    osc.type = type || 'sine';
    osc.frequency.setValueAtTime(freq, t0);
    if (endFreq) osc.frequency.exponentialRampToValueAtTime(endFreq, t0 + dur);
    gain.gain.setValueAtTime(0.0001, t0);
    gain.gain.exponentialRampToValueAtTime(vol || 0.2, t0 + 0.015);
    gain.gain.exponentialRampToValueAtTime(0.0001, t0 + dur);
    osc.connect(gain).connect(c.destination);
    osc.start(t0);
    osc.stop(t0 + dur + 0.04);
  }
  function noise(dur, vol, when, cutoff) {
    if (!soundOn) return;
    var c = getAudio();
    if (!c) return;
    var t0 = c.currentTime + (when || 0);
    var len = Math.max(1, Math.floor(c.sampleRate * dur));
    var buf = c.createBuffer(1, len, c.sampleRate);
    var ch = buf.getChannelData(0);
    for (var i = 0; i < len; i++) ch[i] = (Math.random() * 2 - 1) * (1 - i / len);
    var src = c.createBufferSource();
    src.buffer = buf;
    var gain = c.createGain();
    gain.gain.setValueAtTime(vol || 0.14, t0);
    gain.gain.exponentialRampToValueAtTime(0.0001, t0 + dur);
    var filter = c.createBiquadFilter();
    filter.type = 'lowpass';
    filter.frequency.value = cutoff || 1200;
    src.connect(filter).connect(gain).connect(c.destination);
    src.start(t0);
  }

  // 五声音阶 C5 D5 E5 G5 A5 C6（木质马林巴音色，怎么敲都和谐悦耳）
  var PENTATONIC = [523.25, 587.33, 659.25, 783.99, 880.0, 1046.5];
  var NOTE_COLORS = ['#ef5b5b', '#f48c36', '#f2c138', '#36b37e', '#3b9ae1', '#8c6be6'];

  var SFX = {
    tap: function () { tone(640, 0.07, 'triangle', 0.14); },
    pop: function () { tone(440, 0.11, 'sine', 0.18, 0, 860); },
    right: function () {
      tone(523.25, 0.14, 'sine', 0.2, 0);
      tone(659.25, 0.14, 'sine', 0.2, 0.09);
      tone(783.99, 0.16, 'sine', 0.2, 0.18);
      tone(1046.5, 0.28, 'sine', 0.22, 0.27);
    },
    wrong: function () { tone(260, 0.16, 'triangle', 0.12, 0, 190); },
    sparkle: function () {
      [523.25, 659.25, 783.99, 1046.5, 1318.5].forEach(function (f, i) {
        tone(f, 0.22, 'sine', 0.14, i * 0.055);
      });
    },
    crunch: function () { noise(0.14, 0.26, 0, 1800); noise(0.14, 0.22, 0.17, 1500); },
    boing: function () { tone(240, 0.28, 'sine', 0.22, 0, 680); },
    quack: function () { tone(480, 0.1, 'sawtooth', 0.08, 0, 320); tone(460, 0.12, 'sawtooth', 0.08, 0.14, 300); },
    meow: function () { tone(760, 0.26, 'sine', 0.16, 0, 480); tone(540, 0.24, 'sine', 0.12, 0.18, 620); },
    splash: function () { noise(0.38, 0.24, 0, 1400); tone(260, 0.25, 'sine', 0.14, 0.05, 520); },
    roar: function () { tone(180, 0.42, 'sawtooth', 0.12, 0, 96); noise(0.32, 0.16, 0.04, 700); },
    chime: function () { tone(880, 0.28, 'sine', 0.16, 0); tone(1318.5, 0.34, 'sine', 0.13, 0.1); },
    bubble: function () {
      tone(320, 0.12, 'sine', 0.16, 0, 620);
      tone(420, 0.12, 'sine', 0.14, 0.09, 780);
      tone(540, 0.14, 'sine', 0.12, 0.18, 960);
    },
    dice: function () { noise(0.08, 0.16, 0, 2200); tone(360, 0.08, 'triangle', 0.12, 0.06); },
    mnote: function (i) {
      var f = PENTATONIC[i] || 523.25;
      tone(f, 0.44, 'sine', 0.24);
      tone(f * 2, 0.14, 'triangle', 0.08);
      tone(f * 4, 0.045, 'sine', 0.04);
    }
  };

  /* ================= 2. Toast 与语音朗读 ================= */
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
    toastTimer = setTimeout(function () { toastEl.classList.remove('is-show'); }, 2400);
  }

  function speak(text, lang) {
    if (!soundOn || !('speechSynthesis' in window)) return;
    try {
      window.speechSynthesis.cancel();
      var u = new SpeechSynthesisUtterance(text);
      u.lang = lang || 'zh-CN';
      u.rate = lang === 'en-US' ? 0.78 : 0.96;
      u.pitch = 1.08;
      window.speechSynthesis.speak(u);
    } catch (e) {}
  }

  /* ================= 3. 顶部亲子定制与星星计数 ================= */
  var starTotal = 0;
  try { starTotal = parseInt(localStorage.getItem('cg:stars'), 10) || 0; } catch (e) {}
  var starEl = $('[data-star-total]');
  function renderStars() { if (starEl) starEl.textContent = String(starTotal); }
  function addStars(n, syncServer) {
    starTotal += n;
    try { localStorage.setItem('cg:stars', String(starTotal)); } catch (e) {}
    renderStars();
    if (syncServer && diaryUrl) {
      fetch(diaryUrl, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'star', delta: n })
      }).catch(function () {});
    }
  }
  renderStars();

  function refreshPersonalCopy() {
    var greetEl = $('[data-zoo-greeting]');
    if (greetEl) {
      greetEl.textContent = '和' + kidName + '最爱的' + plushie.name + '一起认动物、听英文、摸摸动物触发魔法动画！';
    }
    var diceHero = $('[data-dice-hero]');
    if (diceHero && diceHero.textContent.indexOf('和') !== -1) {
      diceHero.textContent = plushie.emoji + ' ' + kidName + '和' + plushie.name;
    }
  }

  var kidInput = $('[data-kid-name]');
  if (kidInput) {
    kidInput.value = kidName;
    kidInput.addEventListener('change', function () {
      kidName = kidInput.value.trim() || '宝贝';
      kidInput.value = kidName;
      try { localStorage.setItem('cg:kid', kidName); } catch (e) {}
      refreshPersonalCopy();
      toast('好的！今晚陪着 ' + kidName + ' 一起玩 🤗');
    });
  }

  $$('.plushie-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      $$('.plushie-btn').forEach(function (b) { b.classList.remove('is-on'); });
      btn.classList.add('is-on');
      plushie = DATA.plushies.find(function (p) { return p.id === btn.dataset.plushie; }) || DATA.plushies[0];
      refreshPersonalCopy();
      SFX.pop();
      speak(plushie.greeting, 'zh-CN');
    });
  });

  var soundBtn = $('[data-sound-toggle]');
  if (soundBtn) {
    soundBtn.addEventListener('click', function () {
      soundOn = !soundOn;
      soundBtn.classList.toggle('is-on', soundOn);
      soundBtn.setAttribute('aria-pressed', String(soundOn));
      soundBtn.textContent = soundOn ? '🔊 声音开' : '🔇 静音中';
      if (soundOn) SFX.pop();
      else if ('speechSynthesis' in window) { try { window.speechSynthesis.cancel(); } catch (e) {} }
    });
  }

  var nightBtn = $('[data-night-toggle]');
  if (nightBtn) {
    nightBtn.addEventListener('click', function () {
      nightMode = !nightMode;
      document.body.classList.toggle('is-night', nightMode);
      nightBtn.classList.toggle('is-on', nightMode);
      nightBtn.setAttribute('aria-pressed', String(nightMode));
      nightBtn.textContent = nightMode ? '☀️ 日间模式' : '🌙 睡前护眼';
      SFX.tap();
    });
  }

  /* ================= 4. 标签切换 ================= */
  var activeTab = 'zoo';
  $$('.gtab').forEach(function (tab) {
    tab.addEventListener('click', function () {
      activeTab = tab.dataset.tab;
      $$('.gtab').forEach(function (t) {
        var on = t === tab;
        t.classList.toggle('is-on', on);
        t.setAttribute('aria-selected', String(on));
      });
      $$('.panel').forEach(function (p) {
        p.classList.toggle('is-show', p.dataset.panel === activeTab);
      });
      SFX.tap();
    });
  });

  /* =====================================================================
   * 游戏 1：玩偶双语动物园剧场（探索 + 动作粒子 + 听音找动物挑战）
   * ===================================================================== */
  var zoo = {
    canvas: $('[data-zoo-canvas]'),
    ctx: null,
    idx: 0,
    mode: 'explore',
    animals: DATA.animals,
    particles: [],
    actionAnim: 0,
    hopPhase: 0
  };
  if (zoo.canvas) zoo.ctx = zoo.canvas.getContext('2d');

  function currentAnimal() { return zoo.animals[zoo.idx % zoo.animals.length]; }

  function renderAnimalStrip() {
    var strip = $('[data-animal-strip]');
    if (!strip) return;
    strip.innerHTML = '';
    zoo.animals.forEach(function (a, i) {
      var b = document.createElement('button');
      b.type = 'button';
      b.className = 'animal-tile' + (i === zoo.idx ? ' is-on' : '');
      b.setAttribute('role', 'listitem');
      b.innerHTML = '<span>' + a.emoji + '</span><b>' + a.zh + '</b><small>' + a.en + '</small>';
      b.addEventListener('click', function () {
        zoo.idx = i;
        enterAnimal(true);
      });
      strip.appendChild(b);
    });
  }

  function enterAnimal(shouldSpeak) {
    var a = currentAnimal();
    var enEl = $('[data-zoo-en]');
    var zhEl = $('[data-zoo-zh]');
    var actBtn = $('[data-zoo-interact]');
    var ppEl = $('[data-zoo-parent-prompt]');
    if (enEl) enEl.textContent = a.lineEn;
    if (zhEl) zhEl.textContent = a.lineZh;
    if (actBtn) actBtn.textContent = '✨ ' + a.actionLabel;
    if (ppEl) ppEl.textContent = a.parentPrompt;
    renderAnimalStrip();
    zoo.actionAnim = 0.6;
    if (shouldSpeak) {
      SFX.pop();
      speak(a.en + '! ' + a.lineEn, 'en-US');
    }
  }

  function triggerZooInteract() {
    var a = currentAnimal();
    zoo.actionAnim = 1.0;
    zoo.hopPhase = 1.0;
    if (SFX[a.sound]) SFX[a.sound](); else SFX.pop();

    var fxMap = {
      panda: ['🎋', '🍃', '💚', '✨'],
      rabbit: ['🥕', '⭐', '🌸', '✨'],
      duck: ['💦', '🫧', '💧', '✨'],
      cat: ['💕', '🐾', '💛', '✨'],
      elephant: ['💦', '🌈', '🫧', '✨'],
      lion: ['☀️', '⭐', '🔥', '✨'],
      giraffe: ['🍃', '☁️', '🌿', '✨'],
      whale: ['🫧', '⭐', '💦', '🌈']
    };
    var glyphs = fxMap[a.id] || ['✨', '⭐', '💗'];
    for (var i = 0; i < 16; i++) {
      var ang = -Math.PI * (0.15 + Math.random() * 0.7);
      var spd = 2.4 + Math.random() * 4.2;
      zoo.particles.push({
        x: 470 + (Math.random() - 0.5) * 90,
        y: 195 + (Math.random() - 0.5) * 50,
        vx: Math.cos(ang) * spd,
        vy: Math.sin(ang) * spd - 1.2,
        ch: glyphs[i % glyphs.length],
        size: 20 + Math.random() * 18,
        life: 0,
        maxLife: 65 + Math.random() * 35
      });
    }
    speak(a.en + '!', 'en-US');
  }

  function drawZooLoop(ts) {
    if (zoo.canvas && zoo.ctx && activeTab === 'zoo' && zoo.mode === 'explore') {
      var g = zoo.ctx;
      var W = zoo.canvas.width;
      var H = zoo.canvas.height;
      var a = currentAnimal();
      var t = ts / 1000;

      var grad = g.createLinearGradient(0, 0, 0, H);
      grad.addColorStop(0, a.bgTop);
      grad.addColorStop(1, a.bgBot);
      g.fillStyle = grad;
      g.fillRect(0, 0, W, H);

      // 暖阳与飘动云朵
      g.fillStyle = 'rgba(255, 214, 102, .9)';
      g.beginPath(); g.arc(W - 86, 70, 38 + Math.sin(t * 2) * 2, 0, Math.PI * 2); g.fill();
      g.fillStyle = 'rgba(255, 255, 255, .86)';
      [[90, 74, 1], [310, 56, 0.78], [550, 82, 0.85]].forEach(function (c, idx) {
        var cx = ((c[0] + t * (9 + idx * 4)) % (W + 140)) - 70;
        g.beginPath();
        g.arc(cx, c[1], 24 * c[2], 0, Math.PI * 2);
        g.arc(cx + 26 * c[2], c[1] - 8 * c[2], 19 * c[2], 0, Math.PI * 2);
        g.arc(cx + 50 * c[2], c[1] + 2 * c[2], 21 * c[2], 0, Math.PI * 2);
        g.fill();
      });

      // 柔和草地或水面
      g.fillStyle = a.id === 'whale' || a.id === 'duck' ? 'rgba(59, 154, 225, .28)' : 'rgba(104, 178, 108, .35)';
      g.beginPath();
      g.moveTo(0, H - 102);
      g.quadraticCurveTo(W * 0.5, H - 138, W, H - 102);
      g.lineTo(W, H); g.lineTo(0, H); g.closePath(); g.fill();

      // 左侧：宝贝陪伴玩偶（柔和圆底座 + 弹跳）
      var px = 195;
      var py = 232 + Math.sin(t * 2.8) * 7;
      g.fillStyle = 'rgba(45,36,30,.12)';
      g.beginPath(); g.ellipse(px, 286, 56, 14, 0, 0, Math.PI * 2); g.fill();
      g.save();
      g.translate(px, py);
      g.rotate(Math.sin(t * 1.9) * 0.06);
      g.font = '106px system-ui, "Apple Color Emoji", "Segoe UI Emoji"';
      g.textAlign = 'center'; g.textBaseline = 'middle';
      g.fillText(plushie.emoji, 0, 0);
      g.restore();

      // 玩偶英文对话泡泡
      var bubbleTxt = plushie.short + ': "' + a.en + '!"';
      g.font = 'bold 17px -apple-system, sans-serif';
      var bw = g.measureText(bubbleTxt).width + 28;
      var bx = px - bw / 2, by = 114;
      g.fillStyle = 'rgba(255,255,255,.94)';
      g.strokeStyle = 'rgba(122,77,36,.22)';
      g.lineWidth = 2;
      g.beginPath();
      if (g.roundRect) g.roundRect(bx, by, bw, 38, 14); else g.rect(bx, by, bw, 38);
      g.fill(); g.stroke();
      g.fillStyle = '#2d241e';
      g.textAlign = 'center'; g.textBaseline = 'middle';
      g.fillText(bubbleTxt, px, by + 19);

      // 右侧：主角动物（互动时跃起 + 缩放）
      var hop = zoo.hopPhase > 0 ? Math.sin(zoo.hopPhase * Math.PI) * 52 : 0;
      var ax = 510;
      var ay = 216 + Math.sin(t * 2.2 + 1) * 8 - hop;
      var sc = 1 + zoo.actionAnim * 0.14;
      g.fillStyle = 'rgba(45,36,30,.14)';
      g.beginPath(); g.ellipse(ax, 290, 74 - hop * 0.35, 16, 0, 0, Math.PI * 2); g.fill();

      g.save();
      g.translate(ax, ay);
      g.scale(sc, sc);
      g.rotate(Math.sin(t * 3.1) * 0.05 * (1 + zoo.actionAnim * 3));
      g.font = '144px system-ui, "Apple Color Emoji", "Segoe UI Emoji"';
      g.textAlign = 'center'; g.textBaseline = 'middle';
      g.fillText(a.emoji, 0, 0);
      g.restore();

      // 动物名称徽章
      g.fillStyle = 'rgba(255,255,255,.88)';
      g.beginPath();
      if (g.roundRect) g.roundRect(ax - 76, 98, 152, 34, 17); else g.rect(ax - 76, 98, 152, 34);
      g.fill();
      g.fillStyle = '#2d241e';
      g.font = 'bold 16px -apple-system, sans-serif';
      g.fillText(a.zh + ' · ' + a.en, ax, 115);

      // 粒子特效
      zoo.particles.forEach(function (p) {
        p.x += p.vx;
        p.y += p.vy;
        p.vy += 0.08;
        p.life++;
        g.globalAlpha = Math.max(0, 1 - p.life / p.maxLife);
        g.font = Math.round(p.size) + 'px serif';
        g.fillText(p.ch, p.x, p.y);
        g.globalAlpha = 1;
      });
      zoo.particles = zoo.particles.filter(function (p) { return p.life < p.maxLife; });

      zoo.actionAnim *= 0.92;
      zoo.hopPhase = Math.max(0, zoo.hopPhase - 0.035);
    }
    requestAnimationFrame(drawZooLoop);
  }

  if (zoo.canvas) {
    enterAnimal(false);
    requestAnimationFrame(drawZooLoop);
    zoo.canvas.addEventListener('click', triggerZooInteract);
    var interactBtn = $('[data-zoo-interact]');
    if (interactBtn) interactBtn.addEventListener('click', triggerZooInteract);
    var speakEnBtn = $('[data-zoo-speak-en]');
    if (speakEnBtn) speakEnBtn.addEventListener('click', function () { speak(currentAnimal().lineEn, 'en-US'); });
    var speakZhBtn = $('[data-zoo-speak-zh]');
    if (speakZhBtn) speakZhBtn.addEventListener('click', function () { speak(currentAnimal().lineZh, 'zh-CN'); });
    var nextBtn = $('[data-zoo-next]');
    if (nextBtn) nextBtn.addEventListener('click', function () {
      zoo.idx = (zoo.idx + 1) % zoo.animals.length;
      enterAnimal(true);
    });
  }

  // 探索 / 听音找动物切换
  var quizState = { answer: null, score: 0, locked: false };
  function startQuiz() {
    quizState.locked = false;
    var pool = zoo.animals.slice();
    var answer = pool.splice(Math.floor(Math.random() * pool.length), 1)[0];
    pool.sort(function () { return Math.random() - 0.5; });
    var opts = pool.slice(0, 3);
    opts.push(answer);
    opts.sort(function () { return Math.random() - 0.5; });
    quizState.answer = answer;

    var q = $('[data-quiz-question]');
    if (q) q.textContent = 'Where is the cute ' + answer.en + '?';
    var grid = $('[data-quiz-grid]');
    if (!grid) return;
    grid.innerHTML = '';
    opts.forEach(function (a) {
      var card = document.createElement('button');
      card.type = 'button';
      card.className = 'quiz-card';
      card.innerHTML = '<span>' + a.emoji + '</span><b>' + a.zh + '</b>';
      card.addEventListener('click', function () {
        if (quizState.locked) return;
        if (a.id === answer.id) {
          quizState.locked = true;
          card.classList.add('is-right');
          quizState.score++;
          var sc = $('[data-quiz-score]');
          if (sc) sc.textContent = String(quizState.score);
          SFX.right();
          addStars(1, true);
          toast('🎉 找对啦！' + answer.en + ' 就是 ' + answer.zh + '！点亮一颗星星 ⭐');
          speak('Great job! ' + answer.en + '!', 'en-US');
          setTimeout(startQuiz, 1450);
        } else {
          card.classList.add('is-wrong');
          SFX.wrong();
          toast('这是 ' + a.zh + '（' + a.en + '）哦，再找找 ' + answer.en + '！');
        }
      });
      grid.appendChild(card);
    });
    speak('Where is the cute ' + answer.en + '?', 'en-US');
  }

  $$('[data-zoo-mode]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      $$('[data-zoo-mode]').forEach(function (b) { b.classList.remove('is-on'); });
      btn.classList.add('is-on');
      zoo.mode = btn.dataset.zooMode;
      var ex = $('[data-zoo-explore]');
      var qz = $('[data-zoo-quiz]');
      if (ex) ex.classList.toggle('is-hidden', zoo.mode === 'quiz');
      if (qz) qz.classList.toggle('is-hidden', zoo.mode !== 'quiz');
      if (zoo.mode === 'quiz') startQuiz(); else SFX.tap();
    });
  });
  var replayBtn = $('[data-quiz-replay]');
  if (replayBtn) replayBtn.addEventListener('click', function () {
    if (quizState.answer) speak('Where is the cute ' + quizState.answer.en + '?', 'en-US');
  });
  var skipBtn = $('[data-quiz-skip]');
  if (skipBtn) skipBtn.addEventListener('click', startQuiz);

  /* =====================================================================
   * 游戏 2：会动的小画板 · 魔法复活室（透明抠图 + 双胞胎海底游动 + 碰头 + 明信片）
   * ===================================================================== */
  var CLAY_COLORS = ['#ee6c4d', '#f4a261', '#ffd166', '#8ac926', '#2a9d8f', '#3b9ae1', '#8c6be6', '#ff8fab'];
  var CO_DRAW_TIPS = [
    '宝贝先画一个圆圆的小脑袋，爸爸/妈妈来帮它添上卷卷的彩虹尾巴！',
    '一人画一半：左边给宝贝，右边给爸爸/妈妈，看最后拼出什么神奇动物！',
    '爸爸/妈妈画一个大泡泡，宝贝在泡泡里画出住在里面的小海马！',
    '宝贝选喜欢的彩泥颜色涂身体，爸爸/妈妈负责画亮晶晶的大眼睛和笑脸！',
    '轮流画 3 笔：每画完 3 笔就把手换给对方，一起创造今晚的新主角！'
  ];
  var coTipIdx = 0;

  var doodle = {
    canvas: $('[data-draw-canvas]'),
    ctx: null,
    drawing: false,
    brush: 'clay',
    color: CLAY_COLORS[0],
    size: 20,
    rainbowHue: 0,
    undoStack: [],
    lastPt: null
  };
  if (doodle.canvas) {
    // 保持画布透明底（米色画纸由 CSS .doodle-canvas-box 提供），复活时直接透明抠图游进海底！
    doodle.ctx = doodle.canvas.getContext('2d');
  }

  var tipEl = $('[data-codraw-tip]');
  var tipBtn = $('[data-codraw-next]');
  if (tipBtn) {
    tipBtn.addEventListener('click', function () {
      coTipIdx = (coTipIdx + 1) % CO_DRAW_TIPS.length;
      if (tipEl) tipEl.textContent = CO_DRAW_TIPS[coTipIdx];
      SFX.tap();
    });
  }

  var colorBar = $('[data-color-bar]');
  if (colorBar) {
    CLAY_COLORS.forEach(function (c, i) {
      var d = document.createElement('button');
      d.type = 'button';
      d.className = 'color-dot' + (i === 0 ? ' is-on' : '');
      d.style.background = c;
      d.setAttribute('aria-label', '画笔颜色 ' + c);
      d.addEventListener('click', function () {
        $$('.color-dot', colorBar).forEach(function (x) { x.classList.remove('is-on'); });
        d.classList.add('is-on');
        doodle.color = c;
        SFX.tap();
      });
      colorBar.appendChild(d);
    });
  }

  $$('[data-brush]').forEach(function (b) {
    b.addEventListener('click', function () {
      $$('[data-brush]').forEach(function (x) { x.classList.remove('is-on'); });
      b.classList.add('is-on');
      doodle.brush = b.dataset.brush;
      SFX.tap();
    });
  });
  $$('[data-size]').forEach(function (b) {
    b.addEventListener('click', function () {
      $$('[data-size]').forEach(function (x) { x.classList.remove('is-on'); });
      b.classList.add('is-on');
      doodle.size = parseInt(b.dataset.size, 10) || 20;
      SFX.tap();
    });
  });

  function saveUndo() {
    if (!doodle.canvas || !doodle.ctx) return;
    doodle.undoStack.push(doodle.ctx.getImageData(0, 0, doodle.canvas.width, doodle.canvas.height));
    if (doodle.undoStack.length > 20) doodle.undoStack.shift();
  }
  var undoBtn = $('[data-doodle-undo]');
  if (undoBtn) {
    undoBtn.addEventListener('click', function () {
      if (!doodle.undoStack.length || !doodle.ctx) { toast('已经回到最初啦'); return; }
      doodle.ctx.putImageData(doodle.undoStack.pop(), 0, 0);
      SFX.tap();
    });
  }
  var clearBtn = $('[data-doodle-clear]');
  if (clearBtn) {
    clearBtn.addEventListener('click', function () {
      if (!doodle.canvas || !doodle.ctx) return;
      saveUndo();
      doodle.ctx.clearRect(0, 0, doodle.canvas.width, doodle.canvas.height);
      SFX.tap();
    });
  }

  // 4 套可爱线条起稿（直接画成温和可爱的彩泥起步造型，宝贝可任意涂色加装饰！）
  function drawStarterStencil(kind) {
    if (!doodle.canvas || !doodle.ctx) return;
    saveUndo();
    var c = doodle.ctx;
    var W = doodle.canvas.width, H = doodle.canvas.height;
    var cx = W / 2, cy = H / 2;
    c.save();
    c.lineCap = 'round';
    c.lineJoin = 'round';

    if (kind === 'seahorse') {
      // 彩虹海马起稿
      c.strokeStyle = '#ff9f43';
      c.lineWidth = 34;
      c.beginPath();
      c.moveTo(cx + 20, cy - 110);
      c.bezierCurveTo(cx + 85, cy - 90, cx + 80, cy + 5, cx + 10, cy + 45);
      c.bezierCurveTo(cx - 55, cy + 80, cx - 35, cy + 150, cx + 24, cy + 132);
      c.bezierCurveTo(cx + 55, cy + 122, cx + 44, cy + 92, cx + 16, cy + 102);
      c.stroke();
      // 彩虹背鳍
      ['#ee6c4d', '#ffd166', '#2a9d8f', '#8c6be6'].forEach(function (col, i) {
        c.fillStyle = col;
        c.beginPath();
        c.arc(cx + 68 - i * 4, cy - 50 + i * 28, 16, 0, Math.PI * 2);
        c.fill();
      });
      // 脑袋与长嘴
      c.fillStyle = '#ffd166';
      c.beginPath(); c.arc(cx + 12, cy - 102, 42, 0, Math.PI * 2); c.fill();
      c.strokeStyle = '#ffd166'; c.lineWidth = 18;
      c.beginPath(); c.moveTo(cx - 24, cy - 98); c.lineTo(cx - 72, cy - 88); c.stroke();
      // 眼睛与腮红
      c.fillStyle = '#2d241e'; c.beginPath(); c.arc(cx + 2, cy - 108, 7, 0, Math.PI * 2); c.fill();
      c.fillStyle = '#fff'; c.beginPath(); c.arc(cx, cy - 110, 2.5, 0, Math.PI * 2); c.fill();
      c.fillStyle = '#ff8fab'; c.beginPath(); c.arc(cx + 18, cy - 92, 8, 0, Math.PI * 2); c.fill();
    } else if (kind === 'whale') {
      // 微笑小鲸鱼
      c.fillStyle = '#4aa3df';
      c.beginPath(); c.ellipse(cx - 10, cy + 10, 128, 84, 0, 0, Math.PI * 2); c.fill();
      c.fillStyle = '#c9ebff';
      c.beginPath(); c.ellipse(cx - 26, cy + 50, 92, 34, 0, 0, Math.PI * 2); c.fill();
      // 尾巴
      c.fillStyle = '#3b9ae1';
      c.beginPath(); c.moveTo(cx + 105, cy + 6); c.quadraticCurveTo(cx + 170, cy - 55, cx + 184, cy - 12);
      c.quadraticCurveTo(cx + 150, cy + 12, cx + 186, cy + 44); c.quadraticCurveTo(cx + 140, cy + 62, cx + 105, cy + 20); c.fill();
      // 眼睛和笑嘴
      c.fillStyle = '#2d241e'; c.beginPath(); c.arc(cx - 76, cy - 4, 8, 0, Math.PI * 2); c.fill();
      c.strokeStyle = '#2d241e'; c.lineWidth = 5;
      c.beginPath(); c.arc(cx - 64, cy + 20, 22, 0.2, Math.PI * 0.78); c.stroke();
      // 水花
      c.strokeStyle = '#7de2d1'; c.lineWidth = 7;
      c.beginPath(); c.moveTo(cx - 20, cy - 72); c.quadraticCurveTo(cx - 48, cy - 126, cx - 72, cy - 108); c.stroke();
      c.beginPath(); c.moveTo(cx - 20, cy - 72); c.quadraticCurveTo(cx + 10, cy - 126, cx + 32, cy - 108); c.stroke();
    } else if (kind === 'butterfly') {
      // 彩色蝴蝶
      c.fillStyle = '#ff8fab';
      c.beginPath(); c.ellipse(cx - 72, cy - 36, 70, 56, -0.35, 0, Math.PI * 2); c.fill();
      c.beginPath(); c.ellipse(cx + 72, cy - 36, 70, 56, 0.35, 0, Math.PI * 2); c.fill();
      c.fillStyle = '#ffd166';
      c.beginPath(); c.ellipse(cx - 56, cy + 44, 52, 44, 0.3, 0, Math.PI * 2); c.fill();
      c.beginPath(); c.ellipse(cx + 56, cy + 44, 52, 44, -0.3, 0, Math.PI * 2); c.fill();
      c.fillStyle = '#8c6be6';
      c.beginPath(); c.ellipse(cx, cy + 4, 18, 76, 0, 0, Math.PI * 2); c.fill();
      c.strokeStyle = '#5c4bc4'; c.lineWidth = 5;
      c.beginPath(); c.moveTo(cx - 6, cy - 66); c.quadraticCurveTo(cx - 32, cy - 112, cx - 44, cy - 104); c.stroke();
      c.beginPath(); c.moveTo(cx + 6, cy - 66); c.quadraticCurveTo(cx + 32, cy - 112, cx + 44, cy - 104); c.stroke();
    } else {
      // 笑脸太阳花
      for (var i = 0; i < 10; i++) {
        var ang = (i / 10) * Math.PI * 2;
        c.fillStyle = i % 2 === 0 ? '#ffd166' : '#f4a261';
        c.beginPath();
        c.ellipse(cx + Math.cos(ang) * 96, cy + Math.sin(ang) * 96, 36, 22, ang, 0, Math.PI * 2);
        c.fill();
      }
      c.fillStyle = '#ffe082';
      c.beginPath(); c.arc(cx, cy, 74, 0, Math.PI * 2); c.fill();
      c.fillStyle = '#2d241e';
      c.beginPath(); c.arc(cx - 24, cy - 12, 7, 0, Math.PI * 2); c.fill();
      c.beginPath(); c.arc(cx + 24, cy - 12, 7, 0, Math.PI * 2); c.fill();
      c.strokeStyle = '#ee6c4d'; c.lineWidth = 6;
      c.beginPath(); c.arc(cx, cy + 4, 28, 0.15 * Math.PI, 0.85 * Math.PI); c.stroke();
    }
    c.restore();
    SFX.chime();
    toast('起稿放好啦！快一起给它加彩色花纹、小皇冠或泡泡，然后点「让画动起来！」✨');
  }

  $$('[data-stencil]').forEach(function (b) {
    b.addEventListener('click', function () { drawStarterStencil(b.dataset.stencil); });
  });

  function drawPointPos(e) {
    var r = doodle.canvas.getBoundingClientRect();
    return {
      x: (e.clientX - r.left) * (doodle.canvas.width / r.width),
      y: (e.clientY - r.top) * (doodle.canvas.height / r.height)
    };
  }

  function paintStroke(from, to) {
    var c = doodle.ctx;
    if (doodle.brush === 'clay') {
      c.lineCap = 'round';
      c.lineJoin = 'round';
      // 彩泥微阴影
      c.strokeStyle = 'rgba(70, 42, 20, .18)';
      c.lineWidth = doodle.size + 5;
      c.beginPath(); c.moveTo(from.x, from.y + 4); c.lineTo(to.x, to.y + 4); c.stroke();
      // 主色
      c.strokeStyle = doodle.color;
      c.lineWidth = doodle.size;
      c.beginPath(); c.moveTo(from.x, from.y); c.lineTo(to.x, to.y); c.stroke();
      // 顶部圆润高光
      c.strokeStyle = 'rgba(255, 255, 255, .48)';
      c.lineWidth = Math.max(3, doodle.size * 0.28);
      c.beginPath(); c.moveTo(from.x, from.y - doodle.size * 0.2); c.lineTo(to.x, to.y - doodle.size * 0.2); c.stroke();
    } else if (doodle.brush === 'rainbow') {
      doodle.rainbowHue = (doodle.rainbowHue + 5) % 360;
      c.lineCap = 'round';
      c.strokeStyle = 'hsl(' + doodle.rainbowHue + ', 92%, 60%)';
      c.lineWidth = doodle.size;
      c.beginPath(); c.moveTo(from.x, from.y); c.lineTo(to.x, to.y); c.stroke();
      c.strokeStyle = 'rgba(255,255,255,.45)';
      c.lineWidth = Math.max(2, doodle.size * 0.26);
      c.beginPath(); c.moveTo(from.x, from.y - doodle.size * 0.18); c.lineTo(to.x, to.y - doodle.size * 0.18); c.stroke();
    } else {
      var dist = Math.hypot(to.x - from.x, to.y - from.y);
      if (dist < 14 && from !== to) return;
      c.font = Math.round(doodle.size * 1.15) + 'px serif';
      c.textAlign = 'center'; c.textBaseline = 'middle';
      var stamps = ['✨', '⭐', '🫧', '💛', '🌸'];
      c.fillText(stamps[Math.floor(Math.random() * stamps.length)], to.x, to.y);
    }
  }

  if (doodle.canvas) {
    doodle.canvas.addEventListener('pointerdown', function (e) {
      e.preventDefault();
      doodle.canvas.setPointerCapture(e.pointerId);
      saveUndo();
      doodle.drawing = true;
      var p = drawPointPos(e);
      doodle.lastPt = p;
      paintStroke(p, p);
    });
    doodle.canvas.addEventListener('pointermove', function (e) {
      if (!doodle.drawing) return;
      e.preventDefault();
      var p = drawPointPos(e);
      paintStroke(doodle.lastPt || p, p);
      doodle.lastPt = p;
    });
    ['pointerup', 'pointercancel'].forEach(function (ev) {
      doodle.canvas.addEventListener(ev, function () { doodle.drawing = false; doodle.lastPt = null; });
    });
  }

  /* ---------- 透明抠图 + 魔法复活舞台 ---------- */
  var live = {
    canvas: $('[data-live-canvas]'),
    ctx: null,
    sprite: null,
    active: false,
    scene: 0,
    bubbles: [],
    creatures: [],
    target: null,
    bumpAnim: 0
  };
  var SCENES = [
    { name: '蓝绿海底', top: '#1488a8', mid: '#126e8a', bot: '#0a435e', deco: ['🫧', '🐠', '🌿', '⭐'], accent: '#7de2d1' },
    { name: '阳光草地', top: '#a8e4ff', mid: '#dcf5e7', bot: '#8ed49c', deco: ['🌸', '🦋', '☁️', '🌼'], accent: '#ffd166' },
    { name: '梦境星空', top: '#181c45', mid: '#2c2766', bot: '#4a307a', deco: ['⭐', '🌙', '✨', '💫'], accent: '#ffe082' }
  ];
  if (live.canvas) live.ctx = live.canvas.getContext('2d');

  // 裁剪透明边界，得到紧凑透明精灵图
  function extractTrimmedSprite() {
    var W = doodle.canvas.width, H = doodle.canvas.height;
    var imgData = doodle.ctx.getImageData(0, 0, W, H).data;
    var minX = W, minY = H, maxX = -1, maxY = -1;
    for (var y = 0; y < H; y += 2) {
      for (var x = 0; x < W; x += 2) {
        if (imgData[(y * W + x) * 4 + 3] > 20) {
          if (x < minX) minX = x;
          if (x > maxX) maxX = x;
          if (y < minY) minY = y;
          if (y > maxY) maxY = y;
        }
      }
    }
    if (maxX <= minX || maxY <= minY) return null;
    var pad = 12;
    minX = Math.max(0, minX - pad);
    minY = Math.max(0, minY - pad);
    maxX = Math.min(W, maxX + pad);
    maxY = Math.min(H, maxY + pad);
    var off = document.createElement('canvas');
    off.width = maxX - minX;
    off.height = maxY - minY;
    off.getContext('2d').drawImage(doodle.canvas, minX, minY, off.width, off.height, 0, 0, off.width, off.height);
    return off;
  }

  function spawnLiveBubbles(n, x, y) {
    var cols = ['#ffd166', '#8ac926', '#7de2d1', '#ff8fab', '#b8a9ff', '#ffffff'];
    for (var i = 0; i < n; i++) {
      live.bubbles.push({
        x: (x != null ? x : 200 + Math.random() * 360) + (Math.random() - 0.5) * 60,
        y: (y != null ? y : 240 + Math.random() * 120) + (Math.random() - 0.5) * 30,
        r: 7 + Math.random() * 18,
        vy: 1.1 + Math.random() * 1.9,
        alpha: 0.92,
        color: cols[Math.floor(Math.random() * cols.length)],
        ph: Math.random() * 6
      });
    }
    SFX.bubble();
  }

  function openLiveStage() {
    var sprite = extractTrimmedSprite();
    if (!sprite) {
      toast('画板还是空的呢！先画几笔，或点下方「🌊 彩虹海马」一键起稿再施展魔法 ✨');
      SFX.wrong();
      return;
    }
    live.sprite = sprite;
    live.active = true;
    live.bubbles = [];
    live.target = null;
    live.creatures = [
      { x: 260, y: 225, tx: 260, ty: 225, size: 175, phase: 0, dir: 1 },
      { x: 520, y: 185, tx: 520, ty: 185, size: 112, phase: 2.2, dir: -1 }
    ];
    $('[data-doodle-draw]').classList.add('is-hidden');
    $('[data-doodle-live]').classList.remove('is-hidden');
    var drawBtn = $('[data-doodle-view="draw"]');
    if (drawBtn) drawBtn.classList.remove('is-on');
    SFX.sparkle();
    addStars(1, true);
    spawnLiveBubbles(16, 380, 240);
    toast('✨ 复活成功！' + kidName + ' 的画带着迷你双胞胎游起来啦 ⭐');
    speak('哇！' + kidName + '画的小家伙复活啦！点一点水面让它游过来吐泡泡！', 'zh-CN');
  }

  function backToDraw() {
    live.active = false;
    $('[data-doodle-live]').classList.add('is-hidden');
    $('[data-doodle-draw]').classList.remove('is-hidden');
    var drawBtn = $('[data-doodle-view="draw"]');
    if (drawBtn) drawBtn.classList.add('is-on');
    SFX.tap();
  }

  function drawLiveLoop(ts) {
    if (live.canvas && live.ctx && live.active && activeTab === 'doodle') {
      var g = live.ctx;
      var W = live.canvas.width, H = live.canvas.height;
      var sc = SCENES[live.scene % SCENES.length];
      var t = ts / 1000;

      // 渐变背景
      var grad = g.createLinearGradient(0, 0, 0, H);
      grad.addColorStop(0, sc.top);
      grad.addColorStop(0.55, sc.mid);
      grad.addColorStop(1, sc.bot);
      g.fillStyle = grad;
      g.fillRect(0, 0, W, H);

      // 阳光透射光束（海底 / 草地）
      if (live.scene % SCENES.length !== 2) {
        g.save();
        g.fillStyle = 'rgba(255, 255, 255, .09)';
        for (var r = 0; r < 4; r++) {
          var rx = 120 + r * 175 + Math.sin(t * 0.7 + r) * 26;
          g.beginPath();
          g.moveTo(rx, 0); g.lineTo(rx + 65, 0); g.lineTo(rx + 150, H); g.lineTo(rx + 40, H);
          g.closePath(); g.fill();
        }
        g.restore();
      }

      // 海草摇摆（海底场景）
      if (live.scene % SCENES.length === 0) {
        g.strokeStyle = 'rgba(84, 214, 178, .55)';
        g.lineWidth = 10;
        g.lineCap = 'round';
        [70, 110, 650, 695].forEach(function (sx, idx) {
          g.beginPath();
          g.moveTo(sx, H);
          g.quadraticCurveTo(sx + Math.sin(t * 1.8 + idx) * 22, H - 70, sx + Math.cos(t * 1.5 + idx) * 18, H - 135 - (idx % 2) * 30);
          g.stroke();
        });
      }

      // 场景漂浮装饰
      g.font = '26px serif';
      for (var i = 0; i < 8; i++) {
        var dx = ((i * 113 + t * (12 + i * 2.5)) % (W + 70)) - 35;
        var dy = 56 + (i * 49) % (H - 130) + Math.sin(t * 1.4 + i) * 10;
        g.globalAlpha = 0.45;
        g.fillText(sc.deco[i % sc.deco.length], dx, dy);
        g.globalAlpha = 1;
      }

      // 大小两只画作精灵：自然巡游 + 响应点击游过来 + 碰头动画
      var big = live.creatures[0];
      var small = live.creatures[1];
      if (big && small && live.sprite) {
        if (live.bumpAnim > 0) {
          live.bumpAnim = Math.max(0, live.bumpAnim - 0.018);
          var pull = Math.sin(live.bumpAnim * Math.PI);
          big.tx = 260 + pull * 82;
          big.ty = 225;
          small.tx = 510 - pull * 82;
          small.ty = 220;
        } else if (live.target) {
          big.tx = live.target.x;
          big.ty = live.target.y;
          small.tx = Math.max(80, Math.min(W - 80, live.target.x + 128));
          small.ty = Math.max(70, Math.min(H - 70, live.target.y - 42));
        } else {
          big.tx = W * 0.36 + Math.sin(t * 0.85) * 105;
          big.ty = H * 0.52 + Math.cos(t * 1.15) * 58;
          small.tx = W * 0.65 + Math.cos(t * 0.95) * 105;
          small.ty = H * 0.44 + Math.sin(t * 1.3) * 56;
        }

        [big, small].forEach(function (cr) {
          var dx = cr.tx - cr.x;
          var dy = cr.ty - cr.y;
          cr.x += dx * 0.05;
          cr.y += dy * 0.05;
          if (Math.abs(dx) > 2) cr.dir = dx >= 0 ? 1 : -1;

          var ratio = live.sprite.width / Math.max(1, live.sprite.height);
          var dw = ratio >= 1 ? cr.size : cr.size * ratio;
          var dh = ratio >= 1 ? cr.size / ratio : cr.size;

          g.save();
          g.translate(cr.x, cr.y + Math.sin(t * 3 + cr.phase) * 8);
          g.rotate(Math.sin(t * 2.2 + cr.phase) * 0.1);
          var sx = (1 + Math.sin(t * 3.4 + cr.phase) * 0.045) * cr.dir;
          var sy = 1 - Math.sin(t * 3.4 + cr.phase) * 0.04;
          g.scale(sx, sy);
          g.shadowColor = 'rgba(255, 246, 200, .65)';
          g.shadowBlur = 18;
          g.drawImage(live.sprite, -dw / 2, -dh / 2, dw, dh);
          g.restore();
        });
      }

      // 彩色泡泡上升
      live.bubbles.forEach(function (b) {
        b.y -= b.vy;
        b.x += Math.sin(b.y * 0.04 + b.ph) * 1.1;
        b.alpha -= 0.0022;
        g.globalAlpha = Math.max(0, b.alpha);
        g.strokeStyle = b.color;
        g.lineWidth = 2.4;
        g.beginPath(); g.arc(b.x, b.y, b.r, 0, Math.PI * 2); g.stroke();
        g.fillStyle = 'rgba(255,255,255,.55)';
        g.beginPath(); g.arc(b.x - b.r * 0.32, b.y - b.r * 0.32, b.r * 0.24, 0, Math.PI * 2); g.fill();
        g.globalAlpha = 1;
      });
      live.bubbles = live.bubbles.filter(function (b) { return b.alpha > 0.03 && b.y > -30; });

      // 偶尔自动吐个小泡泡
      if (Math.random() < 0.04 && big) {
        live.bubbles.push({
          x: big.x + big.dir * 38,
          y: big.y - 24,
          r: 6 + Math.random() * 10,
          vy: 1.2 + Math.random(),
          alpha: 0.85,
          color: sc.accent,
          ph: Math.random() * 6
        });
      }
    }
    requestAnimationFrame(drawLiveLoop);
  }
  if (live.canvas) requestAnimationFrame(drawLiveLoop);

  $$('[data-doodle-magic], [data-doodle-magic-2]').forEach(function (b) { b.addEventListener('click', openLiveStage); });
  var drawTabBtn = $('[data-doodle-view="draw"]');
  if (drawTabBtn) drawTabBtn.addEventListener('click', backToDraw);
  var backBtn = $('[data-live-back]');
  if (backBtn) backBtn.addEventListener('click', backToDraw);

  var bubBtn = $('[data-live-bubbles]');
  if (bubBtn) bubBtn.addEventListener('click', function () {
    spawnLiveBubbles(18, live.creatures[0] ? live.creatures[0].x : 380, live.creatures[0] ? live.creatures[0].y : 220);
  });
  var sceneBtn = $('[data-live-scene]');
  if (sceneBtn) sceneBtn.addEventListener('click', function () {
    live.scene = (live.scene + 1) % SCENES.length;
    SFX.chime();
    toast('已切换到「' + SCENES[live.scene].name + '」场景 ✨');
  });
  var bumpBtn = $('[data-live-bump]');
  if (bumpBtn) bumpBtn.addEventListener('click', function () {
    live.target = null;
    live.bumpAnim = 1.0;
    SFX.pop();
    setTimeout(function () {
      spawnLiveBubbles(14, 385, 210);
      SFX.mnote(4);
      toast('💞 大小主角轻轻碰头啦！');
    }, 360);
    speak('轻轻碰碰头！好开心呀！', 'zh-CN');
  });
  var saveBtn = $('[data-live-save]');
  if (saveBtn) saveBtn.addEventListener('click', function () {
    if (!live.canvas) return;
    // 合成带落款的纪念明信片
    var card = document.createElement('canvas');
    card.width = live.canvas.width;
    card.height = live.canvas.height + 64;
    var cg = card.getContext('2d');
    cg.fillStyle = '#fffbf2';
    cg.fillRect(0, 0, card.width, card.height);
    cg.drawImage(live.canvas, 0, 0);
    cg.fillStyle = '#2d241e';
    cg.font = 'bold 20px -apple-system, PingFang SC, sans-serif';
    cg.fillText('✨ ' + kidName + ' 的魔法复活画作 · ' + new Date().toISOString().slice(0, 10), 24, live.canvas.height + 40);
    cg.fillStyle = '#ee6c4d';
    cg.font = 'bold 16px -apple-system, PingFang SC, sans-serif';
    cg.textAlign = 'right';
    cg.fillText('高质量陪伴纪念明信片', card.width - 24, live.canvas.height + 40);
    var a = document.createElement('a');
    a.download = '陪伴明信片-' + kidName + '-' + new Date().toISOString().slice(0, 10) + '.png';
    a.href = card.toDataURL('image/png');
    a.click();
    SFX.right();
    toast('📸 纪念明信片已下载保存！');
  });

  if (live.canvas) {
    live.canvas.addEventListener('pointerdown', function (e) {
      var r = live.canvas.getBoundingClientRect();
      var x = (e.clientX - r.left) * (live.canvas.width / r.width);
      var y = (e.clientY - r.top) * (live.canvas.height / r.height);
      live.target = { x: x, y: y };
      spawnLiveBubbles(9, x, y);
      SFX.mnote(Math.floor(Math.random() * PENTATONIC.length));
      clearTimeout(live._targetTimer);
      live._targetTimer = setTimeout(function () { live.target = null; }, 4000);
    });
  }

  /* =====================================================================
   * 游戏 3：睡前脑筋急转弯 + 亲子晚安故事骰子
   * ===================================================================== */
  var riddle = { list: DATA.riddles.slice(), cat: '全部', idx: 0 };
  function riddleFiltered() {
    return riddle.cat === '全部' ? riddle.list : riddle.list.filter(function (r) { return r.cat === riddle.cat; });
  }
  function riddleRender() {
    var arr = riddleFiltered();
    if (!arr.length) return;
    if (riddle.idx >= arr.length) riddle.idx = 0;
    var item = arr[riddle.idx];
    var set = function (sel, txt) { var el = $(sel); if (el) el.textContent = txt; };
    set('[data-riddle-cat]', item.cat);
    set('[data-riddle-idx]', '第 ' + (riddle.idx + 1) + ' / ' + arr.length + ' 题');
    set('[data-riddle-q]', item.q);
    var hint = $('[data-riddle-hint]');
    if (hint) { hint.textContent = '💡 小提示：' + item.hint; hint.classList.add('is-hidden'); }
    var ansBox = $('[data-riddle-ans-box]');
    if (ansBox) ansBox.classList.add('is-hidden');
    set('[data-riddle-a]', item.a);
    set('[data-riddle-chat]', item.chat);
  }

  $$('[data-rcat]').forEach(function (b) {
    b.addEventListener('click', function () {
      $$('[data-rcat]').forEach(function (x) { x.classList.remove('is-on'); });
      b.classList.add('is-on');
      riddle.cat = b.dataset.rcat;
      riddle.idx = 0;
      riddleRender();
      SFX.tap();
    });
  });
  var rNext = $('[data-riddle-next]');
  if (rNext) rNext.addEventListener('click', function () {
    riddle.idx = (riddle.idx + 1) % riddleFiltered().length;
    riddleRender();
    SFX.tap();
  });
  var rHint = $('[data-riddle-hint-btn]');
  if (rHint) rHint.addEventListener('click', function () {
    var h = $('[data-riddle-hint]');
    if (h) h.classList.toggle('is-hidden');
    SFX.pop();
  });
  var rReveal = $('[data-riddle-reveal]');
  if (rReveal) rReveal.addEventListener('click', function () {
    var ansBox = $('[data-riddle-ans-box]');
    var alreadyOpen = ansBox && !ansBox.classList.contains('is-hidden');
    if (ansBox) ansBox.classList.remove('is-hidden');
    var item = riddleFiltered()[riddle.idx];
    if (item) speak('答案是：' + item.a, 'zh-CN');
    SFX.right();
    if (!alreadyOpen) addStars(1, true);
  });
  var rSpeak = $('[data-riddle-speak]');
  if (rSpeak) rSpeak.addEventListener('click', function () {
    var item = riddleFiltered()[riddle.idx];
    if (item) speak(item.q, 'zh-CN');
  });
  riddleRender();

  // 亲子晚安故事骰子
  var diceRolling = false;
  var rollBtn = $('[data-dice-roll]');
  if (rollBtn) {
    rollBtn.addEventListener('click', function () {
      if (diceRolling) return;
      diceRolling = true;
      var heroes = [
        plushie.emoji + ' ' + kidName + '和' + plushie.name,
        '🌊 彩虹大海马和小海马',
        '🐼 爱吃竹子的小熊猫和' + kidName,
        '🐳 会吐星星泡泡的小蓝鲸',
        '✨ 穿着睡衣的小宇航员' + kidName
      ];
      var slots = [$('[data-dice-hero]'), $('[data-dice-place]'), $('[data-dice-quest]')];
      var pools = [heroes, DATA.storyDice.places, DATA.storyDice.quests];
      var finals = pools.map(function (p) { return p[Math.floor(Math.random() * p.length)] || ''; });
      var ticks = 0;
      var iv = setInterval(function () {
        ticks++;
        SFX.dice();
        slots.forEach(function (el, i) {
          if (!el) return;
          el.parentElement.classList.add('is-rolling');
          el.textContent = ticks < 10 ? pools[i][Math.floor(Math.random() * pools[i].length)] : finals[i];
        });
        if (ticks >= 10) {
          clearInterval(iv);
          slots.forEach(function (el) { if (el) el.parentElement.classList.remove('is-rolling'); });
          diceRolling = false;
          SFX.sparkle();
          speak('今晚的故事主角是' + finals[0] + '，来到了' + finals[1] + '，准备' + finals[2] + '！爸爸或妈妈先讲第一句吧！', 'zh-CN');
        }
      }, 85);
    });
  }
  var diceLogBtn = $('[data-dice-log]');
  if (diceLogBtn) {
    diceLogBtn.addEventListener('click', function () {
      var hero = ($('[data-dice-hero]') || {}).textContent || '';
      var place = ($('[data-dice-place]') || {}).textContent || '';
      var quest = ($('[data-dice-quest]') || {}).textContent || '';
      submitDiary('睡前脑筋急转弯与故事骰', '🌙 甜甜准备入睡', '晚安故事接龙：' + hero + ' 去到「' + place + '」，一起' + quest + '！');
    });
  }

  /* =====================================================================
   * 游戏 4：彩虹泡泡亲子节奏合奏（双人弹儿歌 + 父母录题宝贝回声 + 电脑闯关）
   * ===================================================================== */
  var rhythm = {
    canvas: $('[data-rhythm-canvas]'),
    ctx: null,
    mode: 'free', // 'free' | 'echo' | 'auto'
    pops: [],
    song: -1,
    songIdx: 0,
    echoPhase: 'idle', // 'recording' | 'playing' | 'child'
    sequence: [],
    childIdx: 0,
    autoLevel: 2
  };
  if (rhythm.canvas) rhythm.ctx = rhythm.canvas.getContext('2d');

  function setEchoMsg(txt) {
    var el = $('[data-echo-msg]');
    if (el) el.textContent = txt;
  }

  function flashKey(idx, ms) {
    var k = $('.mkey[data-note="' + idx + '"]');
    if (!k) return;
    k.classList.add('is-hit');
    setTimeout(function () { k.classList.remove('is-hit'); }, ms || 180);
  }

  function spawnMusicBubble(idx) {
    var W = rhythm.canvas ? rhythm.canvas.width : 760;
    var H = rhythm.canvas ? rhythm.canvas.height : 240;
    var cx = W * ((idx + 0.5) / 6);
    for (var j = 0; j < 4; j++) {
      rhythm.pops.push({
        x: cx + (Math.random() - 0.5) * 44,
        y: H - 16,
        vx: (Math.random() - 0.5) * 1.4,
        vy: 1.8 + Math.random() * 2.2,
        r: 10 + Math.random() * 16,
        a: 0.96,
        c: NOTE_COLORS[idx] || '#ffd166',
        note: ['🎵', '🎶', '✨', '⭐'][j % 4]
      });
    }
  }

  function updateSongGuide() {
    $$('.mkey').forEach(function (k) { k.classList.remove('is-guide'); });
    if (rhythm.mode === 'free' && rhythm.song >= 0) {
      var s = DATA.songs[rhythm.song];
      if (s) {
        var nextNote = s.notes[rhythm.songIdx % s.notes.length];
        var key = $('.mkey[data-note="' + nextNote + '"]');
        if (key) key.classList.add('is-guide');
      }
    }
  }

  function playSequenceDemo(seq, doneCb) {
    rhythm.echoPhase = 'playing';
    seq.forEach(function (n, i) {
      setTimeout(function () {
        SFX.mnote(n);
        flashKey(n, 260);
        spawnMusicBubble(n);
      }, 360 + i * 520);
    });
    setTimeout(function () {
      rhythm.echoPhase = 'child';
      rhythm.childIdx = 0;
      if (doneCb) doneCb();
    }, 450 + seq.length * 520);
  }

  function startAutoRound() {
    rhythm.sequence = [];
    for (var i = 0; i < rhythm.autoLevel; i++) {
      rhythm.sequence.push(Math.floor(Math.random() * 6));
    }
    setEchoMsg('⭐ 第 ' + (rhythm.autoLevel - 1) + ' 关（' + rhythm.autoLevel + ' 个音）：先竖起耳朵听一遍…');
    playSequenceDemo(rhythm.sequence, function () {
      setEchoMsg('👉 轮到 ' + kidName + ' 和爸爸/妈妈一起把刚才的 ' + rhythm.sequence.length + ' 个音敲出来！');
    });
  }

  function handleKeyPress(idx) {
    if (rhythm.echoPhase === 'playing') return;
    SFX.mnote(idx);
    flashKey(idx, 150);
    spawnMusicBubble(idx);

    if (rhythm.mode === 'free') {
      if (rhythm.song >= 0) {
        var s = DATA.songs[rhythm.song];
        if (s && s.notes[rhythm.songIdx] === idx) {
          rhythm.songIdx++;
          if (rhythm.songIdx >= s.notes.length) {
            rhythm.songIdx = 0;
            SFX.right();
            addStars(1, true);
            toast('🎉 整首《' + s.name.replace(/^[^\s]+\s/, '') + '》弹完啦！配合超默契 ⭐');
          }
          updateSongGuide();
        }
      }
      return;
    }

    if (rhythm.mode === 'echo' && rhythm.echoPhase === 'recording') {
      if (rhythm.sequence.length < 8) {
        rhythm.sequence.push(idx);
        setEchoMsg('🎬 爸爸/妈妈已敲 ' + rhythm.sequence.length + ' 下（建议 3~5 下），录好后点「轮到宝贝敲！」');
      }
      return;
    }

    if ((rhythm.mode === 'echo' || rhythm.mode === 'auto') && rhythm.echoPhase === 'child') {
      var expected = rhythm.sequence[rhythm.childIdx];
      if (idx === expected) {
        rhythm.childIdx++;
        if (rhythm.childIdx >= rhythm.sequence.length) {
          rhythm.echoPhase = 'idle';
          SFX.right();
          addStars(1, true);
          for (var c = 0; c < 6; c++) spawnMusicBubble(c);
          if (rhythm.mode === 'auto') {
            rhythm.autoLevel = Math.min(6, rhythm.autoLevel + 1);
            setEchoMsg('🎉 全对啦！太棒了！点「开始录题 / 下一轮」挑战 ' + rhythm.autoLevel + ' 个音！');
          } else {
            setEchoMsg('🎉 ' + kidName + ' 全部学对啦！给彼此击个掌 🙌 点「开始录题」再来一轮！');
          }
          toast('🎉 节奏回声全对！点亮一颗陪伴星星 ⭐');
        } else {
          setEchoMsg('✅ 对了 ' + rhythm.childIdx + ' / ' + rhythm.sequence.length + ' 个，继续下一个！');
        }
      } else {
        SFX.wrong();
        rhythm.childIdx = 0;
        setEchoMsg('呀，差一点点！点「再听一遍」，咱们重新敲这一串 ' + rhythm.sequence.length + ' 个音～');
      }
    }
  }

  $$('.mkey').forEach(function (k, idx) {
    k.addEventListener('pointerdown', function (e) {
      e.preventDefault();
      handleKeyPress(idx);
    });
  });

  document.addEventListener('keydown', function (e) {
    if (activeTab !== 'rhythm') return;
    if (document.activeElement && /INPUT|TEXTAREA|SELECT/.test(document.activeElement.tagName)) return;
    var n = parseInt(e.key, 10);
    if (n >= 1 && n <= 6) handleKeyPress(n - 1);
  });

  $$('[data-rhythm-mode]').forEach(function (b) {
    b.addEventListener('click', function () {
      $$('[data-rhythm-mode]').forEach(function (x) { x.classList.remove('is-on'); });
      b.classList.add('is-on');
      rhythm.mode = b.dataset.rhythmMode;
      rhythm.sequence = [];
      rhythm.childIdx = 0;
      var songBar = $('[data-song-bar]');
      var echoBar = $('[data-echo-bar]');
      var handoverBtn = $('[data-echo-handover]');
      if (songBar) songBar.classList.toggle('is-hidden', rhythm.mode !== 'free');
      if (echoBar) echoBar.classList.toggle('is-hidden', rhythm.mode === 'free');
      if (handoverBtn) handoverBtn.classList.toggle('is-hidden', rhythm.mode === 'auto');

      if (rhythm.mode === 'echo') {
        rhythm.echoPhase = 'recording';
        setEchoMsg('🎬 爸爸/妈妈先敲 3~5 个琴键，再点「录好了，轮到宝贝敲！」');
      } else if (rhythm.mode === 'auto') {
        rhythm.autoLevel = 2;
        startAutoRound();
      } else {
        rhythm.echoPhase = 'idle';
        updateSongGuide();
      }
      SFX.tap();
    });
  });

  $$('[data-song]').forEach(function (b) {
    b.addEventListener('click', function () {
      $$('[data-song]').forEach(function (x) { x.classList.remove('is-on'); });
      b.classList.add('is-on');
      rhythm.song = parseInt(b.dataset.song, 10);
      rhythm.songIdx = 0;
      updateSongGuide();
      SFX.tap();
    });
  });

  var echoStart = $('[data-echo-start]');
  if (echoStart) echoStart.addEventListener('click', function () {
    if (rhythm.mode === 'auto') {
      startAutoRound();
    } else {
      rhythm.sequence = [];
      rhythm.childIdx = 0;
      rhythm.echoPhase = 'recording';
      setEchoMsg('🎬 正在录题：爸爸/妈妈请敲 3~5 个琴键…');
      SFX.tap();
    }
  });
  var echoHandover = $('[data-echo-handover]');
  if (echoHandover) echoHandover.addEventListener('click', function () {
    if (!rhythm.sequence.length) {
      toast('爸爸/妈妈先敲几个琴键出题哦！');
      SFX.wrong();
      return;
    }
    setEchoMsg('🔊 先示范一遍，准备交给 ' + kidName + '…');
    playSequenceDemo(rhythm.sequence, function () {
      setEchoMsg('👉 轮到 ' + kidName + ' 照样敲出这 ' + rhythm.sequence.length + ' 个音！');
    });
  });
  var echoReplay = $('[data-echo-replay]');
  if (echoReplay) echoReplay.addEventListener('click', function () {
    if (!rhythm.sequence.length) { toast('还没有题目呢，先点「开始录题 / 下一轮」'); return; }
    playSequenceDemo(rhythm.sequence, function () {
      setEchoMsg('👉 再试一次！敲出刚才的 ' + rhythm.sequence.length + ' 个音～');
    });
  });

  function drawRhythmLoop(ts) {
    if (rhythm.canvas && rhythm.ctx && activeTab === 'rhythm') {
      var g = rhythm.ctx;
      var W = rhythm.canvas.width, H = rhythm.canvas.height;
      var t = ts / 1000;

      var grad = g.createLinearGradient(0, 0, 0, H);
      grad.addColorStop(0, '#1c2340');
      grad.addColorStop(1, '#313a66');
      g.fillStyle = grad;
      g.fillRect(0, 0, W, H);

      // 背景微光星点
      for (var s = 0; s < 18; s++) {
        g.fillStyle = 'rgba(255, 232, 160, ' + (0.2 + Math.sin(t * 2 + s) * 0.16) + ')';
        g.beginPath();
        g.arc((s * 89 + 20) % W, (s * 43 + 22) % (H - 40), 2.2, 0, Math.PI * 2);
        g.fill();
      }

      // 音乐泡泡与音符
      rhythm.pops.forEach(function (p) {
        p.x += p.vx + Math.sin(p.y * 0.05) * 0.5;
        p.y -= p.vy;
        p.a -= 0.011;
        g.globalAlpha = Math.max(0, p.a);
        g.strokeStyle = p.c;
        g.lineWidth = 2.6;
        g.beginPath(); g.arc(p.x, p.y, p.r, 0, Math.PI * 2); g.stroke();
        g.font = Math.round(p.r * 1.15) + 'px serif';
        g.textAlign = 'center'; g.textBaseline = 'middle';
        g.fillText(p.note, p.x, p.y);
        g.globalAlpha = 1;
      });
      rhythm.pops = rhythm.pops.filter(function (p) { return p.a > 0.02 && p.y > -30; });

      // 顶部温馨引导
      g.fillStyle = 'rgba(255, 255, 255, .8)';
      g.font = 'bold 14.5px -apple-system, PingFang SC, sans-serif';
      g.textAlign = 'center';
      if (rhythm.mode === 'free') {
        g.fillText('👈 爸爸/妈妈弹 1–3 号键    ·    ' + kidName + ' 弹 4–6 号键 👉', W / 2, 28);
      } else if (rhythm.mode === 'echo') {
        g.fillText('🦜 父母先敲一串旋律 → 宝贝照样回声敲回来！', W / 2, 28);
      } else {
        g.fillText('⭐ 听音闯关 · 当前挑战长度：' + rhythm.autoLevel + ' 个音', W / 2, 28);
      }
    }
    requestAnimationFrame(drawRhythmLoop);
  }
  if (rhythm.canvas) requestAnimationFrame(drawRhythmLoop);

  /* =====================================================================
   * 面板 5：家庭陪伴时光日记（api/diary）
   * ===================================================================== */
  var moodPick = DATA.moods[0] || '🌟 玩得超开心';
  $$('[data-mood]').forEach(function (b) {
    b.addEventListener('click', function () {
      $$('[data-mood]').forEach(function (x) { x.classList.remove('is-on'); });
      b.classList.add('is-on');
      moodPick = b.dataset.mood;
      SFX.tap();
    });
  });

  function renderDiary(entries, serverStars) {
    if (typeof serverStars === 'number' && serverStars > starTotal) {
      starTotal = serverStars;
      try { localStorage.setItem('cg:stars', String(starTotal)); } catch (e) {}
      renderStars();
    }
    var list = $('[data-diary-list]');
    var count = $('[data-diary-count]');
    if (count) count.textContent = '共 ' + entries.length + ' 条记录';
    if (!list) return;
    list.innerHTML = '';
    if (!entries.length) {
      var empty = document.createElement('li');
      empty.className = 'diary-empty';
      empty.textContent = '还没有记录呢——玩完一局小游戏，盖下第一枚陪伴印章吧！';
      list.appendChild(empty);
      return;
    }
    entries.forEach(function (e) {
      var li = document.createElement('li');
      li.className = 'diary-item';
      var top = document.createElement('div');
      top.className = 'diary-item-top';
      var b = document.createElement('strong');
      b.textContent = (e.game || '陪伴时光') + ' · ' + (e.mood || '');
      var s = document.createElement('span');
      s.textContent = (e.kid || '') + ' · ' + (e.time || '');
      top.appendChild(b);
      top.appendChild(s);
      var p = document.createElement('p');
      p.textContent = e.note || '';
      li.appendChild(top);
      li.appendChild(p);
      list.appendChild(li);
    });
  }

  function loadDiary() {
    if (!diaryUrl) return;
    fetch(diaryUrl).then(function (r) { return r.json(); }).then(function (j) {
      if (j && j.ok) renderDiary(j.entries || [], j.stars);
    }).catch(function () {});
  }

  function submitDiary(game, mood, note) {
    if (!diaryUrl) return;
    fetch(diaryUrl, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ kid: kidName, game: game, mood: mood || moodPick, note: note || '' })
    }).then(function (r) { return r.json(); }).then(function (j) {
      if (j && j.ok) {
        renderDiary(j.entries || [], j.stars);
        var msg = $('[data-diary-msg]');
        if (msg) {
          msg.textContent = '⭐ 已盖上今天的陪伴印章！';
          setTimeout(function () { msg.textContent = ''; }, 3000);
        }
        SFX.right();
        addStars(1, false);
        toast('⭐ 陪伴日记已保存，点亮一颗星星！');
      } else {
        toast((j && j.msg) || '保存失败，请稍后再试');
      }
    }).catch(function () { toast('网络开小差了，稍后再试一次'); });
  }

  var diaryForm = $('[data-diary-form]');
  if (diaryForm) {
    diaryForm.addEventListener('submit', function (e) {
      e.preventDefault();
      var game = diaryForm.elements.game.value;
      var note = diaryForm.elements.note.value.trim();
      submitDiary(game, moodPick, note);
      diaryForm.elements.note.value = '';
    });
  }

  refreshPersonalCopy();
  loadDiary();
})();
