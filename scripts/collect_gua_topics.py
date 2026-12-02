#!/usr/bin/env python3
"""采集知乎「私人瓜」版块的经典问题 + 每题热门回答摘录。

用法: python3 collect_gua_topics.py
输出: data/zhihu-gua-topics-<日期>.json   版块/问题结构
      data/zhihu-gua-answers-<日期>.json  {qid: {answers: [...]}} 详情页素材
依赖: 已登录的 pyzhihu-cli (~/.local/bin/zhihu)。
"""
import html
import json
import re
import subprocess
import time
from datetime import datetime
from pathlib import Path

ZHIHU = str(Path.home() / ".local/bin/zhihu")
ROOT = Path(__file__).resolve().parent.parent
TOP_Q = 8       # 每类保留问题数
MAX_ANS = 8     # 每题收录回答数
ANS_CHARS = 420 # 每条回答摘录长度

TOPICS = [
    {"id": "betrayal", "emoji": "💔", "name": "感情曝瓜",
     "intro": "出轨、被当鱼、第三者登门。知乎瓜田最肥沃的一角，人人都带着聊天记录来。",
     "queries": ["最离谱的出轨", "发现 男朋友 出轨", "被小三 经历"]},
    {"id": "self-expose", "emoji": "😳", "name": "神级自曝",
     "intro": "「你做过最疯狂的事」系列——自己把黑历史摊开，评论区比正文还猛。",
     "queries": ["你做过最疯狂的事", "社死现场 尴尬", "公开处刑 经历"]},
    {"id": "blind-date", "emoji": "🤝", "name": "相亲奇葩图鉴",
     "intro": "相亲结束回家，写三千字长文挂到知乎，主题永远是低估了人类的多样性。",
     "queries": ["相亲遇到的奇葩", "相亲 下头 瞬间", "奇葩相亲对象"]},
    {"id": "family", "emoji": "🏠", "name": "家庭伦理剧",
     "intro": "婆婆、发小、门不当户不对。瓜味重、战线长，一更就是几百楼。",
     "queries": ["婆婆 奇葩 经历", "婆媳 决裂", "婚礼 两家 谈崩"]},
    {"id": "roommate", "emoji": "🛏️", "name": "室友与邻居的秘密",
     "intro": "共用一个空间，就一定会共用出瓜来，而且多半涉及隐私。",
     "queries": ["室友 秘密 发现", "室友 细思极恐", "邻居 奇葩"]},
    {"id": "online-love", "emoji": "📱", "name": "网恋翻车现场",
     "intro": "奔现前是灵魂伴侣，奔现后是见光死，全过程被当事人发到知乎连载。",
     "queries": ["网恋 奔现 翻车", "见光死 经历", "网恋对象 欺骗"]},
    {"id": "wedding", "emoji": "💍", "name": "婚礼事故簿",
     "intro": "婚礼上掀桌、前任闯场、份子钱清算——吃瓜的最高舞台，社死的最大舞台。",
     "queries": ["婚礼 尴尬 经历", "前任 婚礼", "份子钱 尴尬"]},
    {"id": "anonymous", "emoji": "🎭", "name": "匿名区旧事",
     "intro": "知乎匿名功能退役前攒下的「匿名者的故事」，匿名让人敢说真话，也让人敢说狠话。",
     "queries": ["知乎 匿名 故事", "匿名区 经典 回答"]},
    {"id": "god-comment", "emoji": "💬", "name": "神回复与神级评论",
     "intro": "「你怎么知道」系列：正文只是引子，评论才是本体。",
     "queries": ["神级评论", "神回复 惊艳", "评论 比正文精彩"]},
    {"id": "privacy", "emoji": "📸", "name": "曝光的边界",
     "intro": "分手后聊天记录与照片被挂上网——「曝光」到底是复仇，还是二次伤害？",
     "queries": ["前任 曝光 聊天记录", "分手 被挂 网上", "曝光 隐私 违法"]},
    {"id": "workplace", "emoji": "😬", "name": "职场背刺实录",
     "intro": "同事甩锅、领导抢功、年会公开处刑。打工人的瓜，笑着笑着就哭了。",
     "queries": ["同事 背刺 经历", "职场 奇葩同事", "被领导 甩锅"]},
    {"id": "relatives", "emoji": "🧧", "name": "亲戚怪谈",
     "intro": "过年饭桌是民间剧场：催生、炫娃、借钱、道德绑架，年年重演年年爆。",
     "queries": ["过年 亲戚 恶心事", "奇葩亲戚 经历", "随份子 矛盾"]},
    {"id": "friend", "emoji": "🐴", "name": "友情崩盘现场",
     "intro": "闺蜜挖墙脚、兄弟借钱消失、合伙开店反目——熟人的刀最疼。",
     "queries": ["闺蜜 背叛 经历", "朋友 借钱 不还", "兄弟 反目"]},
    {"id": "parent", "emoji": "🩹", "name": "原生家庭余震",
     "intro": "控制欲父母、偏心、断亲。最沉重的瓜田，也是知乎最互相取暖的角落。",
     "queries": ["父母 控制欲 窒息", "原生家庭 断亲", "偏心 兄弟姐妹"]},
]

