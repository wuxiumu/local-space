#!/usr/bin/env python3
"""build_su_learning_map.py — 生成 sites/su-learning-map/data/content.json。

原文层（origin=original）直接从 data/raw/article.md 解析，逐字照搬，不手抄；
媒体按原推位置插入本地化文件（media/pipeline.mp4 / naval-map.jpg / word-ring.jpg）。
解读层（origin=interpret）是本站编辑内容，推演处均已标注「本站分析/推演」。
重跑即重建，勿手改 content.json 的原文层。
"""
import json
import re
from pathlib import Path

SITE = Path(__file__).resolve().parent.parent / "sites" / "su-learning-map"
RAW = SITE / "data" / "raw" / "article.md"
OUT = SITE / "data" / "content.json"

URL = "https://x.com/Sukiea1008/status/2087515153357226030"
REPO = "https://github.com/doublesq97-ui/su-learning-map/tree/main/su-learning-map"

MEDIA_MAP = {
    "2087498252107341824": {
        "src": "media/pipeline.mp4", "kind": "video",
        "title": "开场机制动画：把资料，变成可复利的学习系统（8 秒）",
        "caption": "六步沿时间轴点亮：01 知识原料 → 02 证据层 → 03 检索层 → 04 双重产物 → 05 长期沉淀 → 06 持续使用；左侧输入为书籍/课程/人物语料/专业主题，中间 Markdown（页码锚点·私有保存）→ RAG 检索（先找证据再回答）→ 对应 Skill + 学习地图，右侧产出知识资产 → 日常调用（词环/Agent）、网页交付（Cloudflare Pages）、分享/产品化；底部 DIRECT CALL 即 $su-learning-map。",
    },
    "2087498184847450112": {
        "src": "media/naval-map.jpg", "kind": "image",
        "title": "学习地图成品：iPad 与 iPhone 双尺寸实测",
        "caption": "THE NAVALMANACK / COMPLETE：全书学习阅读器 · 40 个概念 · 242 页定位，进度 0/40，主标题「读透宝典，练成自己的判断」，行动按钮「开始学习 · 创造不依赖工时的财富」，完成信号要求写下自己的答案并把概念标记为已掌握。",
    },
    "2087498075640344576": {
        "src": "media/word-ring.jpg", "kind": "image",
        "title": "词环（作者自研 macOS 产品）：提示词轮盘",
        "caption": "AI-2 场景轮盘 8 个槽位：槽位 2 绑定「nav｜纳瓦尔框架路由器」，槽位 7 绑定「学习地图｜完整 Workflow 调用词」，全局快捷键 ⌥⌘（Key 43）呼出；修改自动保存到本机。",
    },
}


def split_original_blocks():
    """解析 article.md：--- 之后按 ## 分节，媒体行/注释转为 media 块，段落逐字。"""
    text = RAW.read_text(encoding="utf-8")
    body = text.split("\n---\n", 1)[1]
    lines = body.split("\n")
    groups, cur = [], []  # ('h', title) | ('p', para) | ('m', media_id)
    def flush():
        if cur and "".join(cur).strip():
            groups.append(("p", " ".join(cur)))
            cur.clear()
    for ln in lines:
        if ln.startswith("## "):
            flush(); groups.append(("h", ln[3:].strip()))
        elif ln.startswith("![media "):
            flush()
            m = re.match(r"!\[media (\d+)\]", ln)
            groups.append(("m", m.group(1)))
        elif ln.startswith("<!-- media_id "):
            flush()
            m = re.match(r"<!-- media_id (\d+)", ln)
            groups.append(("m", m.group(1)))
        elif ln.strip() == "":
            flush()
        else:
            cur.append(ln.strip())
    flush()

    blocks, sec_paras, sec_title, idx = [], [], "开篇｜把第 2 次打开变成习惯", 0
    def close_sec():
        nonlocal sec_paras, idx
        if sec_paras:
            idx += 1
            blocks.append({
                "id": f"o-{idx:02d}", "type": "richtext", "origin": "original",
                "title": sec_title, "paragraphs": sec_paras,
            })
            sec_paras = []
    for kind, val in groups:
        if kind == "h":
            close_sec(); sec_title = val
        elif kind == "p":
            sec_paras.append(val)
        elif kind == "m":
            close_sec()
            meta = MEDIA_MAP.get(val)
            if meta:
                idx += 1
                blocks.append({
                    "id": f"o-{idx:02d}", "type": "media", "origin": "original",
                    "title": "", "src": meta["src"], "kind": meta["kind"],
                    "cap_title": meta["title"], "caption": meta["caption"], "url": URL,
                })
    close_sec()
    return blocks


