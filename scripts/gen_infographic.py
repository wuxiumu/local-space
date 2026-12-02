#!/usr/bin/env python3
"""gen_infographic.py — 给缺封面的 X 站自动生成「信息图」封面（AI 情报站同款深蓝风格）。

用法：
  python3 scripts/gen_infographic.py            # 扫描 sites/ 下所有 X 站（source.url 在 x.com/twitter.com），缺 hero.cover 的自动补
  python3 scripts/gen_infographic.py <id> ...   # 只处理指定站点

产出（对每个命中的站点包）：
  assets/img/infographic.svg    信息图：分类 + 标题 + 三条核心要点 + 平台数据快照 + 作者
  data/content.json             hero.cover = img/infographic.svg（仅在原本为空时回填，不覆盖已有封面）
  CHANGES.md / site.json        记一笔并升 patch 版本
"""
import json
import os
import re
import sys
import datetime

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
TODAY = datetime.date.today().isoformat()
XML_ESC = {"&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&apos;"}


def esc(t):
    return "".join(XML_ESC.get(ch, ch) for ch in t)


def units(t):
    """按 CJK≈1 单位、西文≈0.55 单位估宽"""
    return sum(1.0 if ord(c) > 0x2E7F else 0.55 for c in t)


def wrap(t, max_units, max_lines):
    words, lines, cur = list(t), [], ""
    for ch in words:
        if units(cur + ch) > max_units:
            lines.append(cur)
            cur = ""
            if len(lines) == max_lines:
                break
        cur += ch
    if len(lines) < max_lines and cur:
        lines.append(cur)
    if len(lines) == max_lines and cur and lines[-1] != cur:
        lines[-1] = lines[-1][:max(0, len(lines[-1]) - 1)] + "…"
    return lines


def fmt_n(v):
    try:
        v = int(v)
    except (TypeError, ValueError):
        return "—"
    return f"{v / 10000:.1f}万" if v >= 10000 else f"{v:,}"


def is_x_site(src, sj):
    url = str(src.get("url") or (sj.get("source") or {}).get("url") or "").lower()
    return bool(re.search(r"(?:x|twitter)\.com/", url))


def site_meta(sid):
    d = os.path.join(ROOT, "sites", sid)
    sj = json.load(open(f"{d}/site.json", encoding="utf-8"))
    try:
        src = json.load(open(f"{d}/data/source.json", encoding="utf-8"))
    except Exception:
        src = {}
    try:
        ct = json.load(open(f"{d}/data/content.json", encoding="utf-8"))
    except Exception:
        ct = {}
    hero = ct.get("hero") or {}
    points, seen_p = [], set()
    def add(pv):
        pv = str(pv or "").strip()
        if pv and pv not in seen_p and len(points) < 3:
            seen_p.add(pv); points.append(pv)
    blocks = ct.get("blocks", [])
    for b in blocks:
        if b.get("type") == "cards" and (b.get("id") == "takeaways" or "核心" in str(b.get("title", ""))):
            for c in b.get("cards", []): add(c.get("title"))
    for b in blocks:
        if b.get("origin") == "interpret": add(b.get("title"))
        if len(points) >= 3: break
    for b in blocks:
        if b.get("type") == "cards" and b.get("id") not in ("quotes", "takeaways"):
            for c in b.get("cards", []): add(c.get("title"))
        if len(points) >= 3: break
    for txt in (sj.get("desc"), hero.get("subtitle")):
        for l in re.split(r"[。；;]", str(txt or "")): add(l.strip("「」—·- "))
        if len(points) >= 3: break
    stats = src.get("stats") or {}
    author = (src.get("author") or {}).get("handle") or ""
    pub = str(src.get("published_at") or src.get("published") or "")
    m = re.search(r"\d{4}-\d{2}(?:-\d{2})", pub)
    return {
        "id": sid, "sj": sj, "src": src, "hero": hero,
        "title": str(sj.get("title") or sid),
        "kicker": str(hero.get("kicker") or (src.get("kind") or "X 内容")),
        "points": points or ["原文整理 · 见站内"],
        "stats": stats, "author": author, "pub": m.group(0) if m else "",
    }


