<?php

function gua_question_id(mixed $value): ?string {
    if (!is_string($value) && !is_int($value)) return null;
    $id = (string)$value;
    return preg_match('/^\d{3,20}$/D', $id) ? $id : null;
}

/** @return array{topic: array, question: array}|null */
function gua_catalog_find(array $site, string $id): ?array {
    $content = proto_data($site, 'content');
    foreach (($content['blocks'] ?? []) as $block) {
        if (($block['type'] ?? '') !== 'gua-topics') continue;
        foreach (($block['topics'] ?? []) as $topic) {
            foreach (($topic['questions'] ?? []) as $question) {
                if ((string)($question['id'] ?? '') === $id) {
                    return ['topic' => $topic, 'question' => $question];
                }
            }
        }
    }
    return null;
}
