#!/usr/bin/env python3
"""把采集结果加工成站点包数据：sites/zhihu-gua/data/content.json + data/answers.json

用法: python3 build_gua_site.py
输入: data/zhihu-gua-topics-<最新>.json、data/zhihu-gua-answers-<最新>.json
      scripts/gua_editorial.json（人工撰写的多维解读，键=问题ID，缺省不显示）
"""
import json
import re
import sys
from datetime import datetime
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
SITE = ROOT / "sites/zhihu-gua"

# 标题含以下词的问题整条剔除（跑偏/明星/无关）
DROP_TITLE_WORDS = ["虐哭", "小虐文", "肖战", "小虎", "李现", "迪丽热巴", "明星", "艺人", "粉丝"]
# 摘录含以下词则删摘录保问题（暴力/露骨/违法教学向）
DROP_QUOTE_WORDS = ["烙下", "烧货", "铁锥", "迷药", "下毒", "自杀方法", "民主改革", "未改乡"]
# 回答正文含以下词的整条剔除
DROP_ANS_WORDS = ["自杀方法", "毒品交易", "民主改革"]

# 版块 id → 知乎搜索词（每卡底部「在知乎搜更多」出口）
from urllib.parse import quote
TOPIC_MORE = {
    "unexpected": "意外 见闻",
    "betrayal": "出轨 经历", "self-expose": "最疯狂的事", "blind-date": "相亲 奇葩",
    "family": "婆媳 经历", "roommate": "室友 秘密", "online-love": "网恋 奔现",
    "wedding": "婚礼 尴尬", "anonymous": "匿名 故事", "god-comment": "神回复",
    "privacy": "聊天记录 曝光", "workplace": "同事 背刺", "relatives": "亲戚 奇葩",
    "friend": "闺蜜 背叛", "parent": "原生家庭",
}
TOPIC_INTROS = {
    "unexpected": "从亲历和转述的见闻里，比较人们怎样描述令人意外的经历。",
    "betrayal": "从关系变化和信任受损的讨论里，看当事人如何理解彼此的选择。",
    "self-expose": "读第一人称回忆，看看人们如何讲述自己做过的出格或冒险决定。",
    "blind-date": "从见面前的期待到见面后的落差，看看双方如何理解同一次相亲。",
    "family": "围绕家庭分歧与代际关系，读不同成员如何看待相处的边界。",
    "roommate": "合住和邻里交往中的意外发现，常常把相处距离的问题摆到台面上。",
    "online-love": "对照线上交流和线下见面的经历，看看期待怎样形成，又怎样变化。",
    "wedding": "从婚礼上的尴尬插曲，看看宾客、亲友和新人各自在意什么。",
    "anonymous": "收录匿名叙述和相关讨论，看看人们选择怎样讲述平时难以开口的经历。",
    "god-comment": "把问题和回应放在一起读，看看一句回话怎样改变讨论的方向。",
    "privacy": "围绕聊天记录等内容的传播，讨论公开、同意和个人边界。",
    "workplace": "从归功、责任和沟通分歧入手，读同事之间的信任如何受到影响。",
    "relatives": "从聚会、借钱和亲属往来中的分歧，看看人情与个人边界如何碰撞。",
    "friend": "围绕朋友之间的借钱、合作和失信，读双方如何理解关系的变化。",
    "parent": "读成年后回望成长经历的叙述，关注家庭期待、偏心和独立选择。",
}
UNEXPECTED_IDS = {
    "1892688145377633679", "62145775", "664876844", "580623379",
    "629459957", "512956546", "544757377",
}


def load_latest(prefix: str) -> Path:
    files = sorted((ROOT / "data").glob(f"{prefix}-*.json"))
    if not files:
        sys.exit(f"缺少 data/{prefix}-*.json，先跑 collect_gua_topics.py")
    return files[-1]


def curate(topics: dict, answers: dict, editorial: dict) -> int:
    removed = 0
    for t in topics["topics"]:
        keep = []
        for q in t["questions"]:
            if any(w in q["title"] for w in DROP_TITLE_WORDS):
                removed += 1
                continue
            # 回答清洗
            if q["id"] in answers:
                ans = [a for a in answers[q["id"]]["answers"]
                       if not any(w in a.get("text", "") for w in DROP_ANS_WORDS)]
                if ans:
                    answers[q["id"]]["answers"] = ans
                    q["ans_count"] = len(ans)
                else:
                    answers.pop(q["id"], None)
            if any(w in (q.get("quote") or "") for w in DROP_QUOTE_WORDS):
                q["quote"] = ""
                q["votes"] = 0
            keep.append(q)
        t["questions"] = keep
        # 没有可展示热答的问题不进首页，保证每个「查看详情」点进去都有干货
        t["questions"] = [q for q in keep if q["id"] in answers]
    return removed


