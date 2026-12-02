# ① Oil Studio：装 App → 接 Agent → 一句话精剪（macOS 15+ Apple 芯片 / Windows 11 x64 Beta）

# 1) 装 App（免费体验，买断 ¥199 / $39，2 台设备 Mac/Windows 互通）
brew install --cask oil-oil/tap/oil-studio
#    或官网下载 dmg：https://studio.oiloil.org

# 2) 装驱动 Skill + oilstudio CLI（三选一，推荐 a）
#   a. App 内：Settings › AI Agent › Install —— 自动装 CLI 并随 App 保持同步
#   b. Mac App Store 版用官方脚本（App 更新后重跑一次）：
curl -fsSL https://studio.oiloil.org/agent/install.sh | sh
#   c. Skills CLI / GitHub 手动链接：
npx skills add oil-oil/oil-studio-skill
git clone https://github.com/oil-oil/oil-studio-skill.git
cd oil-studio-skill
for skill_parent in "$HOME/.agents/skills" "$HOME/.claude/skills" "$HOME/.codex/skills"; do
  mkdir -p "$skill_parent"
  [ -e "$skill_parent/oil-studio" ] || [ -L "$skill_parent/oil-studio" ] ||
    ln -s "$PWD/oil-studio" "$skill_parent/oil-studio"
done
#    以后更新：在克隆目录里 git pull --ff-only

# 3) 验证：输出里出现 app.version 即就绪
oilstudio status

# 4) 对 Agent 说人话（Claude Code / Codex 里任选一句试）：
#    「用 oil-studio 剪掉这个录屏里的重说和停顿」
#    「用 oil-studio 录一段这个网页的操作演示并导出」
#    「校对这个工程的字幕，再生成英文字幕并导出 SRT」

# 5) Agent 背后的调用链（也可手动逐步核对）
oilstudio projects                                             # 找工程
oilstudio context "…/产品演示.oilstudio" --out /tmp/ctx.json   # 读转录+点击轨迹
oilstudio plan submit /tmp/plan.json                           # 提交剪辑方案，App 内确认
#    剪切/缩放方案默认进审阅栏逐条确认；字幕与章节直接生效；一切 ⌘Z 可撤销
#    Agent 自录演示：oilstudio record sources / record start --source window-42
