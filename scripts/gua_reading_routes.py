#!/usr/bin/env python3
"""Prepare and validate Bailian reading-route drafts without modifying site data."""

import argparse
import hashlib
import json
import os
import subprocess
import sys
import tempfile
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
CONTENT = ROOT / "sites/zhihu-gua/data/content.json"
PROMPT = ROOT / "scripts/prompts/gua-reading-routes.md"
PUBLISHED = ROOT / "scripts/gua_reading_routes.json"


def load_json(path):
    return json.loads(Path(path).read_text(encoding="utf-8"))


def prepare(per_topic, fresh=False):
    blocks = load_json(CONTENT)["blocks"]
    topics = next(item["topics"] for item in blocks if item["id"] == "topics")
    sample = []
    previous = load_json(PUBLISHED) if fresh else []
    used = {qid for route in previous for qid in route["question_ids"]}
    for topic in topics:
        questions = [q for q in topic["questions"] if q["id"] not in used]
        if not questions:
            continue
        count = min(len(questions), per_topic)
        indices = [i * (len(questions) - 1) // max(count - 1, 1) for i in range(count)]
        sample.append({
            "topic": topic["name"],
            "questions": [{key: questions[i][key] for key in ("id", "title")} for i in indices],
        })
    instructions = PROMPT.read_text(encoding="utf-8")
    if previous:
        themes = [{"title": route["title"], "intro": route["intro"]} for route in previous]
        instructions += "\n下面是已发布的路线主题。即使题目 ID 不同，也要避开相同的阅读角度：\n"
        instructions += json.dumps(themes, ensure_ascii=False)
        underused = [
            topic["name"] for topic in topics
            if not any(q["id"] in used for q in topic["questions"])
        ]
        if underused:
            instructions += "\n优先从这些未进入路线的版块选题，每条至少优先考察其中一个版块："
            instructions += "、".join(underused)
    return [
        {"role": "system", "content": instructions},
        {"role": "user", "content": json.dumps(sample, ensure_ascii=False)},
    ]


def validate(messages, response):
    sample = json.loads(messages[-1]["content"])
    category = {q["id"]: t["topic"] for t in sample for q in t["questions"]}
    content = response["choices"][0]["message"]["content"].strip()
    if content.startswith("```json") and content.endswith("```"):
        content = content[7:-3].strip()
    routes = json.loads(content)
    if not isinstance(routes, list) or len(routes) != 3:
        raise ValueError("需要恰好 3 条路线")
    used = set()
    for index, route in enumerate(routes, start=1):
        if not isinstance(route, dict) or set(route) != {"title", "intro", "question_ids"}:
            raise ValueError(f"路线 {index} 字段不符合约定")
        title, intro, ids = (route[key] for key in ("title", "intro", "question_ids"))
        if not isinstance(title, str) or not 4 <= len(title.strip()) <= 12:
            raise ValueError(f"路线 {index} 的标题须为 4–12 字")
        if not isinstance(intro, str) or not 1 <= len(intro.strip()) <= 36:
            raise ValueError(f"路线 {index} 的简介须为 1–36 字")
        if not isinstance(ids, list) or len(ids) != 3 or any(
            not isinstance(qid, str) or qid not in category for qid in ids
        ):
            raise ValueError(f"路线 {index} 须引用恰好 3 个输入问题 ID")
        if len(set(ids)) != 3 or used.intersection(ids):
            raise ValueError(f"路线 {index} 有重复问题")
        if len({category[qid] for qid in ids}) < 2:
            raise ValueError(f"路线 {index} 须涉及至少 2 个版块")
        used.update(ids)
    return routes


def review(messages, response):
    routes = validate(messages, response)
    sample = json.loads(messages[-1]["content"])
    questions = {
        q["id"]: {"id": q["id"], "title": q["title"], "topic": topic["topic"]}
        for topic in sample for q in topic["questions"]
    }
    return {
        "usage": response.get("usage", {}),
        "routes": [
            {**route, "source_questions": [questions[qid] for qid in route["question_ids"]]}
            for route in routes
        ],
    }


def verify():
    content = load_json(CONTENT)
    topics = next(block["topics"] for block in content["blocks"] if block["id"] == "topics")
    questions = {q["id"]: (topic["id"], q["title"]) for topic in topics for q in topic["questions"]}
    published = load_json(PUBLISHED)
    used = set()
    for route in published:
        ids = route["question_ids"]
        if len(ids) != 3 or len(set(ids)) != 3 or used.intersection(ids):
            raise ValueError(f"发布路线题目数量错误或重复：{route['title']}")
        if len({questions[qid][0] for qid in ids}) < 2:
            raise ValueError(f"发布路线须跨版块：{route['title']}")
        used.update(ids)
    rendered = next(block["groups"] for block in content["blocks"] if block["id"] == "reading-routes")
    expected = [(r["title"], r["intro"], r["question_ids"]) for r in published]
    actual = [(r["title"], r["intro"], [a["query"]["q"] for a in r["links"]]) for r in rendered]
    if actual != expected or any(
        link["view"] != "gua" or link["label"] != questions[link["query"]["q"]][1]
        for group in rendered for link in group["links"]
    ):
        raise ValueError("生成的首页路线与发布稿或原题标题不一致")
    return {"routes": len(published), "questions": len(used)}


def request_key(messages, model):
    request = {"model": model, "messages": messages, "thinking": False, "max_tokens": 1200}
    canonical = json.dumps(request, sort_keys=True, ensure_ascii=False).encode()
    return hashlib.sha256(canonical).hexdigest()


def draft(messages_path, model, cache_dir):
    messages = load_json(messages_path)
    cached = Path(cache_dir) / f"{request_key(messages, model)}.json"
    if cached.is_file():
        return {"cache_hit": True, **review(messages, load_json(cached))}
    proc = subprocess.run(
        ["bl", "text", "chat", "--config", "token-plan", "--model", model,
         "--enable-thinking", "false", "--max-tokens", "1200", "--timeout", "45",
         "--output", "json", "--messages-file", messages_path],
        check=True, capture_output=True, text=True,
        env={**os.environ, "BAILIAN_CALLER_TYPE": "script", "BAILIAN_CALLER_NAME": "codex"},
    )
    response = json.loads(proc.stdout)
    result = review(messages, response)
    cached.parent.mkdir(parents=True, exist_ok=True)
    with tempfile.TemporaryDirectory(dir=cached.parent) as folder:
        temporary = Path(folder) / "response.json"
        temporary.write_text(json.dumps(response, ensure_ascii=False), encoding="utf-8")
        temporary.replace(cached)
    return {"cache_hit": False, **result}


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    commands = parser.add_subparsers(dest="command", required=True)
    generate = commands.add_parser("prepare", help="输出可传给 BL 的消息 JSON")
    generate.add_argument("--per-topic", type=int, choices=range(2, 6), default=3)
    generate.add_argument("--fresh", action="store_true", help="排除已发布路线中的题目")
    for name, description in (("check", "输出结构校验后的草稿"), ("review", "附上原题和版块，便于编辑逐题核对")):
        command = commands.add_parser(name, help=description)
        command.add_argument("messages")
        command.add_argument("response")
    commands.add_parser("verify", help="核对发布稿、构建结果和原题是否一致")
    fingerprint = commands.add_parser("fingerprint", help="生成由消息和模型共同决定的缓存键")
    fingerprint.add_argument("messages")
    fingerprint.add_argument("--model", required=True)
    run = commands.add_parser("draft", help="调用 BL 或复用已校验缓存，并输出待审草稿")
    run.add_argument("messages")
    run.add_argument("--model", default="qwen3.6-flash")
    run.add_argument("--cache-dir", required=True)
    args = parser.parse_args()

    try:
        if args.command == "prepare":
            result = prepare(args.per_topic, args.fresh)
        elif args.command == "verify":
            result = verify()
        elif args.command == "fingerprint":
            print(request_key(load_json(args.messages), args.model))
            return
        elif args.command == "draft":
            result = draft(args.messages, args.model, args.cache_dir)
        else:
            action = review if args.command == "review" else validate
            result = action(load_json(args.messages), load_json(args.response))
    except subprocess.CalledProcessError as error:
        sys.exit(f"BL 请求失败：{error.stderr.strip() or error.returncode}")
    except (ValueError, KeyError, IndexError, TypeError, OSError, StopIteration) as error:
        sys.exit(f"路线处理失败：{error}")
    print(json.dumps(result, ensure_ascii=False, indent=2))


if __name__ == "__main__":
    main()
