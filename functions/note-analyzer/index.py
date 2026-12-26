"""Yandex Cloud Function: анализ текста заметки SnowNotes.

Принимает JSON {"title": "...", "content": "..."} и возвращает:
- word_count: количество слов
- reading_time_sec: ориентировочное время чтения в секундах (~180 слов/мин)
- tags: до 3 ключевых тегов (явные #хештеги + наиболее частые значимые слова)

Точка входа в Yandex Cloud Functions: index.handler
"""

from __future__ import annotations

import base64
import json
import os
import re
from collections import Counter
from typing import Any

WORD_RE = re.compile(r"[a-zA-Zа-яА-ЯёЁ0-9]+", re.UNICODE)
HASHTAG_RE = re.compile(r"#([a-zA-Zа-яА-ЯёЁ0-9_-]{2,24})", re.UNICODE)

STOPWORDS = {
    # Русские стоп-слова
    "быть", "весь", "вот", "все", "всего", "всех", "вы", "где", "даже", "для",
    "до", "его", "ее", "если", "есть", "еще", "ещё", "или", "им", "их", "как",
    "какой", "когда", "кто", "ли", "либо", "меня", "мне", "можно", "мы", "на",
    "над", "надо", "наш", "него", "нее", "нет", "ни", "них", "но", "нужно",
    "об", "один", "она", "они", "оно", "от", "очень", "по", "под", "после",
    "при", "про", "раз", "сам", "себя", "сейчас", "со", "так", "также", "там",
    "тебя", "тем", "теперь", "то", "того", "тоже", "только", "том", "тут",
    "ты", "уже", "хотя", "чего", "чем", "что", "чтобы", "эта", "эти", "это",
    "этого", "этой", "этом", "этот",
    # Английские стоп-слова
    "about", "after", "all", "also", "and", "are", "been", "but", "can", "for",
    "from", "have", "into", "just", "more", "not", "only", "other", "our",
    "out", "over", "some", "such", "than", "that", "the", "their", "them",
    "then", "there", "these", "they", "this", "very", "was", "were", "what",
    "when", "which", "will", "with", "would", "your",
}


def _json_response(status_code: int, payload: dict[str, Any]) -> dict[str, Any]:
    return {
        "statusCode": status_code,
        "headers": {
            "Content-Type": "application/json; charset=utf-8",
        },
        "body": json.dumps(payload, ensure_ascii=False),
    }


def _extract_payload(event: dict[str, Any]) -> dict[str, Any]:
    if "body" in event and event["body"] is not None:
        raw_body = event["body"]
        if event.get("isBase64Encoded") and isinstance(raw_body, str):
            raw_body = base64.b64decode(raw_body).decode("utf-8")
        if isinstance(raw_body, str):
            return json.loads(raw_body) if raw_body.strip() else {}
        if isinstance(raw_body, dict):
            return raw_body
    return event if isinstance(event, dict) else {}


def _check_auth(event: dict[str, Any]) -> bool:
    expected = os.environ.get("ANALYZER_TOKEN", "").strip()
    if not expected:
        return True
    headers = event.get("headers") or {}
    lowered = {str(k).lower(): str(v) for k, v in headers.items()}
    return lowered.get("x-analyzer-token") == expected


def analyze_text(title: str, content: str) -> dict[str, Any]:
    title_clean = (title or "").strip()
    content_clean = (content or "").strip()

    if not content_clean or content_clean == title_clean:
        combined = title_clean
    elif not title_clean:
        combined = content_clean
    else:
        combined = f"{title_clean} {content_clean}"

    words = WORD_RE.findall(combined)
    word_count = len(words)
    reading_time_sec = max(1, round(word_count / 3.0)) if word_count > 0 else 0

    # 1. Сначала берём явные #хештеги, если пользователь их указал
    tags: list[str] = []
    for match in HASHTAG_RE.findall(combined):
        tag = match.lower()
        if tag not in tags:
            tags.append(tag)
        if len(tags) >= 3:
            break

    # 2. Добираем до 3 тегов из наиболее частых значимых слов
    if len(tags) < 3:
        candidates = [
            w.lower()
            for w in words
            if len(w) >= 4 and not w.isdigit() and w.lower() not in STOPWORDS
        ]
        for word, _ in Counter(candidates).most_common(10):
            if word not in tags:
                tags.append(word)
            if len(tags) >= 3:
                break

    return {
        "word_count": word_count,
        "reading_time_sec": reading_time_sec,
        "tags": tags,
    }


def handler(event: dict[str, Any], context: Any) -> dict[str, Any]:
    if not _check_auth(event or {}):
        return _json_response(401, {"error": "Unauthorized"})

    try:
        payload = _extract_payload(event or {})
    except (ValueError, TypeError) as exc:
        return _json_response(400, {"error": f"Invalid JSON payload: {exc}"})

    title = str(payload.get("title", ""))
    content = str(payload.get("content", ""))

    result = analyze_text(title, content)
    return _json_response(200, result)
