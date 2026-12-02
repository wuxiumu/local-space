#!/usr/bin/env python3
"""build_ai_management.py — 从 sites/ai-management/data/raw/article.md 生成 data/content.json。

原文 9 节按标题切段（转载块 origin=original），与手写解读块合并成页面顺序。
重跑安全：只覆盖 content.json，不动 raw / source.json。
用法: python3 -I scripts/build_ai_management.py
"""
import json
import re
import sys

ROOT = "sites/ai-management"
SRC = f"{ROOT}/data/raw/article.md"
DST = f"{ROOT}/data/content.json"

# ---------- 原文切节 ----------
text = open(SRC, encoding="utf-8").read()
# 元信息头（# 标题 + 作者/链接/快照 + ---）之后才是正文
body = re.split(r"^---\s*$", text, maxsplit=1, flags=re.M)[1]

# 章节标题 → (块id, kicker, 展示标题)
CHAPTERS = {
    "一": ("ch1", "第一节", "智能与人类的脱节"),
    "二": ("ch2", "第二节", "从 3 个到 3000 个"),
    "三": ("ch3", "第三节", "定义问题的能力"),
    "四": ("ch4", "第四节", "拆开复杂世界的能力"),
    "五": ("ch5", "第五节", "建立真值的能力"),
    "六": ("ch6", "第六节", "配置智能的能力"),
    "七": ("ch7", "第七节", "把判断编译成制度的能力"),
    "八": ("ch8", "第八节", "管理的终局是治理"),
}
END = ("chend", "尾声", "没有教科书的一代人")

sections = []  # (heading or None, [paragraphs])
cur_head, cur_paras = None, []
for raw in body.splitlines():
    line = raw.strip()
    if line.startswith("# "):
        if cur_head or cur_paras:
            sections.append((cur_head, cur_paras))
        cur_head, cur_paras = line[2:].strip(), []
    elif line:
        cur_paras.append(line)
if cur_head or cur_paras:
    sections.append((cur_head, cur_paras))

chapters = []
for head, paras in sections:
    if head is None:  # 引子（原文开头到第一个小标题）
        bid, kick, title = "fulltext", "引子", "神兵天降：如果你现在有 3000 个 Agent"
    elif head.startswith("写在最后"):
        bid, kick, title = END
    else:
        m = re.match(r"^([一二三四五六七八])[.．、]?\s*(.*)$", head)
        if not m or m.group(1) not in CHAPTERS:
            sys.exit(f"未识别的章节标题: {head}")
        bid, kick, title = CHAPTERS[m.group(1)]
    if not paras:
        sys.exit(f"章节没有正文: {head}")
    chapters.append({
        "id": bid, "type": "richtext", "origin": "original",
        "kicker": f"原文 · {kick}", "title": title, "paragraphs": paras,
    })

counts = [len(c["paragraphs"]) for c in chapters]
print("章节切分:", [c["id"] for c in chapters], "段落数:", counts, "共", sum(counts), "段")
assert len(chapters) == 10, f"预期 10 节（引子+8章+尾声），实际 {len(chapters)}"

# ---------- 手写解读块 ----------
hero = {
    "kicker": "数字生命卡兹克 @Khazix0918 · 2026-12-02 · 近 7000 字长文 · 转载整理",
    "title": "AI 管理学",
    "subtitle": "Prompt 和 Skill 之后，我们可能都得学一点「AI管理学」。当一个人能同时指挥 3000 个 Agent，瓶颈不再是智能，而是驾驭智能的人。",
    "cover": "",
    "actions": [
        {"label": "读原文全文 ↓", "href": "#fulltext"},
        {"label": "六大能力", "href": "#capabilities"},
        {"label": "先做自检", "href": "#selftest"},
        {"label": "在 X 上查看原文 ↗", "href": "https://x.com/Khazix0918/status/2127977232861974939", "external": True},
    ],
}

thesis = {
    "id": "thesis", "type": "callout", "origin": "interpret",
    "kicker": "核心命题 · THESIS", "title": "瓶颈第一次出现在人身上",
    "sub": "一句话版本：我们获得的智能，已经超过我们能有效利用的智能。",
    "body": "人类过去几千年的教育，都在解决「如何让一个人更有能力」——能力和肉身绑定，所以发明分工，再在分工之上发明组织。AI 改掉了这个最底层的假设：**能力开始可以被即时调用**。供给能指数级增长，而人驾驭能力的水平增长极其缓慢。一个刚学会开车的人，两年后要开飞机，再两年后要指挥一整个航空舰队。",
    "flow": [
        {"label": "智能爆炸", "text": "几秒钟调来一个开发者、一百个研究员，只要算力和预算允许"},
        {"label": "注意力破产", "text": "3000 个 Agent：光验收一轮 50 小时，每轮 30 个要拍板的决策"},
        {"label": "新学问诞生", "text": "就像人类用几千年学会组织人，接下来要学的是组织智能"},
    ],
}

