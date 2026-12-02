# ② oil-cover：真实视频帧 → 3:4 / 4:3 / 16:9 三画幅封面（Claude Code / Codex 触发时必须点名 oil-cover）

# 1) 安装
npx skills add oil-oil/oil-cover

# 2) 二选一：脚本模式（要 key）或 Agent 自主模式（零 key）
#   a. 脚本模式（默认）：依赖 Python 3.9+ / ffmpeg / Pillow + ZenMux key
#      （Gemini 3.8 Flash 分析 + gpt-image-2.5-flare 生图）
export ZENMUX_API_KEY="sk-…"
#      或写进 ~/.config/oil-cover/zenmux_api_key / 配置 api_key_file
#   b. Agent 自主模式：仅需带多模态视觉 + 生图工具的 Agent（如 Codex image_gen），
#      零外部依赖零 key；在 ~/.oil-cover/config.json 设 "mode": "agent-native"
#      （设一次以后不再问；完整 SOP 见 references/agent-native-flow.md）

# 3) 脚本模式跑一条视频（标题由 Agent 先提炼：2 行 × 3–5 字，4+4 最佳）
python3 "<Skill 目录>/scripts/generate_oil_cover.py" \
  --video "/path/to/成片.mp4" \
  --title "后台设计 更有质感" \
  --topic "oil-ui 给 AI 编码加设计规范" \
  --subtitle "/path/to/成片.srt"

#    截图/关键帧输入也行：
python3 "<Skill 目录>/scripts/generate_oil_cover.py" \
  --image "/path/to/截图.png" --logo "/path/to/logo.png" --title "标题"

# 4) 常用进阶参数
#   --aspect all|both|3x4|4x3|16x9|"3x4,16x9"  默认 all 三画幅并行
#   --frame-count 12          本地预筛候选帧数（默认 8，越多选帧越准）
#   --scan-fps 2              扫描采样帧率（0=自动：≤5 分钟 2fps，更长 1fps）
#   --candidate-seconds 1,8,24.5  手动指定取帧秒点，跳过预筛
#   --dry-run / --skip-generate   先核对路径与 prompt，再花钱生图
#   --cover-state-file x.json     逐画幅流式写状态，给发布端 --await-cover 用

# 5) 产出（都在视频旁边）
#   最终图：<视频名>_3x4.png / _4x3.png / _16x9.png
#   中间件：<视频名>.oil-cover/（analysis.json、cover_plan.md、.prompt.md、
#           无人物底图、frame_selection_local.json 打分明细）