def reading_routes(topics: list[dict]) -> list[dict]:
    path = ROOT / "scripts/gua_reading_routes.json"
    if not path.is_file():
        return []

    titles = {q["id"]: q["title"] for topic in topics for q in topic["questions"]}
    routes = []
    for route in json.loads(path.read_text(encoding="utf-8")):
        ids = route["question_ids"]
        if not all(qid in titles for qid in ids):
            print(f"跳过阅读路线「{route['title']}」：部分问题未收入本次数据")
            continue
        routes.append({
            "title": route["title"],
            "intro": route["intro"],
            "links": [{"label": titles[qid], "view": "gua", "query": {"q": qid}} for qid in ids],
        })
    return routes


def main():
    topics_file = load_latest("zhihu-gua-topics")
    answers_file = load_latest("zhihu-gua-answers")
    topics = json.loads(topics_file.read_text(encoding="utf-8"))
    answers = json.loads(answers_file.read_text(encoding="utf-8"))
    ed_file = ROOT / "scripts/gua_editorial.json"
    editorial = json.loads(ed_file.read_text(encoding="utf-8")) if ed_file.is_file() else {}

    for t in topics["topics"]:
        for q in t["questions"]:
            if q["id"] in editorial:
                q["interpret"] = editorial[q["id"]]

    removed = curate(topics, answers, editorial)
    for i, topic in enumerate(topics["topics"]):
        if topic["id"] != "betrayal":
            continue
        moved = [q for q in topic["questions"] if q["id"] in UNEXPECTED_IDS]
        if moved:
            topic["questions"] = [q for q in topic["questions"] if q["id"] not in UNEXPECTED_IDS]
            topics["topics"].insert(i, {"id": "unexpected", "name": "意外见闻", "emoji": "💬", "questions": moved})
        break
    topics["topics"] = [t for t in topics["topics"] if t["questions"]]  # 剔除清洗后空掉的版块
    n_q = sum(len(t["questions"]) for t in topics["topics"])

    for t in topics["topics"]:  # 「看更多」出口
        if t["id"] in TOPIC_INTROS:
            t["intro"] = TOPIC_INTROS[t["id"]]
        kw = TOPIC_MORE.get(t["id"], "")
        if kw:
            t["more_url"] = "https://www.zhihu.com/search?type=question&q=" + quote(kw)
            t["more_label"] = kw.split()[0]

    content = {
        "hero": {
            "title": "知乎公开讨论档案",
            "subtitle": f"从相亲、室友到职场，共整理 {len(topics['topics'])} 个版块、{n_q} 个问题。"
                        "选一个话题，速看回答摘录和本站解读。",
            "cover": "",
            "actions": [{"label": "浏览话题", "href": "#topics", "external": False}],
        },
        "blocks": [
            {
                "id": "why",
                "type": "richtext",
                "title": "怎么读这份档案",
                "paragraphs": [
                    "左右滑动版块标签，选一个话题。点问题可速看摘录，进入详情页可读本站收录的全部回答。",
                    "摘录来自知乎公开回答。本站解读独立标注，点「知乎原帖」可查看完整讨论。",
                ],
            },
            {
                "id": "topics",
                "type": "gua-topics",
                "title": "瓜田总览",
                "sub": f"{len(topics['topics'])} 版块 · {n_q} 题 · 数据快照 " + topics["fetched_at"][:10],
                "topics": topics["topics"],
            },
            {
                "id": "disclaimer",
                "type": "richtext",
                "title": "来源与声明",
                "paragraphs": [
                    "本站收录知乎公开问题和部分回答，保留回答摘录、公开署名及互动数据。叙述由答主提供，本站未独立核实。",
                    "完整上下文请查看知乎原帖；如需反馈条目问题，可在下方留言。",
                ],
            },
            {
                "id": "join",
                "type": "feedback",
                "title": "瓜已端上，你还想吃什么",
                "sub": "留言想加的版块或神帖，下次采集排期",
            },
        ],
    }
    groups = reading_routes(topics["topics"])
    if groups:
        content["hero"]["actions"].append({
            "label": "阅读路线",
            "href": "#reading-routes",
            "variant": "secondary",
            "external": False,
        })
        content["blocks"].insert(0, {
            "id": "reading-routes",
            "type": "reading-links",
            "title": "按路线读",
            "groups": groups,
        })
    (SITE / "data/content.json").write_text(json.dumps(content, ensure_ascii=False, indent=2), encoding="utf-8")
    (SITE / "data/answers.json").write_text(json.dumps(answers, ensure_ascii=False, indent=2), encoding="utf-8")
    print(f"content.json: {len(topics['topics'])} 版块 / {n_q} 问题（剔除 {removed}）；answers.json: {len(answers)} 题热答")
    if not editorial:
        print("提示: scripts/gua_editorial.json 不存在或多维解读为空，详情页将不显示解读区")


if __name__ == "__main__":
    main()