fleet = {
    "id": "fleet", "type": "fleet", "origin": "interpret",
    "kicker": "思想实验 · 3 → 3000", "title": "把光标移过去：你的注意力就是瓶颈",
    "sub": "每个光点是一个 Agent。这片点阵你盯不过来，就像 3000 个下属你叫不出名字。",
    "scales": [
        {"n": 3, "label": "现在", "desc": "带 3 个下属：每天聊一遍进度，遇到问题随手解决。"},
        {"n": 30, "label": "起量了", "desc": "带 30 个人：得有流程、有负责人、有标准。"},
        {"n": 300, "label": "认不全了", "desc": "只能靠制度，影响这些你从未见过的人。"},
        {"n": 3000, "label": "神兵天降", "desc": "一句话，变成 3000 个 Agent 接下来一个月的工作。"},
    ],
    "facts": [
        {"num": "50 小时", "text": "每个 Agent 干完活只要你验收 1 分钟，跑完一轮的纯验收时间"},
        {"num": "30 个决策", "text": "哪怕只有 1% 的任务需要你拍板，每轮也要做的决策数"},
        {"num": "几分钟", "text": "3000 个 Agent 执行一个错误决定的时间——人类组织要几个月"},
    ],
    "note": "给你 3000 个智商极高的 Agent，你真正能用起来的，可能依旧只有三五个。真正的衡量标准是：在不增加自身注意力负担的情况下，能让多少智能持续、正确地创造价值——智能组织能力。",
}

capabilities = {
    "id": "capabilities", "type": "capabilities", "origin": "interpret",
    "kicker": "能力画像 · SIX DIMENSIONS", "title": "智能组织能力的六个维度",
    "sub": "卡兹克给出的能力画像，每一个都指向原文对应章节。",
    "items": [
        {"no": "01", "name": "问题定义", "en": "Define", "to": "ch3",
         "q": "什么东西值得做？",
         "d": "执行成本过去替人类筛选需求：「做不起」让大量想法在验证价值前就消失。过滤器拆掉之后，「值不值得」第一次裸露在人面前。",
         "quote": "当解题能力可以被大量购买的时候，出题的水平，将直接决定这些智能最终能创造多少价值。"},
        {"no": "02", "name": "系统抽象", "en": "Structure", "to": "ch4",
         "q": "复杂世界怎么拆？",
         "d": "拆太细，每个 Agent 只见碎片；拆太粗，规模没有意义。哪些并行、哪些串行、哪些共享上下文、哪些刻意隔离——你设计的是一套由智能构成的计算系统。",
         "quote": "有些时候，信息共享能够提升效率；有些时候，信息隔离才能创造价值。"},
        {"no": "03", "name": "真值构建", "en": "Verify", "to": "ch5",
         "q": "怎么知道它做对了？",
         "d": "代码和数学跑得快，因为天然可自动验证；商业、审美、内容没有现成真值。验证成本，决定一项工作能否被规模化复制。",
         "quote": "当生产趋近于无限，验证将成为生产的边界。"},
        {"no": "04", "name": "资源配置", "en": "Allocate", "to": "ch6",
         "q": "智能投到哪里最值？",
         "d": "同样的 Token，砸在低风险小任务上是浪费，投给决定三年路线的问题是便宜。理解边际收益，敢于止损，也允许一部分生产力闲着。",
         "quote": "浪费资源，比空置资源，更加可怕。"},
        {"no": "05", "name": "制度设计", "en": "Institutionalize", "to": "ch7",
         "q": "判断能不能被复用？",
         "d": "每解决一个问题都问一句：这事以后还需要我吗？把错误变成自动检查、测试与系统约束——管理经验被编译成可执行的系统，模型换代也能继承。",
         "quote": "今天我花十分钟做的判断，明天就可以被 3000 个 Agent 同时复用。"},
        {"no": "06", "name": "价值治理", "en": "Govern", "to": "ch8",
         "q": "什么永远不换？",
         "d": "管理研究一件事如何被高效完成；治理研究谁有权决定它该被完成、在什么约束下完成。拥有 3000 个 Agent 后，善意、贪婪与无知都会被同倍放大。",
         "quote": "一个人决定永远不允许自己的 AI 组织做什么，也同样重要。"},
    ],
}

