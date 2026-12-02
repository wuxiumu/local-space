# ③ video-publisher：一条视频 → 小红书/抖音/B站/视频号/YouTube 草稿（默认停在发布按钮前）

# 0) 前置：装 Ego Lite（https://lite.ego.app/），在里面登录要用的创作者账号；Node.js 18+

# 1) 安装（Skill 在仓库子目录里，整份拷进宿主 Skill 目录）
git clone https://github.com/oil-oil/video-publisher-skill.git
mkdir -p ~/.codex/skills/video-publisher        # Claude Code 用 ~/.claude/skills/video-publisher
cp -R video-publisher-skill/video-publisher/. ~/.codex/skills/video-publisher/
#    Windows：装到 %USERPROFILE%\.codex\skills\video-publisher，运行 scripts\run-safe-platforms.cmd，参数一致

# 2) 对话里触发（第一次自动进入 onboarding：你有什么账号 → 默认平台 → 素材目录 → 文案/原创声明策略）
#    「使用 $video-publisher，把 /path/to/video.mp4 准备到小红书、抖音、Bilibili 和微信视频号，全部停在发布前。」
#    个人配置落 ~/.config/video-publisher/config.json（不写进 Skill 目录）
#    注意：准备草稿、上传、长期配置都「不算」发布授权，只有本次明确说发布才会点最终按钮

# 3) 生产入口（Agent 会调；手动排查也可以）
node scripts/config.mjs status                  # 先看 onboardingRequired 是否为 true
scripts/run-safe-platforms.sh package.json [task-suffix] [platform...]
#    关键命名参数：
#      --package / --platform / --platforms / --task-suffix
#      --job-id                    中断恢复：沿用原任务空间与已验证回执
#      --operation replace-cover   已 READY 未发布的草稿只换封面（沿用原 --job-id）
#      --operation repost --confirm-new-copy   明确要另发一条新草稿
#      --inspect-only              只读核对页面状态，不做任何修改
#      --await-cover <cover-state.json>        流式等 oil-cover 逐画幅出图，单趟传完封面
#      --close-on-complete         就绪即关浏览器空间（默认留着，方便你去点发布）

# 4) 读命令末尾的结构化摘要
#    ready: true          所有所选平台草稿已验证 —— 你人工扫一眼，自己点发布
#    ready: false         按平台看 blocker / missing / evidencePath，只处理问题平台
#    USER_CONTROL         你接管了浏览器 → 自动化立即全停，需明确指示才继续
#    INPUT_CHANNEL_BROKEN Ego 输入通道断了 → 修好后沿用原 --job-id 恢复未完成平台

# 5) 小红书标题长度口径（内容包拟定规则）：ASCII 算 0.5、其他字符算 1，加权不超过 20