def svg_for(meta):
    W = 720
    # 标题：最多 2 行，字号按长度自适应
    fs = 30 if units(meta["title"]) <= 26 else 25
    tl = wrap(meta["title"], 620 / fs * 1.0, 2)
    y = 128 if len(tl) == 1 else 112
    title_svg = "".join(
        f'<text x="48" y="{y + i * (fs + 8)}" font-family="-apple-system, PingFang SC, sans-serif" '
        f'font-size="{fs}" font-weight="800" fill="#f2f6fb">{esc(l)}</text>' for i, l in enumerate(tl))
    # 要点（左栏）
    pts = "".join(
        f'<circle cx="60" cy="{208 + i * 40}" r="11" fill="#1d4670"/>'
        f'<text x="60" y="{213 + i * 40}" text-anchor="middle" font-size="13" font-weight="700" fill="#7fb4e8" '
        f'font-family="-apple-system, sans-serif">{i + 1}</text>'
        f'<text x="82" y="{213 + i * 40}" font-size="15.5" fill="#c9d8e8" '
        f'font-family="-apple-system, PingFang SC, sans-serif">{esc(wrap(p, 24, 1)[0])}</text>'
        for i, p in enumerate(meta["points"][:3]))
    st = meta["stats"]
    views = f'{fmt_n(st.get("views"))} <tspan font-size="12" fill="#5d7186">浏览</tspan>'
    rows = [(1, views), (2, f'{fmt_n(st.get("likes"))} <tspan font-size="12" fill="#5d7186">赞</tspan> · '
                             f'{fmt_n(st.get("bookmarks"))} <tspan font-size="12" fill="#5d7186">收藏</tspan>'),
            (3, f'{fmt_n(st.get("retweets"))} <tspan font-size="12" fill="#5d7186">转发</tspan> · '
                f'{fmt_n(st.get("replies"))} <tspan font-size="12" fill="#5d7186">回复</tspan>')]
    stat_rows = "".join(
        f'<text x="500" y="{212 + i * 34}" font-size="19" font-weight="700" fill="#e8f0f8" '
        f'font-family="-apple-system, PingFang SC, sans-serif">{t}</text>' for i, t in rows)
    kick = esc(wrap(meta["kicker"], 20, 1)[0])
    foot = esc(" · ".join(x for x in [("@", meta["author"]) and "@" + meta["author"] if meta["author"] else "",
                                      meta["pub"], f'sites/{meta["id"]}', "信息图自动生成"] if x))
    return f'''<svg xmlns="http://www.w3.org/2000/svg" width="720" height="405" viewBox="0 0 720 405" role="img" aria-label="{esc(meta["title"])}">
  <defs>
    <linearGradient id="bg" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#101826"/><stop offset="1" stop-color="#1a2a42"/></linearGradient>
    <linearGradient id="glow" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#3b82c4"/><stop offset="1" stop-color="#7fb4e8"/></linearGradient>
  </defs>
  <rect width="720" height="405" fill="url(#bg)"/>
  <rect x="0" y="0" width="720" height="4" fill="url(#glow)"/>
  <rect x="48" y="52" width="{int(units(kick)) * 14 + 24}" height="26" rx="13" fill="#1d4670"/>
  <text x="{48 + (int(units(kick)) * 14 + 24) / 2}" y="70" text-anchor="middle" font-size="13.5" fill="#9fc6ec" font-family="-apple-system, PingFang SC, sans-serif">{kick}</text>
  {title_svg}
  <line x1="470" y1="192" x2="470" y2="300" stroke="#2a405c" stroke-width="1"/>
  <text x="48" y="182" font-size="13" letter-spacing="3" fill="#5d7186" font-family="-apple-system, sans-serif">核心要点</text>
  <text x="500" y="182" font-size="13" letter-spacing="3" fill="#5d7186" font-family="-apple-system, sans-serif">平台快照</text>
  {pts}
  {stat_rows}
  <text x="48" y="360" font-family="ui-monospace, Menlo, monospace" font-size="12.5" fill="#5d7186">{foot}</text>
  <rect x="48" y="376" width="624" height="3" rx="1.5" fill="url(#glow)" opacity="0.5"/>
</svg>
'''