quotes = {
    "id": "quotes", "type": "quotes", "origin": "original",
    "kicker": "金句墙 · IN THEIR WORDS", "title": "值得抄进笔记的九句话",
    "sub": "全部摘自原文，标注出处章节。",
    "items": [
        {"text": "我们可能正在以一种前所未有的速度，获得远远超出自身驾驭能力的生产力。", "from": "引子", "to": "#fulltext"},
        {"text": "工具在疯狂进化，使用工具的人，依旧是那个每天只有 24 小时、工作记忆极其有限、还经常犯病的碳基生物。", "from": "第一节", "to": "#ch1"},
        {"text": "人类的组织执行一个错误的决定可能需要几个月，3000 个 Agent 执行一个错误的决定，可能只需要几分钟。", "from": "第二节", "to": "#ch2"},
        {"text": "在不增加自身注意力负担的情况下，他能够让多少智能，持续、正确地为一个目标创造价值。", "from": "第二节 · 智能组织能力的定义", "to": "#ch2"},
        {"text": "一致性，从来都不意味着正确性。", "from": "第五节", "to": "#ch5"},
        {"text": "当生产趋近于无限，验证将成为生产的边界。", "from": "第五节", "to": "#ch5"},
        {"text": "浪费资源，比空置资源，更加可怕。", "from": "第六节", "to": "#ch6"},
        {"text": "你的善意会被放大，你的贪婪会被放大，你的无知也会被放大。", "from": "第八节", "to": "#ch8"},
        {"text": "我们可能是第一批，必须在没有教科书的情况下，学会这门学问的人。", "from": "写在最后", "to": "#chend"},
    ],
}

selftest = {
    "id": "selftest", "type": "checklist", "origin": "interpret",
    "kicker": "自检 · SELF-TEST", "title": "如果明天给你 3000 个 Agent",
    "sub": "对照六个维度勾一遍，剩下的空格就是要补的课。进度只存在这台设备的浏览器里。",
    "items": [
        "接到需求时，我会先问出背后的真问题，再决定做什么（**问题定义**）",
        "我能把一个大任务拆清楚：哪些并行、哪些串行、哪些共享上下文、哪些必须隔离（**系统抽象**）",
        "我给每类 AI 产出都配了可自动运行的验证：测试、指标或抽样，而不是全靠人读（**真值构建**）",
        "我知道哪些「高度一致的结论」只是同一份数据喂出来的，需要独立证据复核（**真值构建**）",
        "我按边际收益分配模型和 Token 预算，敢于止损，也允许一部分算力闲着（**资源配置**）",
        "AI 每犯一类错误，我把它变成自动检查或系统约束，而不是再加一条文字规则（**制度设计**）",
        "我的经验已经沉淀成流程 / Skill / 知识库，换一批模型也能继承（**制度设计**）",
        "我有一份写下来的「无论多少增长都不换」的约束清单（**价值治理**）",
        "我没有让 AI 替我思考一切：依然自己读书、拆解复杂问题、亲历失败（**元能力**）",
    ],
}

start = {
    "id": "start", "type": "steps", "origin": "interpret",
    "kicker": "落地 · START SMALL", "title": "不用等 3000 个，从 3 个开始练",
    "sub": "管理学从来不是等有了一万人才开始学的。",
    "steps": [
        {"title": "把「目标」先写成问题", "desc": "动手指挥 Agent 前，先用一句话写下真正要解决的问题和判断标准。出题的水平，决定智能的产出。"},
        {"title": "给产出装一个真值信号", "desc": "能自动验证的先自动化（测试、指标、抽样审查）；验证不了的，小范围投放到现实世界里拿反馈。"},
        {"title": "把每次救火编译成制度", "desc": "建一个 checks 目录：AI 犯过的错变成自动检查和系统约束，而不是第 101 条「请记住……」。"},
        {"title": "做一次 Token 预算审计", "desc": "找出花在「第四轮审查、收益已可忽略」上的智能，挪去更值钱的问题。让一部分 Agent 闲着不算罪。"},
        {"title": "写下你的治理清单", "desc": "三条「给多少增长都不换」的约束，贴在 Agent 系统的入口。价值观会在你看不见的地方替你拍板。"},
    ],
    "tip_label": "衡量标准",
    "tip": "不是你能同时开多少个对话框，而是不增加注意力负担的情况下，有多少智能在持续、正确地创造价值。",
}

toc = {
    "id": "contents", "type": "toc", "origin": "original",
    "kicker": "READING MAP", "title": "原文阅读地图",
    "sub": "引子 + 八节 + 尾声，共约 7000 字。也可以只扫标题。",
    "items": [
        {"to": "#" + c["id"], "no": c["kicker"].split("· ")[1], "title": c["title"], "n": len(c["paragraphs"])}
        for c in chapters
    ],
}

content = {
    "hero": hero,
    "blocks": [
        thesis, fleet, capabilities, toc,
        *chapters,
        quotes, selftest, start,
        {"id": "feedback", "type": "feedback", "kicker": "FEEDBACK", "title": "读完聊两句"},
        {"id": "source", "type": "source", "kicker": "SOURCE", "title": "来源与声明"},
    ],
}

with open(DST, "w", encoding="utf-8") as f:
    json.dump(content, f, ensure_ascii=False, indent=2)
    f.write("\n")
print("已写入", DST, "块数:", len(content["blocks"]))
