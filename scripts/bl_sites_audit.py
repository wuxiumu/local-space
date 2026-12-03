#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
bl 批量站点质检优化：对 sites/ 下每个站点
  1) 本地确定性审计（SEO/无障碍/一致性/性能信号）
  2) 调 `bl text chat`（qwen3.8-max）指出恰好 3 个问题并给出逐字补丁
  3) 安全应用补丁（精确匹配 + JSON/PHP 校验，失败回滚）
  4) 追加 CHANGES.md 迭代记录、更新 site.json、写汇总报告
用法：
  python3 scripts/bl_sites_audit.py [--sites a,b,c] [--workers 4] [--dry] [--force]
"""
import argparse
import concurrent.futures
import hashlib
import json
import os
import re
import shutil
import subprocess
import sys
import time
from pathlib import Path

SITES_DIR = Path('/Users/mac/Sites/sites')
REPORT_DIR = Path('/Users/mac/Sites/docs/reports/site-audit-2026-12')
TODAY = time.strftime('%Y-%m-%d')
MARKER = 'bl 批量质检优化'
HOST = 'zcode'

SYSTEM_PROMPT = """你是中文原型站点（PHP 模板 + JSON 内容包，经 /p/<站点id> 访问）的资深质量审计与修复工程师。
任务：基于给定材料与本地审计信号，指出该站最该修的【恰好 3 个具体问题】，并给出可精确应用的文本补丁。问题必须与该站实际内容/文件相关（引用具体字段、行、数字），不许泛泛而谈；同类问题挑该站最典型的一处。

严格只输出一个 JSON 对象（不要 markdown 代码块、不要任何解释性前后缀）：
{
  "issues": [
    {"problem": "一句话问题（中文）", "evidence": "文件名 + 关键行/字段原文", "fix": "修复思路一句话"}
  ],
  "patches": [
    {"file": "views/layout.php", "find": "逐字原文", "replace": "替换文本"}
  ],
  "site_meta": {"title": "可选", "desc": "可选（40-110字）", "why": "为什么改"}
}

