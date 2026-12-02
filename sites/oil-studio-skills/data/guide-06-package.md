# ③ 深化：内容包 package.json 与 onboarding（摘自仓库 references/content-package.md、configuration.md）

# —— 首次配置（也可以让 Agent 在对话里代问代写）——
node scripts/config.mjs status                  # onboardingRequired: true 就先配置
node scripts/config.mjs onboard \
  --source-dir "/absolute/video/directory" \
  --available-platform xiaohongshu \            # 实际拥有的账号（可重复）
  --available-platform douyin \
  --platform xiaohongshu \                      # 默认发布子集（可重复；省略=全部已拥有）
  --platform douyin \
  --locale zh-CN \
  --copy-style "清楚、自然、具体、不夸张" \
  --recurring-tag "教程" \
  --douyin-topic "教程" \
  --originality-policy ask_each_run \           # 没明确确认原创=每次都要问
  --check-concurrency 4 --upload-concurrency 4

# —— 内容包五平台基础示例（videoPath 必须本地绝对路径；title 必须存在）——
{
  "videoPath": "/absolute/path/video.mp4",
  "title": "统一标题",
  "xhsTopics": ["主题", "工具", "教程"],
  "douyinDescription": "统一标题",
  "douyinTopics": ["主题", "工具", "教程"],
  "bilibiliDescription": "统一标题",
  "bilibiliTags": ["主题", "工具", "教程"],
  "wechatDescription": "统一标题\n\n#主题 #工具 #教程",
  "wechatTags": ["主题", "工具", "教程"],
  "youtubeDescription": "统一标题",
  "youtubeTags": [],
  "youtubeAudience": "not_made_for_kids",
  "youtubeVisibility": "private",
  "cover": { "uploadCustomCover": false }
}
#    作者口径：只写标题和 tags，不另写平台长文案；删掉未选平台字段即可。
#    小红书标题加权长度 ≤20：ASCII 算 0.5，其他字符算 1；抖音 ≤30；B站 ≤80；YouTube ≤100。

# —— 要传封面时：cover.uploadCustomCover 必须显式 true，且按平台补齐映射 ——
#    小红书 3:4 ｜ 抖音 3:4+4:3 ｜ B站 4:3+16:9 ｜ 视频号 3:4+4:3 ｜ YouTube 16:9
#    路径键：vertical3x4Path / horizontal4x3Path / horizontal16x9Path
#    只换某一个平台的封面 → 用 cover.platforms.<平台> 覆盖，别动共享路径

# —— 排查内容包（不打开任何网页）——
node scripts/check-package.mjs <platform> <package.json>
#    校验失败就修内容包或排除该平台，绝不绕过校验去开创作者页面
