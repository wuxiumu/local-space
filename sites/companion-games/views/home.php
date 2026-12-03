<?php
/**
 * 陪伴系列 HTML5 亲子小游戏主页面（4 款双向互动小游戏 + 陪伴日记与 516 周末提醒）
 *
 * @var array $site
 */
$games = proto_data($site, 'games');
$gamesJson = json_encode($games, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$gamesJson = str_replace('</', '<\/', (string)$gamesJson);
$diaryApi = proto_url($site, 'api/diary');
?>

<section class="arcade" data-arcade data-diary-url="<?= h($diaryApi) ?>">
  <!-- 顶部亲子定制栏 -->
  <header class="family-bar">
    <div class="family-left">
      <div class="family-title-wrap">
        <span class="kicker-pill">陪伴系列 · 亲子面对面 HTML5 小游戏</span>
        <h1>和孩子一起玩出「高质量陪伴」</h1>
      </div>
      <div class="family-controls">
        <label class="kid-input-wrap">
          <span>宝贝小名</span>
          <input type="text" maxlength="10" value="七七" data-kid-name aria-label="宝贝小名">
        </label>
        <div class="plushie-pick" role="group" aria-label="选择陪伴玩偶">
          <?php foreach ($games['plushies'] as $i => $p): ?>
          <button type="button" class="plushie-btn<?= $i === 0 ? ' is-on' : '' ?>" data-plushie="<?= h($p['id']) ?>" title="<?= h($p['name']) ?>">
            <span><?= h($p['emoji']) ?></span>
            <small><?= h($p['short']) ?></small>
          </button>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
    <div class="family-right">
      <div class="star-counter" title="亲子一起点亮的陪伴星星">
        <span>⭐ 陪伴星星</span>
        <strong data-star-total>0</strong>
      </div>
      <div class="util-btns">
        <button type="button" class="pill-toggle is-on" data-sound-toggle aria-pressed="true">🔊 声音开</button>
        <button type="button" class="pill-toggle" data-night-toggle aria-pressed="false">🌙 睡前护眼</button>
      </div>
    </div>
  </header>

  <!-- 5 个游戏切换标签 -->
  <nav class="game-tabs" role="tablist" aria-label="选择陪伴小游戏">
    <button type="button" class="gtab is-on" role="tab" aria-selected="true" data-tab="zoo">
      <i aria-hidden="true">🦁</i>
      <span><b>玩偶动物园</b><small>双语对话 · 听音找动物</small></span>
    </button>
    <button type="button" class="gtab" role="tab" aria-selected="false" data-tab="doodle">
      <i aria-hidden="true">🎨</i>
      <span><b>会动的小画板</b><small>彩泥涂鸦 · 一键游海底</small></span>
    </button>
    <button type="button" class="gtab" role="tab" aria-selected="false" data-tab="riddle">
      <i aria-hidden="true">🌙</i>
      <span><b>睡前急转弯</b><small>24 谜题 · 故事接龙骰</small></span>
    </button>
    <button type="button" class="gtab" role="tab" aria-selected="false" data-tab="rhythm">
      <i aria-hidden="true">🎵</i>
      <span><b>彩虹节奏合奏</b><small>马林巴你敲我学 · 弹儿歌</small></span>
    </button>
    <button type="button" class="gtab" role="tab" aria-selected="false" data-tab="diary">
      <i aria-hidden="true">⭐</i>
      <span><b>陪伴时光日记</b><small>打卡徽章 · 516 周末</small></span>
    </button>
  </nav>

  <!-- ==================== 游戏 1：玩偶双语动物园 ==================== -->
  <section class="panel is-show" data-panel="zoo" role="tabpanel">
    <div class="panel-head">
      <div>
        <h2>🦁 玩偶双语动物园剧场</h2>
        <p data-zoo-greeting>和七七最爱的小黄虎 Sunny 一起认动物、听英文、摸摸动物触发魔法动画！</p>
      </div>
      <div class="mode-switch">
        <button type="button" class="toy-btn toy-teal is-on" data-zoo-mode="explore">🌿 剧场探索</button>
        <button type="button" class="toy-btn toy-amber" data-zoo-mode="quiz">🎯 听音找动物</button>
      </div>
    </div>

    <!-- 探索模式 -->
    <div class="zoo-explore" data-zoo-explore>
      <div class="stage-wrap">
        <canvas class="stage-canvas" width="760" height="420" data-zoo-canvas aria-label="玩偶动物园互动舞台"></canvas>
        <div class="subtitle-bar" data-zoo-subtitle>
          <p class="sub-en" data-zoo-en>Look! A cute panda! It is eating bamboo!</p>
          <p class="sub-zh" data-zoo-zh>快看！一只可爱的大熊猫！它正在咔嚓咔嚓吃竹子呢！</p>
        </div>
      </div>

      <div class="zoo-actions">
        <button type="button" class="toy-btn toy-coral" data-zoo-interact>✨ 喂它一根嫩竹子 🎋</button>
        <button type="button" class="toy-btn toy-teal" data-zoo-speak-en>🔊 慢速英文跟读</button>
        <button type="button" class="toy-btn toy-cream" data-zoo-speak-zh>🗣️ 听中文故事</button>
        <button type="button" class="toy-btn toy-purple" data-zoo-next>➡️ 下一只动物</button>
      </div>

      <div class="animal-strip" data-animal-strip role="list" aria-label="动物列表"></div>

      <aside class="parent-prompt">
        <span class="pp-badge">👨‍👧 亲子双向互动提示</span>
        <p data-zoo-parent-prompt>问问孩子：除了绿竹子，你还想请大熊猫尝尝哪道你最喜欢的菜？</p>
      </aside>
    </div>

    <!-- 听音找动物挑战模式 -->
    <div class="zoo-quiz is-hidden" data-zoo-quiz>
      <div class="quiz-banner">
        <p class="quiz-kicker">听一听玩偶在找哪位动物好朋友？</p>
        <h3 data-quiz-question>Where is the cute Panda?</h3>
        <div class="quiz-btns">
          <button type="button" class="toy-btn toy-teal" data-quiz-replay>🔊 再听一遍英文</button>
          <button type="button" class="toy-btn toy-cream" data-quiz-skip>🔄 换一题</button>
        </div>
        <p class="quiz-score">本轮已答对 <strong data-quiz-score>0</strong> 题</p>
      </div>
      <div class="quiz-grid" data-quiz-grid></div>
    </div>
  </section>

  <!-- ==================== 游戏 2：会动的小画板 · 魔法复活室 ==================== -->
  <section class="panel" data-panel="doodle" role="tabpanel">
    <div class="panel-head">
      <div>
        <h2>🎨 会动的小画板 · 魔法复活室</h2>
        <p>灵感来自「彩虹海马变 10 秒动画」：一起在画板涂鸦，点一下施展魔法，让画作和它的迷你双胞胎游进海底吐泡泡！</p>
      </div>
      <div class="mode-switch">
        <button type="button" class="toy-btn toy-amber is-on" data-doodle-view="draw">✏️ 画画板</button>
        <button type="button" class="toy-btn toy-coral" data-doodle-magic>✨ 让画动起来！</button>
      </div>
    </div>

    <!-- 画画阶段 -->
    <div class="doodle-draw-area" data-doodle-draw>
      <div class="codraw-banner">
        <span>👨‍👧 你画一笔、我画一笔：</span>
        <strong data-codraw-tip>宝贝先画一个圆圆的小脑袋，爸爸/妈妈来帮它添上卷卷的彩虹尾巴！</strong>
        <button type="button" class="mini-link" data-codraw-next>换一个创意提示 ↻</button>
      </div>

      <div class="doodle-toolbar">
        <div class="tool-group" role="group" aria-label="画笔模式">
          <button type="button" class="tool-chip is-on" data-brush="clay">🖍️ 3D 彩泥笔</button>
          <button type="button" class="tool-chip" data-brush="rainbow">🌈 彩虹魔法笔</button>
          <button type="button" class="tool-chip" data-brush="stamp">✨ 星星泡泡章</button>
        </div>
        <div class="tool-group colors" role="group" aria-label="画笔颜色" data-color-bar></div>
        <div class="tool-group" role="group" aria-label="画笔粗细">
          <button type="button" class="tool-chip" data-size="10">细</button>
          <button type="button" class="tool-chip is-on" data-size="20">中</button>
          <button type="button" class="tool-chip" data-size="34">粗</button>
        </div>
      </div>

      <div class="doodle-canvas-box">
        <canvas class="draw-canvas" width="760" height="440" data-draw-canvas aria-label="亲子魔法涂鸦画板"></canvas>
      </div>

      <div class="doodle-bottom-bar">
        <div class="stencil-group">
          <span class="bar-label">一键起稿描红：</span>
          <button type="button" class="tool-chip" data-stencil="seahorse">🌊 彩虹海马</button>
          <button type="button" class="tool-chip" data-stencil="whale">🐳 微笑小鲸</button>
          <button type="button" class="tool-chip" data-stencil="butterfly">🦋 彩色蝴蝶</button>
          <button type="button" class="tool-chip" data-stencil="sun">☀️ 笑脸太阳</button>
        </div>
        <div class="doodle-edit-btns">
          <button type="button" class="toy-btn toy-cream" data-doodle-undo>↩️ 撤销一步</button>
          <button type="button" class="toy-btn toy-cream" data-doodle-clear>🗑️ 清空重画</button>
          <button type="button" class="toy-btn toy-coral" data-doodle-magic-2>✨ 施展复活魔法！</button>
        </div>
      </div>
    </div>

    <!-- 复活舞台阶段 -->
    <div class="doodle-live-area is-hidden" data-doodle-live>
      <div class="stage-wrap">
        <canvas class="stage-canvas" width="760" height="440" data-live-canvas aria-label="手绘画复活海底动画舞台"></canvas>
        <div class="live-hint-pill">👆 点击画面任意位置，召唤画作游过来并吐出彩色音乐泡泡！</div>
      </div>
      <div class="zoo-actions">
        <button type="button" class="toy-btn toy-teal" data-live-bubbles>🫧 吐一串大泡泡</button>
        <button type="button" class="toy-btn toy-purple" data-live-scene>🌊 切换场景（海底 / 草地 / 星空）</button>
        <button type="button" class="toy-btn toy-amber" data-live-bump>💞 大小主角轻轻碰头</button>
        <button type="button" class="toy-btn toy-cream" data-live-back>✏️ 返回继续加一笔</button>
        <button type="button" class="toy-btn toy-coral" data-live-save>📸 保存纪念明信片</button>
      </div>
    </div>
  </section>

  <!-- ==================== 游戏 3：睡前脑筋急转弯 + 故事骰子 ==================== -->
  <section class="panel" data-panel="riddle" role="tabpanel">
    <div class="panel-head">
      <div>
        <h2>🌙 睡前脑筋急转弯 · 晚安故事盒</h2>
        <p>柔和暖光不刺眼，睡前 10 分钟关掉短视频，和宝贝猜两道好笑的急转弯，再摇一次故事骰子轮流编一个专属晚安故事。</p>
      </div>
    </div>

    <div class="bedtime-grid">
      <!-- 左：脑筋急转弯 -->
      <div class="riddle-box">
        <div class="riddle-cats" data-riddle-cats role="group" aria-label="急转弯分类">
          <button type="button" class="tool-chip is-on" data-rcat="全部">全部 24 题</button>
          <button type="button" class="tool-chip" data-rcat="动物篇">动物篇</button>
          <button type="button" class="tool-chip" data-rcat="自然篇">自然篇</button>
          <button type="button" class="tool-chip" data-rcat="生活篇">生活篇</button>
          <button type="button" class="tool-chip" data-rcat="奇思妙想">奇思妙想</button>
        </div>

        <article class="riddle-card">
          <div class="riddle-meta">
            <span class="riddle-tag" data-riddle-cat>动物篇</span>
            <span class="riddle-idx" data-riddle-idx>第 1 / 24 题</span>
          </div>
          <h3 class="riddle-q" data-riddle-q>加载中…</h3>
          <p class="riddle-hint is-hidden" data-riddle-hint></p>
          <div class="riddle-answer is-hidden" data-riddle-ans-box>
            <div class="riddle-ans-title">🎉 揭晓答案</div>
            <p class="riddle-ans-text" data-riddle-a></p>
            <div class="riddle-chat">
              <strong>👨‍👧 顺着聊一句：</strong>
              <span data-riddle-chat></span>
            </div>
          </div>
        </article>

        <div class="riddle-btns">
          <button type="button" class="toy-btn toy-cream" data-riddle-speak>🔊 朗读题目</button>
          <button type="button" class="toy-btn toy-amber" data-riddle-hint-btn>💡 给个小提示</button>
          <button type="button" class="toy-btn toy-coral" data-riddle-reveal>👀 揭晓答案</button>
          <button type="button" class="toy-btn toy-teal" data-riddle-next>➡️ 下一题</button>
        </div>
      </div>

      <!-- 右：亲子晚安故事骰子 -->
      <div class="dice-box">
        <h3>🎲 亲子晚安故事骰子</h3>
        <p class="dice-sub">摇出今晚的 3 个魔法元素，爸爸/妈妈说第一句，宝贝接第二句，轮流编出独一无二的晚安故事！</p>

        <div class="dice-slots">
          <div class="dice-slot">
            <small>① 主角</small>
            <strong data-dice-hero>🐯 七七和小黄虎 Sunny</strong>
          </div>
          <div class="dice-slot">
            <small>② 神奇地点</small>
            <strong data-dice-place>☁️ 云朵上的图书馆</strong>
          </div>
          <div class="dice-slot">
            <small>③ 温暖小任务</small>
            <strong data-dice-quest>帮迷路的小海马找到会唱歌的贝壳</strong>
          </div>
        </div>

        <div class="dice-actions">
          <button type="button" class="toy-btn toy-purple" data-dice-roll>🎲 摇出今晚的故事！</button>
          <button type="button" class="toy-btn toy-cream" data-dice-log>⭐ 故事编完啦，记进陪伴日记</button>
        </div>

        <ol class="story-steps">
          <li><b>开场（家长）：</b>「今晚，<em>主角</em>悄悄来到了<em>神奇地点</em>…」</li>
          <li><b>冒险（宝贝）：</b>「突然，它们发现了一件奇怪又好玩的事…」</li>
          <li><b>合作（家长+宝贝）：</b>「咱们一起想办法完成<em>温暖小任务</em>吧！」</li>
          <li><b>晚安（拥抱）：</b>任务完成，大家挥挥手互道晚安，抱一抱睡觉！</li>
        </ol>
      </div>
    </div>
  </section>

  <!-- ==================== 游戏 4：彩虹泡泡亲子节奏合奏 ==================== -->
  <section class="panel" data-panel="rhythm" role="tabpanel">
    <div class="panel-head">
      <div>
        <h2>🎵 彩虹泡泡节奏合奏（马林巴木琴）</h2>
        <p>采用和谐的五声音阶（C-D-E-G-A-C），怎么敲都好听！支持「父母先敲 · 宝贝来学」的真实双向回声，也可同屏照着亮灯一起弹儿歌。</p>
      </div>
      <div class="mode-switch">
        <button type="button" class="toy-btn toy-coral is-on" data-rhythm-mode="free">🎹 双人弹儿歌</button>
        <button type="button" class="toy-btn toy-teal" data-rhythm-mode="echo">🦜 父母敲·宝贝学</button>
        <button type="button" class="toy-btn toy-purple" data-rhythm-mode="auto">⭐ 闯关回声</button>
      </div>
    </div>

    <div class="rhythm-status" data-rhythm-status>
      <div class="song-bar" data-song-bar>
        <span>跟灯弹儿歌：</span>
        <button type="button" class="tool-chip is-on" data-song="-1">自由合奏</button>
        <?php foreach ($games['songs'] as $si => $song): ?>
        <button type="button" class="tool-chip" data-song="<?= $si ?>"><?= h($song['name']) ?></button>
        <?php endforeach; ?>
      </div>
      <div class="echo-bar is-hidden" data-echo-bar>
        <span class="echo-msg" data-echo-msg>爸爸/妈妈请先敲 3~5 个琴键，再点「轮到宝贝来学！」</span>
        <div class="echo-btns">
          <button type="button" class="toy-btn toy-amber" data-echo-start>🎬 开始录题 / 下一轮</button>
          <button type="button" class="toy-btn toy-teal" data-echo-handover>👉 录好了，轮到宝贝敲！</button>
          <button type="button" class="toy-btn toy-cream" data-echo-replay>🔊 再听一遍</button>
        </div>
      </div>
    </div>

    <div class="stage-wrap rhythm-stage-wrap">
      <canvas class="stage-canvas" width="760" height="240" data-rhythm-canvas aria-label="彩虹音乐泡泡舞台"></canvas>
    </div>

    <div class="marimba-keys" data-marimba-keys role="group" aria-label="六色五声音阶马林巴琴键">
      <button type="button" class="mkey k0" data-note="0"><b>Do</b><span>1</span><i>🔴</i></button>
      <button type="button" class="mkey k1" data-note="1"><b>Re</b><span>2</span><i>🟠</i></button>
      <button type="button" class="mkey k2" data-note="2"><b>Mi</b><span>3</span><i>🟡</i></button>
      <button type="button" class="mkey k3" data-note="3"><b>Sol</b><span>4</span><i>🟢</i></button>
      <button type="button" class="mkey k4" data-note="4"><b>La</b><span>5</span><i>🔵</i></button>
      <button type="button" class="mkey k5" data-note="5"><b>Do⁺</b><span>6</span><i>🟣</i></button>
    </div>
    <p class="rhythm-tip">💡 电脑端也支持直接按键盘数字键 <code>1–6</code> 和孩子一人按一半键位双人合奏！</p>
  </section>

  <!-- ==================== 面板 5：陪伴时光日记与 516 周末 ==================== -->
  <section class="panel" data-panel="diary" role="tabpanel">
    <div class="panel-head">
      <div>
        <h2>⭐ 家庭陪伴时光日记</h2>
        <p>每次玩完记下一句话，数据保存在局域网服务端 <code>state/diary.json</code>，爸爸的电脑和妈妈的 iPad 打开都能一起翻看成长足迹。</p>
      </div>
    </div>

    <div class="diary-grid">
      <form class="diary-form" data-diary-form>
        <h3>📝 记下今天的高质量陪伴</h3>
        <div class="form-row">
          <label>今天玩了什么</label>
          <select name="game" data-diary-game>
            <option value="玩偶双语动物园">🦁 玩偶双语动物园</option>
            <option value="会动的小画板">🎨 会动的小画板·魔法复活</option>
            <option value="睡前脑筋急转弯与故事骰">🌙 睡前急转弯与故事骰</option>
            <option value="彩虹泡泡节奏合奏">🎵 彩虹泡泡节奏合奏</option>
            <option value="线下亲子共玩">🤗 放下屏幕的真实陪伴</option>
          </select>
        </div>
        <div class="form-row">
          <label>今日心情贴纸</label>
          <div class="mood-picks" data-mood-picks>
            <?php foreach ($games['moods'] as $mi => $mood): ?>
            <button type="button" class="tool-chip<?= $mi === 0 ? ' is-on' : '' ?>" data-mood="<?= h($mood) ?>"><?= h($mood) ?></button>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="form-row">
          <label for="diary-note">记录宝贝的一句金句或可爱瞬间（选填）</label>
          <textarea id="diary-note" name="note" rows="3" maxlength="200" placeholder="例如：七七画了一只彩虹海马，看到它游进海底吐泡泡时给了我一个大大的啵儿！"></textarea>
        </div>
        <div class="form-actions">
          <button type="submit" class="toy-btn toy-coral">⭐ 盖下今天的陪伴印章</button>
          <span class="diary-msg" data-diary-msg></span>
        </div>
      </form>

      <div class="diary-wall">
        <div class="diary-wall-head">
          <h3>📖 陪伴足迹墙</h3>
          <span class="diary-count" data-diary-count>共 0 条记录</span>
        </div>
        <ul class="diary-list" data-diary-list>
          <li class="diary-empty">还没有记录呢——玩完一局小游戏，盖下第一枚陪伴印章吧！</li>
        </ul>
        <div class="diary-bridge">
          <p><strong>516 周末提醒：</strong>0–18 岁能陪孩子度过的周末只有 516 个，5 岁已经走过近一半。想看完整交互式 516 周末点阵图与 AI 动画实战拆解？</p>
          <a class="toy-btn toy-teal" href="/p/longhai-ai-companion/">打开深度解读站 →</a>
        </div>
      </div>
    </div>
  </section>
</section>

<script id="companion-games-data" type="application/json"><?= $gamesJson ?></script>
