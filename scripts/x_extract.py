#!/usr/bin/env python3
"""x_extract.py — 把 fetch_link.sh 抓下来的 tweet.json 提取成 article.md。

兼容两种输入形状：
  fxtwitter: {code, tweet:{..., article:{title, content:{blocks, entityMap}, cover_media, media_entities}}}
  vxtwitter: {article?:{title, preview_text}, text, user_name, ...}   # 没有长文全文

用法: python3 -I x_extract.py <tweet.json> <article.md> <channel> <原链接>
只读输入、只写目标 md 文件，不联网。
"""
import json
import sys


def blocks_from_fx(tweet):
    """fxtwitter 形状：按 blocks 顺序输出 (kind, text/meta) 列表。"""
    art = tweet.get("article") or {}
    content = art.get("content") or {}
    emap = {}
    for e in content.get("entityMap") or []:
        emap[str(e.get("key"))] = e.get("value") or {}
    out = []
    for b in content.get("blocks") or []:
        btype = b.get("type", "unstyled")
        text = b.get("text", "")
        if btype == "atomic":
            ranges = b.get("entityRanges") or []
            ent = emap.get(str(ranges[0].get("key"))) if ranges else None
            if not ent:
                continue
            etype = ent.get("type")
            data = ent.get("data") or {}
            if etype == "MARKDOWN":
                out.append(("code", data.get("markdown", "")))
            elif etype == "MEDIA":
                mids = [str(m.get("mediaId")) for m in data.get("mediaItems") or []]
                out.append(("media", mids))
            else:
                out.append(("note", f"[未识别实体 {etype}]"))
            continue
        header = {"header-one": "h1", "header-two": "h2", "header-three": "h3"}.get(btype)
        if header:
            out.append(("h", (header, text)))
        else:
            out.append(("p", text))
    return out, art


def media_urls(art, tweet):
    """media_id -> 图片 URL 或视频说明。"""
    urls = {}
    cover = art.get("cover_media") or {}
    info = cover.get("media_info") or {}
    if cover.get("media_id") and info.get("original_img_url"):
        urls[str(cover["media_id"])] = info["original_img_url"]
    for m in art.get("media_entities") or []:
        mid = str(m.get("media_id") or "")
        mi = m.get("media_info") or {}
        if mid and mi.get("original_img_url"):
            urls[mid] = mi["original_img_url"]
        elif mid:
            tname = mi.get("__typename", "非图片媒体")
            urls[mid] = None
            urls[mid + ":typename"] = tname
    # 普通推文自身的配图
    for mm in (tweet.get("media") or {}).get("all", []) or []:
        mid = str(mm.get("id") or mm.get("media_id") or "")
        if mid and mm.get("url"):
            urls[mid] = mm["url"]
    return urls


def emit_fx(f, tweet, urls):
    blocks, art = blocks_from_fx(tweet)
    author = tweet.get("author") or {}
    stats = {k: tweet.get(k) for k in ("views", "likes", "retweets", "replies", "quotes", "bookmarks")}
    f.write(f"# {art.get('title') or author.get('name', '')}\n\n")
    f.write(f"- 作者: {author.get('name', '')} @{author.get('screen_name', '')}\n")
    f.write(f"- 链接: {tweet.get('url', '')}\n")
    f.write(f"- 发布: {tweet.get('created_at', '')}\n")
    f.write("- 快照: " + " ".join(f"{k}={v}" for k, v in stats.items() if v is not None) + "\n")
    cover = art.get("cover_media") or {}
    ci = (cover.get("media_info") or {}).get("original_img_url")
    if ci:
        f.write(f"- 封面: {ci}\n")
    f.write("\n---\n\n")
    if not blocks and tweet.get("text"):
        f.write(tweet["text"] + "\n")
    for kind, val in blocks:
        if kind == "h":
            header, text = val
            f.write("#" * int(header[1]) + " " + text + "\n\n")
        elif kind == "p":
            if val:
                f.write(val + "\n\n")
        elif kind == "code":
            body = val.strip()
            if body.startswith("```") and body.endswith("```"):
                body = body[3:-3].strip("\n")
            f.write("```\n" + body + "\n```\n\n")
        elif kind == "media":
            for mid in val:
                u = urls.get(mid)
                if u:
                    f.write(f"![media {mid}]({u})\n\n")
                else:
                    f.write(f"<!-- media_id {mid}: {urls.get(mid + ':typename', '视频/未展开媒体')}，接口未给出地址，见原文 -->\n\n")
        elif kind == "note":
            f.write(val + "\n\n")


def emit_vx(f, d, url):
    f.write(f"# {d.get('article', {}).get('title', '') or d.get('user_name', '')}\n\n")
    f.write(f"- 作者: {d.get('user_name', '')} @{d.get('user_screen_name', '')}\n")
    f.write(f"- 链接: {d.get('tweetURL') or url}\n")
    f.write(f"- 发布: {d.get('date', '')}\n")
    f.write(f"- 快照: likes={d.get('likes')} retweets={d.get('retweets')} replies={d.get('replies')}\n\n")
    f.write("> ⚠️ 降级通道：vxtwitter 只有长文摘要，没有全文。需要全文时用 browser-use 开原链接。\n\n")
    art = d.get("article") or {}
    if art.get("title"):
        f.write(f"## {art['title']}\n\n{art.get('preview_text', '')}\n\n")
    if d.get("text"):
        f.write(d["text"] + "\n")
    for u in d.get("mediaURLs") or []:
        f.write(f"![]({u})\n\n")


def main():
    src, dst, channel, url = sys.argv[1], sys.argv[2], sys.argv[3], sys.argv[4]
    d = json.load(open(src, encoding="utf-8"))
    tweet = d.get("tweet") or d  # fx 包一层 tweet；vx 是扁平
    blocks, art = blocks_from_fx(tweet)
    urls = media_urls(art, tweet)
    with open(dst, "w", encoding="utf-8") as f:
        # fxtwitter 通道：长文按 blocks 走；无长文（普通/长文推文）时 emit_fx 会落 tweet.text
        if channel == "fxtwitter" or blocks or art.get("content"):
            emit_fx(f, tweet, urls)
        else:
            emit_vx(f, d, url)
    print(f"article.md 已生成（{channel}）")


if __name__ == "__main__":
    main()