TAG_RE = re.compile(r"<[^>]+>")


def cli_json(args: list[str]) -> dict | None:
    try:
        p = subprocess.run([ZHIHU, *args], capture_output=True, text=True, timeout=60)
        return json.loads(p.stdout)
    except Exception:
        return None


def run_search(query: str) -> dict:
    d = cli_json(["search", query, "-l", "12", "-a", "0", "--json"])
    found: dict[str, dict] = {}
    if not d:
        return found

    def visit(o):
        if isinstance(o, dict):
            if o.get("type") == "question" and o.get("id"):
                qid = str(o["id"])
                title = html.unescape(TAG_RE.sub("", o.get("title") or o.get("name") or "")).strip()
                if not title:
                    return
                found.setdefault(qid, {
                    "id": qid,
                    "title": title,
                    "url": "https://www.zhihu.com/question/" + qid,
                    "followers": o.get("follower_count") or o.get("follow_count") or 0,
                    "answers": o.get("answer_count") or 0,
                    "visits": o.get("visits_count") or 0,
                })
            for v in o.values():
                visit(v)
        elif isinstance(o, list):
            for v in o:
                visit(v)

    visit(d.get("data"))
    return found


def top_answers(qid: str) -> list[dict]:
    """取该问题前几条非折叠回答：作者、赞数、评论数、正文摘录。"""
    d = cli_json(["answers", qid, "--json"])
    out = []
    if not d:
        return out
    for a in d.get("data") or []:
        if a.get("is_collapsed") or a.get("is_ad"):
            continue
        text = html.unescape(TAG_RE.sub(" ", re.sub(r"<br[^>]*>", " ", a.get("content") or "")))
        text = re.sub(r"\s+", " ", text).strip()
        if len(text) < 15:
            continue
        out.append({
            "aid": str(a.get("id") or ""),
            "author": (a.get("author") or {}).get("name") or "匿名",
            "votes": int(a.get("voteup_count") or 0),
            "comments": int(a.get("comment_count") or 0),
            "text": text[:ANS_CHARS],
        })
        if len(out) >= MAX_ANS:
            break
    return out


def main():
    stamp = datetime.now().strftime("%Y%m%d")
    topics_out = {"fetched_at": datetime.now().isoformat(timespec="seconds"), "topics": []}
    answers_out: dict[str, dict] = {}
    for tp in TOPICS:
        pool: dict[str, dict] = {}
        for q in tp["queries"]:
            for item in run_search(q).values():
                pool.setdefault(item["id"], item)
            time.sleep(1.2)
        best = sorted(pool.values(), key=lambda x: (x["visits"], x["followers"], x["answers"]), reverse=True)[:TOP_Q]
        for qq in best:
            ans = top_answers(qq["id"])
            time.sleep(0.8)
            if ans:
                answers_out[qq["id"]] = {"title": qq["title"], "answers": ans}
                qq["quote"], qq["votes"] = ans[0]["text"][:120], ans[0]["votes"]
        topics_out["topics"].append({
            "id": tp["id"], "emoji": tp["emoji"], "name": tp["name"], "intro": tp["intro"],
            "questions": [{k: qq.get(k) for k in ("id", "title", "url", "followers", "answers", "visits", "quote", "votes")} for qq in best],
        })
        print(f"{tp['name']}: 命中 {len(pool)} 题，留 {len(best)}，回答库 {len(answers_out)}", flush=True)

    out_dir = ROOT / "data"
    out_dir.mkdir(exist_ok=True)
    f1 = out_dir / f"zhihu-gua-topics-{stamp}.json"
    f2 = out_dir / f"zhihu-gua-answers-{stamp}.json"
    f1.write_text(json.dumps(topics_out, ensure_ascii=False, indent=2), encoding="utf-8")
    f2.write_text(json.dumps(answers_out, ensure_ascii=False, indent=2), encoding="utf-8")
    print("saved:", f1, f2)


if __name__ == "__main__":
    main()
