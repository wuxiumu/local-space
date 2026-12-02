#!/usr/bin/env python3
"""build_x_site.py — 从 data/raw/tweet.json 批量生成「转载整理型」站点包数据。

用法: python3 scripts/build_x_site.py <manifest.json> [sites子目录...]
manifest 形如 {"sites":[{"id","category","title","desc","subtitle","takeaways":[{title,desc}],"license_extra":""}]}

每个站点：
  data/source.json    来源留档（url/author/published/fetched/stats/license_note）
  data/content.json   hero + 要点卡片 + 按原文分节的正文（提示词块 + 来源块 + 反馈块）
  data/prompt-N.md    原文代码块逐个落盘（prompt 块与 api/prompt 用）
  api/prompt.php      提示词全文接口（不存在则补一份）
  site.json / CHANGES.md  同步标题、简介、来源、版本记录
只吃仓库内已抓好的 raw 快照，不联网。
"""
import json
import os
import re
import sys
import datetime

HERE = os.path.dirname(os.path.abspath(__file__))
sys.path.insert(0, HERE)
from x_extract import blocks_from_fx, media_urls  # noqa: E402

ROOT = os.path.dirname(HERE)
TZ8 = datetime.timezone(datetime.timedelta(hours=8))
TODAY = datetime.date.today().isoformat()

PROMPT_API = """<?php
// 提示词全文：把 data/prompt*.md 按文件名顺序拼好返回，供复制按钮用
// 运行时框架已注入 $site；文件都在 data/ 下，站点包生成时写入
$dir = "$site[dir]/data";
$files = glob("$dir/prompt*.md") ?: [];
natcasesort($files);
$parts = [];
foreach ($files as $f) {
    $t = trim((string)file_get_contents($f));
    if ($t !== '') $parts[] = $t;
}
if (!$parts) throw new ProtoError('本站没有提示词文件', 404);
return ['text' => implode("\\n\\n", $parts)];
"""


def parse_created(tweet):
    ts = tweet.get("created_timestamp")
    if ts:
        try:
            return datetime.datetime.fromtimestamp(int(ts), TZ8).strftime("%Y-%m-%d %H:%M (UTC+8)")
        except (ValueError, OSError):
            pass
    for key in ("created_at", "date"):
        v = tweet.get(key) or ""
        m = re.match(r"(\d{4})-(\d{2})-(\d{2})T(\d{2}):(\d{2})", str(v))
        if m:
            return "%s-%s-%s %s:%s (UTC)" % m.groups()
        try:
            d = datetime.datetime.strptime(v, "%a %b %d %H:%M:%S %z %Y")
            return d.astimezone(TZ8).strftime("%Y-%m-%d %H:%M (UTC+8)")
        except (ValueError, TypeError):
            pass
    return str(v or "")


def clean_inline(t):
    t = re.sub(r"\*\*(.+?)\*\*", r"\1", t)
    t = re.sub(r"`([^`]+)`", r"\1", t)
    return t.strip()