ORIG = split_original_blocks()

HERO = {
    "kicker": "认知方法论",
    "title": "把一本书变成可调用的学习系统",
    "subtitle": "Su @Sukiea1008 的 X 长文（2026-08-12）：把 242 页《纳瓦尔宝典》PDF 做成能复习、能查证、能调用、能积累、还能产品化的个人知识资产。本站原文图文+视频逐字留档，另附深度解读。",
    "cover": "media/cover.jpg",
    "cover_alt": "把一本书变成学习系统：材料 → 证据 → Skill → 学习地图",
    "actions": [
        {"label": "在 X 上读原文 ↗", "href": URL, "external": True},
        {"label": "GitHub 开源仓库 ↗", "href": REPO, "external": True},
    ],
}

TAKE = {
    "id": "takeaway", "type": "callout", "origin": "interpret",
    "kicker": "30 秒版", "title": "这篇文章在讲什么",
    "body": "作者认为大多数人缺的不是更好的读书摘要，而是「第 2 次打开」。于是把《纳瓦尔宝典》PDF 先做成带页码锚点的私有 Markdown 证据层，再沿同一底座长出两样东西：40 张概念卡 + 6 条路径的学习地图（睡前手机上复习），和一个先判断「框架该不该介入」再调证据的 Skill（遇事调用）。最后用 Cloudflare Pages 免费档部署成静态网页，用自研「词环」把调用词做成快捷键轮盘，整条生产线以 MIT 协议开源。",
    "flow": [
        {"label": "输入", "text": "合法持有的 242 页 PDF（私有，不上公网）"},
        {"label": "生产", "text": "Markdown 证据层 → RAG 检索 → Skill + 学习地图（共享同一份证据底座）"},
        {"label": "输出", "text": "在线学习地图、离线网页源码、可调用 Skill、提示词、脱敏台账模板"},
    ],
}

MECHANISM = {
    "id": "mechanism", "type": "richtext", "origin": "interpret",
    "kicker": "解读 ① · 本站分析", "title": "机制拆解：六个环节各对应一种失效",
    "paragraphs": [
        "原文列了五个痛点。本站把它们读成一句工程判断：摘要失效，是因为它保存的是「一篇文章」，而不是「一种结构」。这条六环节生产线，恰好一环治一种失效——",
        "**Markdown 证据层（PDF→页码锚点）** 治「输出很快却没法验证」：每个结论都留了可回溯的页码通道，引文失真可以回到原页核对，AI 的转述永远排在原文之前。",
        "**RAG 检索** 治「没时间重新进入」：不必每次把整本书塞进上下文，重读成本被「按需取段」替代；上下文恢复这件事从人的意志问题变成检索问题。",
        "**对应 Skill** 治「需要时不知如何调用」：触发条件写进 Skill，「特定知识」「杠杆」「所有权」不再是读过就忘的名词，而是遇到职业与项目问题时会被系统弹出来的分析角度；「不适用时知道闭嘴」则是把失效边界当成产品要求。",
        "**学习地图** 治「看过，却没留下」：一张卡、一个来源、一道必须联系自己生活的题，把「第 2 次打开」从靠自觉降门槛到靠睡前习惯。",
        "**静态交付（Pages）** 治「整理完仍然是散件」：整套资产有了唯一真源——浏览器里随时可达的一份静态页，而不是某次 AI 对话的历史记录。",
        "最值得偷师的是作者「工位与生产线」的架构观（原文）：蒸馏工具是可替换的工位，证据分级、内容结构、公开边界与交付层才是生产线本体。所以本站把这归类为知识工程方法论，而不是读书笔记。",
    ],
}

VS = {
    "id": "routes", "type": "cards", "origin": "interpret",
    "kicker": "解读 ② · 依原文自述", "title": "三条常见路线，作者说为什么不够",
    "cards": [
        {"title": "AI 书籍摘要", "desc": "本站概括作者论点：问题不在摘要质量，在生命周期——存进文件夹后「和原书一起消失」，重进、验证、调用三件事都没解决，于是有了第 11 份摘要还是没第 2 次打开。", "tags": ["摘要", "第 2 次打开"]},
        {"title": "普通 RAG", "desc": "作者点出的越权问题：检索到相似内容 ≠ 有权写成作者的确定观点。这条生产线用五档证据分级（primary / corroborated / external / inference / current）把「谁在说话」标清楚。", "tags": ["证据分级", "引用边界"]},
        {"title": "模仿作者聊天", "desc": "作者的替代方案是「框架顾问」而非人格扮演：先判断这套框架在当前问题里是否适用，有用才调证据，部分有用讲成立条件，价值不大就正常回答——不假装纳瓦尔本人。", "tags": ["不冒充本人", "知道闭嘴"]},
    ],
}

