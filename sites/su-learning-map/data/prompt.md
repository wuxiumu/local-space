【① 安装：整段复制给支持 Agent Skills 的 Agent（原文「如果你现在就想带走」）】
请帮我安装这个 GitHub 仓库里的 `su-learning-map` Skill：
https://github.com/doublesq97-ui/su-learning-map/tree/main/su-learning-map
安装完成后，请告诉我：
1. 安装到了哪里；
2. 如何快速调用；
3. 第一次使用需要准备什么材料；
4. 给我一条可以直接替换内容的最短调用示例。

【② 简版调用（安装后可直接用）】
$su-learning-map
主题：[填写]
材料：[文件、目录或 URL]
交付：[完整流程 / 仅私有语料 / 仅 Skill / 仅学习地图]
联网：[需要 / 不需要 / 你判断]
Cloudflare Pages：[部署 / 暂不部署]

【③ 完整约束调用（需要完整规则时）】
请读取并执行 su-learning-map Skill。
当前主题：【填写】
当前材料：【附文件、目录或 URL】
目标学习者：【填写；未填写时根据材料与使用场景推断】
交付范围：【完整流程 / 仅私有语料 / 仅 Skill / 仅学习地图】
联网补充：【需要 / 不需要 / 你判断】
Cloudflare Pages：【部署 / 暂不部署】
直接按 Skill、references、scripts 和 assets 中的默认规则执行。不要复述完整规则，也不要要求我重复确认已经明确的信息。
只有在以下情况暂停：
1. 材料缺失或证据质量不足，无法达到当前交付范围；
2. 会覆盖或实质修改一个已有 Skill；
3. 需要改变公开 / 私有边界；
4. 部署需要新增付费资源、认证方式或尚未授权的外部写操作。
完成时报告：产物位置、证据范围、推断边界、桌面与手机验证、公开状态、部署状态和下一个验证案例。

【④ 部署台账提示词（交给 AI 建立 Cloudflare Pages 项目台账）】
请为本次 Cloudflare Pages 部署建立一份项目台账。
至少记录：项目用途、归属主体、环境、Cloudflare 资源名称、公开地址、代码真源、部署方式、公开或认证状态、当前状态、部署日期、验证日期、验证证据和下一动作。
先检查公开包是否误含 PDF、私有语料、环境变量或凭据。Secret 只记录名称和是否配置，不得记录值。
只有在生产 URL、CSS、JavaScript、数据文件、桌面与手机页面以及关键交互全部验证后，才把状态标记为“已验证”。

【⑤ 最短部署路线（原文命令，非提示词）】
npx wrangler login
npx wrangler pages project create
npx wrangler pages deploy