def build_content(entry, tweet, art, urls, prompt_files):
    hero = {
        "kicker": entry["category"],
        "title": entry["title"],
        "subtitle": entry["subtitle"],
    }
    blocks = []
    if entry.get("takeaways"):
        blocks.append({
            "id": "takeaways",
            "type": "cards",
            "kicker": "先读这里",
            "title": "这篇的核心",
            "cards": entry["takeaways"],
        })

    sections, _ = blocks_from_fx({"article": art}) if art else ([], {})
    if not sections and tweet.get("text"):
        sections = [("p", ln) for ln in str(tweet["text"]).split("\n")]

    ordered = []          # 输出顺序里的 richtext / prompt 块
    cur = {"title": "", "paragraphs": [], "bullets": []}

    def flush():
        if cur["title"] or cur["paragraphs"] or cur["bullets"]:
            b = {"id": "sec-%d" % (len(ordered) + 1), "type": "richtext", "origin": "original"}
            if cur["title"]:
                b["title"] = cur["title"]
            if cur["paragraphs"]:
                b["paragraphs"] = list(cur["paragraphs"])
            if cur["bullets"]:
                b["bullets"] = list(cur["bullets"])
            ordered.append(b)
        cur["title"] = ""
        cur["paragraphs"] = []
        cur["bullets"] = []

    for kind, val in sections:
        if kind == "h":
            header, text = val
            t = clean_inline(text)
            if not t:
                continue
            if cur["paragraphs"] or cur["bullets"]:
                flush()                      # 已有正文：另起新节
            cur["title"] = (cur["title"] + " · " + t) if cur["title"] else t
        elif kind == "p":
            t = str(val).strip()
            if t:
                cur["paragraphs"].append(t)
        elif kind == "code":
            flush()
            body = str(val).strip()
            if body.startswith("```") and body.endswith("```"):
                body = body[3:-3].strip("\n")
            lines = [ln.rstrip() for ln in body.split("\n")]
            if lines and re.fullmatch(r"(?i)text|json|bash|shell|python|code|plain", lines[0].strip()):
                lines = lines[1:]          # 接口把语言标记落在了首行
            while lines and not lines[0]:
                lines = lines[1:]
            body = re.sub(r"\n{3,}", "\n\n", "\n".join(lines)).strip()
            n = len(prompt_files) + 1
            name = "prompt-%d.md" % n
            prompt_files.append((name, body))
            ordered.append({
                "id": "prompt-%d" % n,
                "type": "prompt",
                "origin": "original",
                "kicker": "提示词 %d" % n,
                "title": "可直接复制的原文提示词",
                "file": name,
            })
        elif kind == "media":
            for mid in val:
                u = urls.get(str(mid))
                if u:
                    cur["bullets"].append("配图（原推 CDN，本机若打不开请到原文看）：" + u)
                else:
                    tn = urls.get(str(mid) + ":typename", "视频/未展开媒体")
                    cur["bullets"].append("此处原文有 %s，地址未给出，见原推。" % tn)
        elif kind == "note":
            cur["bullets"].append(str(val))
    flush()
    blocks.extend(ordered)
    blocks.append({"id": "source", "type": "source", "kicker": "出处", "title": "来源与声明"})
    blocks.append({"id": "more", "type": "feedback", "title": "这篇有用吗"})
    return {"hero": hero, "blocks": blocks}