硬性规则：
- patches 1-6 条，file 只能是上文出现过的路径；find 必须逐字复制上文内容（含缩进、换行、全角标点），且在该文件中唯一出现；宁缺毋滥，拿不准逐字就只写 fix 不给 patch。
- replace 保持 PHP/JSON 语法有效，尽量短小，不得整段重排文件。
- 站点部署在局域网可变主机：canonical / og:url 不要写死绝对域名；可补 og:title、og:description、og:type、favicon（用站内已有资源）、theme-color。
- 修复优先级：SEO meta、无障碍（img alt / button 语义 / aria）、内容一致性（数字、版本、标题与正文不符）、性能（脚本 defer、资源引用）。
- site_meta 仅当现有 title/desc 确有毛病（过长、写死会失真的数字、与内容不符、含内部术语）才给，保持原意与既有文风；没问题就省略 site_meta 字段。
- 禁止改动 site.json 的 status 字段（发布状态由站长本人决定）；og:url 无法给出正确绝对地址时宁可不加。
- 补丁不要顺手「规范化重排」与问题无关的行；diff 越小越好。"""


def md5_of(path: Path) -> str:
    return hashlib.md5(path.read_bytes()).hexdigest()


def read_capped(path: Path, cap: int):
    try:
        text = path.read_text(encoding='utf-8')
    except Exception:
        return None, False
    if len(text) > cap:
        cut = text[:cap]
        nl = cut.rfind('\n')
        if nl > cap * 0.5:
            cut = cut[:nl]
        return cut + '\n…（已截断）…', True
    return text, False


def walk_json(node, path=''):
    """迭代 JSON 里所有 (path, value) 字符串叶子"""
    out = []
    if isinstance(node, dict):
        for k, v in node.items():
            out += walk_json(v, f'{path}.{k}')
    elif isinstance(node, list):
        for i, v in enumerate(node):
            out += walk_json(v, f'{path}[{i}]')
    elif isinstance(node, str):
        out.append((path, node))
    return out


def collect_signals(site: Path) -> list:
    sig = []
    sj = {}
    sj_path = site / 'site.json'
    try:
        sj = json.loads(sj_path.read_text(encoding='utf-8'))
    except Exception as e:
        sig.append(f'site.json 解析失败：{e}')
    title, desc = str(sj.get('title', '')), str(sj.get('desc', ''))
    if len(title) > 28:
        sig.append(f'site.json title {len(title)} 字，偏长（建议 ≤28），浏览器标签/搜索展示会被截断')
    if len(desc) > 110:
        sig.append(f'site.json desc {len(desc)} 字，偏长（建议 40-110）')
    m = re.search(r'[（(]?\s*\d+\s*(?:站|篇|个|条|章|款)\s*[)）]?', title + desc)
    if m and '{N}' not in title + desc:
        sig.append(f'title/desc 写死了数量「{m.group(0).strip()}」，内容增长后会失真')
    if not re.search(r'[。！？…"]$', desc) and desc:
        sig.append('site.json desc 结尾无标点，搜索摘要观感差')

    layout = site / 'views' / 'layout.php'
    if layout.is_file():
        lt = layout.read_text(encoding='utf-8', errors='replace')
        if 'og:' not in lt:
            sig.append('layout.php 无任何 Open Graph 标签（og:title/og:description），社交/IM 分享无卡片')
        if 'rel="icon"' not in lt:
            sig.append('layout.php 无 favicon 链接，浏览器每次请求 /favicon.ico 404')
        if 'theme-color' not in lt:
            sig.append('layout.php 无 theme-color meta（移动端浏览器地址栏配色）')

    for name in ('home.php',):
        vp = site / 'views' / name
        if vp.is_file():
            vt = vp.read_text(encoding='utf-8', errors='replace')
            if '<img' in vt and 'alt=' not in vt:
                sig.append(f'views/{name} 有 <img> 但模板完全不带 alt 属性（无障碍）')
            if re.search(r'onclick="', vt):
                sig.append(f'views/{name} 使用内联 onclick，CSP 兼容差')

    # data/content.json 内容信号
    cj_path = site / 'data' / 'content.json'
    if cj_path.is_file():
        try:
            cj = json.loads(cj_path.read_text(encoding='utf-8'))
            leaves = walk_json(cj)
            imgs_noalt = 0
            broken_assets = 0
            http_links = 0
            for p, v in leaves:
                # 按 proto_res 语义解析：media/ → data/media/；其余站内引用按 assets/ 根
                if v.startswith(('assets/', 'img/', 'fonts/')) and re.search(r'\.(svg|png|jpe?g|webp|gif)$', v):
                    if not (site / 'assets' / v.removeprefix('assets/')).is_file():
                        broken_assets += 1
                elif v.startswith('media/') and re.search(r'\.(svg|png|jpe?g|webp|gif)$', v):
                    if not (site / 'data' / v).is_file():
                        broken_assets += 1
                if p.endswith('.img') or p.endswith('.src') or p.endswith('.cover'):
                    parent_path = p.rsplit('.', 1)[0]
                    # 找兄弟 alt
                    parent_key = parent_path.rsplit('.', 1)[-1]
                if v.startswith('http://'):
                    http_links += 1
            # alt 覆盖检查：图片对象（含 src/url 的 dict）是否有 alt
            def scan(node):
                nonlocal imgs_noalt
                if isinstance(node, dict):
                    keys = set(node)
                    is_img = any(k in keys for k in ('src', 'img', 'image', 'url')) and any(
                        isinstance(v, str) and re.search(r'\.(svg|png|jpe?g|webp|gif)$', v) for v in node.values())
                    if is_img and not str(node.get('alt', '')).strip():
                        imgs_noalt += 1
                    for v in node.values():
                        scan(v)
                elif isinstance(node, list):
                    for v in node:
                        scan(v)
            scan(cj)
            if imgs_noalt:
                sig.append(f'data/content.json 有 {imgs_noalt} 个图片对象缺 alt 文本（无障碍/SEO）')
            if broken_assets:
                sig.append(f'data/content.json 引用了 {broken_assets} 个不存在的站内资源路径')
            if http_links:
                sig.append(f'data/content.json 有 {http_links} 处 http:// 链接（建议 https）')
        except Exception as e:
            sig.append(f'data/content.json 解析失败：{e}')

    js = site / 'assets' / 'js' / 'site.js'
    if js.is_file():
        jt = js.read_text(encoding='utf-8', errors='replace')
        n = jt.count('console.log')
        if n:
            sig.append(f'assets/js/site.js 残留 {n} 处 console.log（调试泄漏）')
        if 'addEventListener' in jt and 'defer' not in (layout.read_text(encoding="utf-8", errors="replace") if layout.is_file() else ''):
            sig.append('site.js 由 layout 同步加载（无 defer），阻塞渲染')

    # 版本一致性
    ch = site / 'CHANGES.md'
    latest = None
    if ch.is_file():
        vers = re.findall(r'^## v([0-9][0-9.]*)', ch.read_text(encoding='utf-8', errors='replace'), re.M)
        latest = vers[0] if vers else None
    if latest and sj.get('version') and latest != sj['version']:
        sig.append(f'CHANGES.md 最新记录 v{latest} 与 site.json version {sj["version"]} 不一致')
    if not (site / 'README.md').is_file():
        sig.append('缺 README.md（新站点说明模板约定应有）')
    if sj.get('status') == 'draft':
        sig.append('site.json status=draft（若已上线应改 live，前端可能按此降权/隐藏）')
    entry = str(sj.get('entry', 'home'))
    if sj and not (site / 'views' / f'{entry}.php').is_file():
        sig.append(f'入口视图 views/{entry}.php 不存在')
    return sig


def custom_files(site: Path):
    """相对 _template 有差异的视图/脚本（站点特有逻辑）"""
    tpl = SITES_DIR / '_template'
    out = []
    for rel in sorted(
        str(p.relative_to(site))
        for p in list((site / 'views').rglob('*.php')) if (site / 'views').is_dir()
    ) + ['assets/js/site.js']:
        fp = site / rel
        if not fp.is_file():
            continue
        tp = tpl / rel
        if not tp.is_file() or md5_of(fp) != md5_of(tp):
            out.append(rel)
    return out


def build_prompt(site: Path):
    parts, signals = [], collect_signals(site)
    parts.append(f'【站点目录】sites/{site.name}（Web 入口 /p/{site.name}）\n')
    if signals:
        parts.append('【本地审计信号】\n' + '\n'.join('- ' + s for s in signals) + '\n')
    named = ['site.json', 'views/layout.php', 'views/home.php', 'data/content.json', 'README.md']
    for rel in named:
        fp = site / rel
        if not fp.is_file():
            continue
        cap = {'site.json': 4000, 'views/layout.php': 6000, 'views/home.php': 5500,
               'data/content.json': 6000, 'README.md': 1500}[rel]
        text, trunc = read_capped(fp, cap)
        if text is not None:
            tag = '（完整）' if not trunc else '（截断）'
            parts.append(f'【文件：{rel}】{tag}\n{text}\n')
    extras = [r for r in custom_files(site) if r not in named][:4]
    for rel in extras:
        fp = site / rel
        if fp.is_file() and fp.stat().st_size < 40000:
            text, trunc = read_capped(fp, 2200)
            if text is not None:
                parts.append(f'【文件：{rel}】（相对模板有差异{"，截断" if trunc else ""}）\n{text}\n')
    css = site / 'assets' / 'css' / 'site.css'
    if css.is_file():
        parts.append(f'【其他】assets/css/site.css 共 {css.stat().st_size} 字节（未提供全文，勿给 CSS 逐字补丁）')
    return SYSTEM_PROMPT, '\n'.join(parts)


def extract_json(text: str):
    text = text.strip()
    if text.startswith('```'):
        text = re.sub(r'^```[a-zA-Z]*\n?', '', text)
        text = re.sub(r'\n?```$', '', text.strip())
    try:
        return json.loads(text)
    except Exception:
        pass
    start = text.find('{')
    if start < 0:
        return None
    depth = 0
    in_str = esc = False
    for i in range(start, len(text)):
        c = text[i]
        if in_str:
            if esc:
                esc = False
            elif c == '\\':
                esc = True
            elif c == '"':
                in_str = False
            continue
        if c == '"':
            in_str = True
        elif c == '{':
            depth += 1
        elif c == '}':
            depth -= 1
            if depth == 0:
                try:
                    return json.loads(text[start:i + 1])
                except Exception:
                    return None
    return None


def call_bl(user: str, timeout: int):
    env = dict(os.environ)
    env.update({'BAILIAN_CALLER_TYPE': 'script', 'BAILIAN_CALLER_NAME': HOST, 'NO_COLOR': '1'})
    cmd = ['bl', 'text', 'chat', '--enable-search', 'false', '--enable-thinking', 'false',
           '--max-tokens', '4096', '--temperature', '0.3', '--timeout', str(timeout), '--output', 'json',
           '--system', SYSTEM_PROMPT, '--message', user]
    r = subprocess.run(cmd, capture_output=True, text=True, timeout=timeout + 60, env=env)
    if r.returncode != 0:
        raise RuntimeError(f'bl exit={r.returncode}: {(r.stderr or r.stdout)[:400]}')
    data = json.loads(r.stdout)
    content = data['choices'][0]['message']['content']
    usage = data.get('usage', {})
    return content, usage


def apply_patches(site: Path, patches: list):
    applied, skipped = [], []
    originals = {}
    for p in patches or []:
        rel, find, repl = str(p.get('file', '')), str(p.get('find', '')), str(p.get('replace', ''))
        fp = (site / rel).resolve()
        if not str(fp).startswith(str(site.resolve())) or not fp.is_file():
            skipped.append({'file': rel, 'reason': '文件不存在或越界', 'find': find[:60]})
            continue
        if not find:
            skipped.append({'file': rel, 'reason': 'find 为空', 'find': ''})
            continue
        try:
            cur = fp.read_text(encoding='utf-8')
        except Exception:
            cur = fp.read_text(encoding='utf-8', errors='replace')
        if fp not in originals:
            originals[fp] = cur
        cnt = cur.count(find)
        if cnt != 1:
            skipped.append({'file': rel, 'reason': f'find 出现 {cnt} 次（需恰好 1 次）', 'find': find[:60]})
            continue
        new = cur.replace(find, repl)
        if rel.endswith('.json'):
            try:
                json.loads(new)
            except Exception as e:
                skipped.append({'file': rel, 'reason': f'替换后 JSON 无效：{e}', 'find': find[:60]})
                continue
        fp.write_text(new, encoding='utf-8')
        applied.append({'file': rel, 'note': str(p.get('note', ''))[:80]})
    # PHP 语法校验，失败回滚该文件全部补丁
    php = shutil.which('php')
    if php:
        touched = {f for f in originals if f.suffix == '.php'}
        for fp in touched:
            r = subprocess.run([php, '-l', str(fp)], capture_output=True, text=True)
            if r.returncode != 0:
                fp.write_text(originals[fp], encoding='utf-8')
                applied = [a for a in applied if (site / a['file']).resolve() != fp]
                skipped.append({'file': str(fp.relative_to(site)), 'reason': f'php -l 失败已回滚：{r.stdout[:120]}', 'find': ''})
    return applied, skipped


def apply_meta(site: Path, meta: dict, bumped: bool):
    """写 site.json：文案更新 +（有任一改动时）版本 +1 与 updated 日期"""
    sj_path = site / 'site.json'
    if not sj_path.is_file():
        return None
    sj = json.loads(sj_path.read_text(encoding='utf-8'))
    before = dict(sj)
    note = None
    if meta and (meta.get('title') or meta.get('desc')):
        if meta.get('title'):
            sj['title'] = str(meta['title']).strip()
        if meta.get('desc'):
            sj['desc'] = str(meta['desc']).strip()
        note = str(meta.get('why', ''))[:120]
    if sj != before or bumped:
        vers = re.match(r'^(\d+)\.(\d+)\.(\d+)', str(sj.get('version', '0.0.0')))
        if vers:
            sj['version'] = f'{vers.group(1)}.{vers.group(2)}.{int(vers.group(3)) + 1}'
        sj['updated'] = TODAY
    if sj != before:
        sj_path.write_text(json.dumps(sj, ensure_ascii=False, indent=4) + '\n', encoding='utf-8')
        return {'title': sj.get('title'), 'desc': sj.get('desc'), 'why': note}
    return None


def append_changes(site: Path, issues, applied, skipped, meta):
    ch = site / 'CHANGES.md'
    sj = {}
    try:
        sj = json.loads((site / 'site.json').read_text(encoding='utf-8'))
    except Exception:
        pass
    ver = sj.get('version', '')
    lines = [f'## v{ver} · {TODAY} · bl 批量质检优化\n', '### 发现的 3 个问题（bl text chat / qwen3.8-max）']
    for i, it in enumerate(issues[:3], 1):
        lines.append(f"{i}. {it.get('problem','')}（证据：{it.get('evidence','')}）")
    lines.append('\n### 改了什么')
    if meta:
        lines.append(f"- site.json 文案：title/desc 更新（{meta.get('why') or 'bl 审计建议'}）")
    for a in applied:
        lines.append(f"- {a['file']}：{a.get('note') or '按审计问题修补'}")
    if not applied and not meta:
        lines.append('- 本轮未自动改文件（补丁未通过精确匹配校验，见下）')
    lines.append('\n### 为什么')
    lines.append('- 用户要求逐站指出 3 个问题并批量优化；补丁经精确匹配 + JSON/PHP 语法校验后应用')
    if skipped:
        lines.append('\n### 下一步（未自动应用，需人工）')
        for s in skipped:
            lines.append(f"- {s['file']}: {s['reason']}")
    text = ch.read_text(encoding='utf-8') if ch.is_file() else f'# 迭代记录 — {sj.get("title", site.name)}\n'
    m = re.search(r'^# .*\n', text)
    insert_at = m.end() if m else 0
    ch.write_text(text[:insert_at] + '\n' + '\n'.join(lines) + '\n' + text[insert_at:], encoding='utf-8')


def process_site(name: str, dry: bool, force: bool, timeout: int):
    site = SITES_DIR / name
    rec = {'site': name, 'status': 'ok'}
    ch = site / 'CHANGES.md'
    if ch.is_file() and MARKER in ch.read_text(encoding='utf-8', errors='replace') and not force:
        rec['status'] = 'skip(已处理)'
        return rec
    if not (site / 'site.json').is_file() and not any(site.rglob('*')):
        rec['status'] = 'skip(空目录)'
        return rec
    sys_p, user = build_prompt(site)
    if dry:
        rec.update(status='dry', prompt_chars=len(user), signals=collect_signals(site))
        return rec
    content = None
    err = None
    usage = {}
    for attempt in (1, 2):
        try:
            u = user if attempt == 1 else user + '\n\n注意：上次输出无法解析。这次必须只输出一个 JSON 对象。'
            content, usage = call_bl(u, timeout)
            parsed = extract_json(content)
            if parsed:
                break
            err = 'JSON 解析失败'
            content = None
        except Exception as e:
            err = str(e)[:300]
            content = None
            time.sleep(2)
    if not content:
        rec.update(status=f'fail: {err}', raw=(content or err)[:500])
        return rec
    parsed = extract_json(content)
    issues = parsed.get('issues') or []
    rec.update(issues=issues, tokens=usage.get('total_tokens'))
    applied, skipped = apply_patches(site, parsed.get('patches'))
    meta = apply_meta(site, parsed.get('site_meta'), bool(applied))
    append_changes(site, issues, applied, skipped, meta)
    rec.update(applied=applied, skipped=skipped, meta=meta)
    raw_dir = REPORT_DIR / 'raw'
    raw_dir.mkdir(parents=True, exist_ok=True)
    (raw_dir / f'{name}.json').write_text(
        json.dumps({'request_signals': collect_signals(site), 'response': parsed}, ensure_ascii=False, indent=2),
        encoding='utf-8')
    return rec


def write_summary(records: list):
    REPORT_DIR.mkdir(parents=True, exist_ok=True)
    lines = [f'# 站点批量质检优化报告 · {TODAY}', '',
             f'- 工具链：`bl text chat`（qwen3.8-max，enable-search=false，temperature=0.3）+ 本地确定性审计 + 精确补丁应用',
             f'- 站点数：{len(records)}；成功 {sum(1 for r in records if r["status"]=="ok")}；'
             f'应用补丁 {sum(len(r.get("applied",[])) for r in records)} 个；跳过补丁 {sum(len(r.get("skipped",[])) for r in records)} 个；'
             f'文案更新 {sum(1 for r in records if r.get("meta"))} 站', '']
    lines += ['| 站点 | 状态 | 3 个问题 | 补丁 应用/跳过 | 文案 |', '|---|---|---|---|---|']
    for r in records:
        probs = '；'.join((i.get('problem') or '')[:38] for i in (r.get('issues') or [])[:3]) or '—'
        pa, ps = len(r.get('applied', [])), len(r.get('skipped', []))
        meta = '✔' if r.get('meta') else ''
        lines.append(f"| {r['site']} | {r['status']} | {probs} | {pa}/{ps} | {meta} |")
    fails = [r for r in records if str(r['status']).startswith('fail') or 'skip' in str(r['status'])]
    if fails:
        lines += ['', '## 异常/跳过明细']
        for r in fails:
            lines.append(f"- {r['site']}: {r['status']} {str(r.get('raw',''))[:120]}")
    (REPORT_DIR / 'SUMMARY.md').write_text('\n'.join(lines) + '\n', encoding='utf-8')


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument('--sites', default='')
    ap.add_argument('--workers', type=int, default=4)
    ap.add_argument('--timeout', type=int, default=240)
    ap.add_argument('--dry', action='store_true')
    ap.add_argument('--force', action='store_true')
    args = ap.parse_args()
    if args.sites:
        names = [n for n in args.sites.split(',') if n]
    else:
        names = sorted(p.name for p in SITES_DIR.iterdir() if p.is_dir() and not p.name.startswith('.'))
    records = [None] * len(names)
    with concurrent.futures.ThreadPoolExecutor(max_workers=args.workers) as pool:
        futs = {pool.submit(process_site, n, args.dry, args.force, args.timeout): i for i, n in enumerate(names)}
        for fut in concurrent.futures.as_completed(futs):
            i = futs[fut]
            try:
                records[i] = fut.result()
            except Exception as e:
                records[i] = {'site': names[i], 'status': f'crash: {e}'}
            r = records[i]
            print(f"[{i+1}/{len(names)}] {r['site']}: {r['status']} "
                  f"applied={len(r.get('applied',[]))} skipped={len(r.get('skipped',[]))}", flush=True)
    if not args.dry:
        write_summary([r for r in records if r])
    print('DONE')


if __name__ == '__main__':
    main()