def bump(ver):
    m = re.fullmatch(r"(\d+)\.(\d+)\.(\d+)", str(ver or "0.1.0"))
    return f"{m.group(1)}.{m.group(2)}.{int(m.group(3)) + 1}" if m else "0.1.1"


def main():
    args = sys.argv[1:]
    targets = []
    for name in sorted(os.listdir(os.path.join(ROOT, "sites"))):
        d = os.path.join(ROOT, "sites", name)
        if name.startswith((".", "_")) or not os.path.isdir(d):
            continue
        if args and name not in args:
            continue
        try:
            meta = site_meta(name)
        except Exception:
            continue
        if not is_x_site(meta["src"], meta["sj"]):
            continue
        cv = str(meta["hero"].get("cover") or "")
        if cv and os.path.isfile(os.path.join(d, "assets", cv)):
            print(f"skip {name:26s} 已有封面 {cv}")
            continue
        targets.append(meta)

    for meta in targets:
        d = os.path.join(ROOT, "sites", meta["id"])
        svg = svg_for(meta)
        os.makedirs(os.path.join(d, "assets", "img"), exist_ok=True)
        open(os.path.join(d, "assets", "img", "infographic.svg"), "w", encoding="utf-8").write(svg)
        ct_path = os.path.join(d, "data", "content.json")
        if os.path.isfile(ct_path):
            ct = json.load(open(ct_path, encoding="utf-8"))
            hero = ct.setdefault("hero", {})
            old_cv = str(hero.get("cover") or "")
            if not (old_cv and os.path.isfile(os.path.join(d, "assets", old_cv))):
                hero["cover"] = "img/infographic.svg"
                hero.setdefault("cover_alt", meta["title"] + " · 信息图封面")
                with open(ct_path, "w", encoding="utf-8") as f:
                    json.dump(ct, f, ensure_ascii=False, indent=2)
                    f.write("\n")
        sj_path = os.path.join(d, "site.json")
        sj = json.load(open(sj_path, encoding="utf-8"))
        new_v = bump(sj.get("version"))
        sj["version"], sj["updated"] = new_v, TODAY
        with open(sj_path, "w", encoding="utf-8") as f:
            json.dump(sj, f, ensure_ascii=False, indent=4)
            f.write("\n")
        chp = os.path.join(d, "CHANGES.md")
        ch = open(chp, encoding="utf-8").read() if os.path.isfile(chp) else ""
        entry = (f"## v{new_v} · {TODAY} · 自动生成信息图封面\n"
                 "### 改了什么\n- 新增 assets/img/infographic.svg（分类 + 标题 + 核心要点 + 平台数据快照），回填 hero.cover\n"
                 "### 为什么\n- 合集导航与信息流需要每站有图文封面；X 图片 CDN 不可达，用站内信息图替代\n"
                 "### 下一步\n- 需要更精致的视觉时可人工重绘本图\n\n")
        if "自动生成信息图封面" not in ch:
            m = re.search(r"^## v", ch, re.M)
            ch = (ch[:m.start()] if m else ch) + entry + (ch[m.start():] if m else "")
            open(chp, "w", encoding="utf-8").write(ch)
        print(f"done {meta['id']:26s} v{new_v} points={len(meta['points'])}")


if __name__ == "__main__":
    main()