def build_site(entry, verbose=True):
    d = os.path.join(ROOT, "sites", entry["id"])
    raw = os.path.join(d, "data", "raw", "tweet.json")
    if not os.path.isfile(raw):
        return "缺 raw/tweet.json: " + entry["id"]
    doc = json.load(open(raw, encoding="utf-8"))
    is_fx = "tweet" in doc
    tweet = doc.get("tweet") or doc
    author = tweet.get("author") or {}
    art = tweet.get("article") or {}
    if not art and doc.get("article"):
        art = {"title": doc["article"].get("title", "")}   # vx 只有摘要
    urls = media_urls(art, tweet)
    body_sections, _ = blocks_from_fx({"article": art}) if art.get("content") else ([], {})
    kind = "x_article" if body_sections else ("x_note_tweet" if tweet.get("is_note_tweet") else "x_tweet")
    via = "api.fxtwitter.com（scripts/fetch_link.sh 标准通道）" if is_fx else "api.vxtwitter.com（降级通道，仅摘要）"
    published = parse_created(tweet)
    stats = {k: int(tweet.get(k) or 0) for k in ("views", "likes", "retweets", "replies", "bookmarks", "quotes")
             if tweet.get(k) is not None}
    ver = str(author.get("verification") or "")

    src = {
        "kind": kind,
        "url": entry.get("url") or tweet.get("url") or "",
        "title": art.get("title") or "",
        "published": published,
        "fetched": TODAY,
        "fetched_via": via,
        "author": {
            "name": author.get("name") or doc.get("user_name") or "",
            "handle": author.get("screen_name") or doc.get("user_screen_name") or "",
            "url": "https://x.com/" + (author.get("screen_name") or ""),
            "verified": ver in ("blue", "business", "government"),
            "bio": author.get("description") or "",
            "followers": int(author.get("followers") or 0),
        },
        "stats": stats,
        "stats_note": "截至抓取时",
        "license_note": entry.get("license_extra", "") + (
            "本站为原推的结构化整理原型：正文尽量保留原文措辞与分节顺序；"
            "X 图片/视频 CDN 本机不可达，站内以原文链接代替配图；平台数据以抓取时刻快照为准。"
            "完整原始响应留档 data/raw/tweet.json，提取稿 data/raw/article.md。"
        ),
    }
    prompt_files = []
    content = build_content(entry, tweet, art if art.get("content") else None, urls, prompt_files)
    for name, body in prompt_files:
        with open(os.path.join(d, "data", name), "w", encoding="utf-8") as f:
            f.write(body + "\n")

    dump(os.path.join(d, "data", "source.json"), src)
    dump(os.path.join(d, "data", "content.json"), content)

    api = os.path.join(d, "api", "prompt.php")
    if prompt_files and not os.path.isfile(api):
        with open(api, "w", encoding="utf-8") as f:
            f.write(PROMPT_API)

    # site.json：只动这几个字段，其余保持模板
    sj_path = os.path.join(d, "site.json")
    sj = json.load(open(sj_path, encoding="utf-8"))
    sj["title"] = entry["title"]
    sj["desc"] = entry["desc"]
    sj["type"] = "repost"
    sj["version"] = "0.2.0"
    sj["updated"] = TODAY
    sj["source"] = {
        "kind": kind,
        "url": src["url"],
        "author": "@%s" % src["author"]["handle"],
        "published": published,
        "fetched": TODAY,
    }
    dump(sj_path, sj)

    # CHANGES.md：在文件头后插入一条 v0.2.0
    ch_path = os.path.join(d, "CHANGES.md")
    ch = open(ch_path, encoding="utf-8").read()
    if "v0.2.0" not in ch:
        ch = re.sub(r"^# 迭代记录 — .*$", "# 迭代记录 — %s" % entry["title"], ch, count=1, flags=re.M)
        entry_md = (
            "\n## v0.2.0 · %s · 导入原推内容\n"
            "### 改了什么\n"
            "- `scripts/fetch_link.sh` 抓取并留档 data/raw/（%s）\n"
            "- `scripts/build_x_site.py` 生成 data/source.json、data/content.json%s；site.json 换成正式标题与简介\n"
            "### 为什么\n"
            "- 把这条 X 内容做成独立可浏览、可反馈的原型站\n"
            "### 下一步\n"
            "- 人工核对分节与提示词全文；需要时补真实案例数据\n"
        ) % (TODAY, via.split("（")[0], "、data/prompt-*.md 与 api/prompt.php" if prompt_files else "")
        ch = ch.replace("## v0.1.0", entry_md.lstrip("\n") + "\n## v0.1.0", 1)
        with open(ch_path, "w", encoding="utf-8") as f:
            f.write(ch)

    return "ok  %-26s %-12s prompts=%d sections=%d" % (
        entry["id"], kind, len(prompt_files), len(content["blocks"]))


def dump(path, obj):
    with open(path, "w", encoding="utf-8") as f:
        json.dump(obj, f, ensure_ascii=False, indent=2)
        f.write("\n")


def main():
    manifest = json.load(open(sys.argv[1], encoding="utf-8"))
    only = set(sys.argv[2:])
    for entry in manifest["sites"]:
        if only and entry["id"] not in only:
            continue
        try:
            print(build_site(entry))
        except Exception as e:  # noqa: BLE001 单站失败不影响其余
            print("FAIL %-26s %s" % (entry["id"], e))


if __name__ == "__main__":
    main()
