# ④ oil-slide：先画整套设计稿 → 还原成可改字的网页幻灯片 → 原生 .pptx（v0.10.0）

# 1) 安装 Skill（适用于 Claude Code / Codex / Cursor / Antigravity / OpenCode 等）
npx skills add oil-oil/oil-slide
#    或直接把这句话发给能装 Skill 的 Agent：「帮我安装这个 Skill：运行 npx skills add oil-oil/oil-slide」

# 2) 「还原 + 导出」需要的本地依赖（只出设计稿这一步不用装）
pip install python-pptx pillow playwright
playwright install chromium
#    逐页核对 PPTX 效果才需要：LibreOffice 或 macOS Keynote + pdftoppm

# 3) 生图渠道二选一（Agent 首次出图前问你一次，记住后可随时改）
node oil-slide/scripts/oiloil-image.mjs login     # 官方生图：4 积分/张，新账号送 100
node oil-slide/scripts/oiloil-image.mjs balance   # 查余额（需 Node.js 22+）
node oil-slide/scripts/oiloil-image.mjs pref set host      # 固定用 Agent 自带生图（不花积分）
node oil-slide/scripts/oiloil-image.mjs pref set oiloil    # 固定用官方生图（画风更稳）

# 4) 用法：说清主题、场合、页数；有 logo / 官网截图 / 旧 PPT 直接一起发
#    「下周给全公司讲新上线的家庭共享相册，做 6 页内部发布会 PPT。」
#    「初二物理《浮力》课件，10 页，要有实验示意，学生看得懂就行。」
#    「做一组 3:4 竖版小红书图文，5 页，讲周末在家做早午餐，只要图片。」
#    Agent 会先问两三个问题 → 给大纲 + 三个截然不同的画风方向 → 你挑一个再出整套

# 5) 零安装的替代路径
#    网页版：https://slide.oiloil.org （登录即用，16:9 / 3:4 / 9:16 / 1:1，下载 PPTX 或整套图）
#    把本地工作区接给网页版 Agent（只向外连接、不开端口，自动跳过 .git/.env*/私钥）：
npx -y github:oil-oil/oil-slide connect .
#    本地 MCP 模式（Claude Code / Cursor 可配，五个工具 list/read/write/delete/move）：
#    "command": "npx", "args": ["-y", "github:oil-oil/oil-slide", "connect", "/path/to/工作区", "--mcp-stdio"]
#    DeepSeek Harness 插件：dsh plugin --profile web add "github:oil-oil/oil-slide#path:/dsh-plugin"