QUOTES = {
    "id": "quotes", "type": "cards", "origin": "original",
    "kicker": "逐字引用", "title": "金句：与原文一字不差",
    "cards": [
        {"quote": "很多人缺的不是再多一份读书摘要，而是第 2 次打开。", "title": "全文的题眼", "desc": "本站注：把「输入过剩」重新定义为「复访缺失」，一个词换掉了整个赛道。"},
        {"quote": "我要的是：平时能一点点学，遇到事能随时调用，重要判断能追溯到来源，不适用时知道闭嘴，而且每次整理都会沉淀成我自己拥有的资产。", "title": "五个要求", "desc": "本站注：这行是全文的需求规格书，后面每节都在兑现其中一条。"},
        {"quote": "读书不应该只留下一个摘要文件。它可以留下一个能复习、能查证、能调用、能积累、还能继续产品化的个人知识资产。", "title": "目标重定义"},
        {"quote": "原材料不可靠，后面的 Skill 只会更稳定地产生错觉。", "title": "证据层第一定律", "desc": "本站注：「更稳定」三个字狠——流水线会把上游的错放大且复现。"},
        {"quote": "检索到相似内容，不代表有权把它写成作者的确定观点。", "title": "RAG 的越权问题"},
        {"quote": "公开的是生产线和可移植成品，不是别人的原料。", "title": "开源与版权边界"},
        {"quote": "所以它们不是竞品，而是工位与生产线的关系。", "title": "与花叔女娲 Skill 的关系", "desc": "本站注：好架构判断——工具可替换，结构才是要害。"},
        {"quote": "读完不是终点，生成摘要也不是。", "title": "收尾"},
    ],
}

BOUNDARY = {
    "id": "boundary", "type": "steps", "origin": "interpret",
    "kicker": "解读 ③ · 适用边界（本站整理）", "title": "什么时候值得上生产线，什么时候别",
    "steps": [
        {"title": "值得上", "desc": "原文的适合人群清单：一本值得反复回看的书；一位有足够一手材料的公众人物；一套长期课程或访谈；一个需要比较多种观点的专业主题；自己积累了多年、准备系统化的行业资料。"},
        {"title": "用不着", "desc": "作者自己劝退：「如果只是想知道一本书大概讲了什么，普通摘要已经够用，不必建一条生产线。」"},
        {"title": "先停手", "desc": "版权、隐私或证据质量不清楚时——作者建议先保留本地版本、缩小公开范围，不要急着公开。"},
        {"title": "成本账", "desc": "本站推演：这是一次「整理工程」而不是「阅读活动」，产出规模跟着证据深度走（242 页 → 40 卡 + 6 路径），材料越薄越撑不起，中等厚度的书可能不值得建全套。"},
    ],
    "tip_label": "判断标准（本站分析）",
    "tip": "生产线价值 ≈ 未来复访次数 × 需要溯源的判断密度，而不是书的厚度。",
}

RISK = {
    "id": "risk", "type": "richtext", "origin": "interpret",
    "kicker": "解读 ④ · 本站分析", "title": "风险与利益相关方",
    "paragraphs": [
        "作者对公开边界写得相当克制（完整 PDF、私有语料、个人笔记、环境变量与 Secret 不进部署目录；台账 Secret 只记名称不记值），但转载站需要点出他未必展开的灰色地带——",
    ],
    "bullets": [
        "**版权**：仓库以 MIT 开源，但 MIT 授权的是「生产线代码」，不是里面的「材料」。三套赠品（纳瓦尔/李笑来/马斯克）都基于第三方书籍与公开资料，作者自述公开层只放「短引用 + 来源定位 + 官方链接」——本站提示：取用赠品时自行核验对应书目的版权与引用比例，方法可用不等于内容可再分发。",
        "**公开即公开**：`*.pages.dev` 无访问控制，作者原话「我没有发链接」不等于「网站有访问控制」。台账与部署前的目录自查不是建议项，是硬闸门。",
        "**利益相关**：文中顺带推介了作者自研产品「词环」（正在筹备上架 Mac App Store）并请求 Star——作者自己已标注「顺带带一嘴」。本站判断：广告与方法主体分离清晰，提示词、台账模板等仍可独立使用，但读者应知道这是内容营销闭环的一部分。",
        "**时效性**：Cloudflare 免费额度数字是作者 2026-08 的自述快照，原文也提醒「额度以后可能变化，部署前应重新查看官方文档」。",
    ],
}

