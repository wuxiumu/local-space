# ② 深化：oil-cover「Agent 自主模式」9 步 SOP（摘自 references/agent-native-flow.md，零 ZenMux key）

# 前提：执行的 Agent 必须同时有【多模态视觉】和【支持传参考图的生图工具（图生图）】
#    Codex 用内置 image_gen 即可；Claude Code 没有生图，这一步要换宿主或改走脚本模式。
#    开跑前必须先完整读一遍 references/cover-rules.md（视觉规范全在那里）。

# 1) 建工作目录（产物永远跟着视频走）
VIDEO_DIR="<视频所在目录>"; VIDEO_STEM="<文件名不含扩展>"; RUN_DIR="$VIDEO_DIR/$VIDEO_STEM.oil-cover"
mkdir -p "$RUN_DIR/frames"

# 2) 取帧/选帧：先看首帧判断是实操界面还是片头；铺 4-8 个候选帧，Agent 逐帧看图挑
ffmpeg -ss <关键秒> -i "$VIDEO" -frames:v 1 "$RUN_DIR/frames/f.jpg"   # 示意：Agent 自行执行
#    选完从原视频抠出该时刻的全分辨率帧；「选了哪帧、为什么」写进 analysis.md

# 3) 内容归因：在 analysis.md 写清 主主题/主产品/承载界面/一眼主语/主证据/辅助证据/可牺牲信息
# 4) 匹配 Logo：查 product-assets.md 与 assets/product-logos/；没有就先找官方透明 PNG 归档再用
# 5) 写方案：先定封面主标题（2 行×3-5 字）→ cover_plan.md → 三画幅各写一份完整 prompt
#    （cover_3x4.prompt.md 等）——生图前必须先把 sidecar 写盘，再调工具

# 6) 生成无人物底图：用宿主自带生图（图生图），每画幅一次独立调用，可三路并行
#    prompt 里写死 exact 3:4 portrait / exact 4:3 horizontal / exact 16:9 horizontal
#    参考图先 view_image 检查再显式传入（Image 1=证据帧，Image 2=Logo；头像绝不进参考图）
#    底图落地为 $RUN_DIR/{3x4,4x3,16x9}.generated-base.png

# 7) 配置启用头像时才做：调项目脚本本地合成（不读 key、不调任何模型）
python3 "$SKILL_DIR/scripts/generate_oil_cover.py" \
  --composite-base "$RUN_DIR/3x4.generated-base.png" \
  --composite-aspect 3x4 \
  --composite-output "$VIDEO_DIR/${VIDEO_STEM}_3x4.png" \
  > "$RUN_DIR/3x4.portrait-composite.json"
#    4x3 / 16x9 同法并行；布局参数固定（3:4 头像宽 55% 起），别为单次任务手调

# 8) 自查质检：按 cover-rules「自动质检和返工」分清 必须修复 vs 审美偏好；
#    底图可用时只重做合成，不重新生图；只重做失败画幅

# 9) 收尾核对：视频旁三张最终图 + <视频名>.oil-cover/ 里 analysis.md、cover_plan.md、
#    三份 .prompt.md、生成记录、无人物底图 是否齐全