DATA = {
    "id": "data-trust", "type": "cards", "origin": "interpret",
    "kicker": "解读 ⑤ · 本站分析", "title": "数据快照与传播画像",
    "cards": [
        {"title": "收藏 678 ≈ 1.7 × 点赞 401", "desc": "书签显著高于点赞，是典型「工具型收藏帖」曲线：用户没被感动，是想着回头要用。本站推演：这篇的核心受众是 AI 实践者与知识管理者，而非泛读书人群。", "tags": ["快照 2026-12-02"]},
        {"title": "浏览 47,351 · 互动率 ≈ 1%", "desc": "赞+转+评+藏除以浏览约 1.1%；X 长文阅读门槛高，低互动比例属正常区间，收藏端更能代表长尾价值。", "tags": ["传播画像"]},
        {"title": "文风即方法论", "desc": "作者写 Cloudflare 与 ima 时都主动附「以官方文档为准、以后可能变化」的核验提醒——这种自我分级（原文/综合/推断/当前事实）恰是他证据框架的实践，本站认为可信度加分。", "tags": ["证据分级"]},
    ],
}

TOUR = {
    "id": "tour", "type": "gallery", "origin": "interpret",
    "kicker": "原推媒体导览", "title": "四件媒体已本地化（3 图 + 1 视频）",
    "items": [
        {"src": "media/cover.jpg", "title": "封面：把一本书变成学习系统", "caption": "材料→证据→Skill→学习地图 全景图（MIT 开源角标）"},
        {"src": "media/naval-map.jpg", "title": "学习地图双端实测", "caption": "40 概念 · 242 页定位，iPad + iPhone 同内容"},
        {"src": "media/word-ring.jpg", "title": "词环轮盘", "caption": "槽位 2 纳瓦尔路由器 / 槽位 7 完整调用词"},
    ],
}

TOUR_VIDEO = {
    "id": "tour-video", "type": "media", "origin": "interpret",
    "kind": "video", "src": "media/pipeline.mp4",
    "title": "开场机制动画（原推 GIF，已本地化）",
    "caption": "8 秒动画沿六步点亮整条生产线；同一条视频按原文位置也嵌在右侧「原推留档层」开篇。",
    "url": URL,
}

PROMPTS = {
    "id": "prompts", "type": "prompt",
    "kicker": "直接带走", "title": "可复制调用提示词（与原文逐字一致）",
    "file": "prompt.md",
}

TODOS = {
    "id": "todos", "type": "checklist", "origin": "interpret",
    "kicker": "今日清单", "title": "把文章变成今天能做的 7 件事",
    "items": [
        "挑一份值得「第 2 次打开」的材料：先做来源盘点（来源/日期/类型/证据等级/使用限制），不急着总结",
        "为它生成带页码锚点的 Markdown 检索层，PDF 继续作为精确引用的最终依据",
        "把结论分成五类并标注：primary / corroborated / external / inference / current，当前事实写明日期",
        "给 Skill 写清四件事：什么问题触发、调用哪些证据、什么情况下失效、给出可验证的下一步",
        "今晚完成一张概念卡：理解概念 → 回到来源 → 写下一个与自己有关的判断，标记进度",
        "部署前自查目录：没有完整 PDF、私有语料、个人笔记、环境变量与凭据；台账里 Secret 只记录名称和是否配置",
        "想先玩成品：打开 GitHub 仓库看纳瓦尔/李笑来/马斯克三套在线地图，再决定要不要自己跑一套",
    ],
}

SOURCE = {"id": "source", "type": "source", "title": "来源与转载声明"}
FEEDBACK = {"id": "feedback", "type": "feedback", "title": "这篇解读有用吗"}

content = {"hero": HERO, "blocks": [
    TAKE, MECHANISM, VS, QUOTES, BOUNDARY, RISK, DATA, TOUR, TOUR_VIDEO, PROMPTS, TODOS, SOURCE, FEEDBACK, *ORIG,
]}

OUT.write_text(json.dumps(content, ensure_ascii=False, indent=2) + "\n", encoding="utf-8")
orig_n = sum(1 for b in content["blocks"] if b.get("origin") == "original" and b.get("type") == "richtext")
print(f"content.json 已生成：{len(content['blocks'])} 块（原文层 richtext {orig_n} 个 + 媒体 {sum(1 for b in content['blocks'] if b.get('type')=='media')} 个）")
