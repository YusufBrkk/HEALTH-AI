<?php
declare(strict_types=1);

require_once __DIR__ . '/../../src/bootstrap.php';
[$config, $pdo] = healthai_bootstrap();
$userId = healthai_user_id($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::verifyRequest();
    $body = json_decode((string) file_get_contents('php://input'), true);
    if (!is_array($body)) {
        healthai_json(['error' => 'Geçersiz istek.'], 422);
    }
    $question = trim((string) ($body['question'] ?? ''));
    $answer = trim((string) ($body['answer'] ?? ''));
    $category = trim((string) ($body['category'] ?? 'Genel'));
    $comment = trim((string) ($body['comment'] ?? ''));

    $scores = [];
    foreach (['accuracy', 'relevance', 'clarity', 'source_score'] as $field) {
        $v = filter_var($body[$field] ?? null, FILTER_VALIDATE_INT);
        if ($v === false || $v < 1 || $v > 5) {
            healthai_json(['error' => 'Tüm ölçütler 1–5 arasında puanlanmalıdır.'], 422);
        }
        $scores[$field] = $v;
    }
    if ($question === '' || mb_strlen($question, 'UTF-8') > 500) {
        healthai_json(['error' => 'Soru metni geçersiz.'], 422);
    }
    if ($answer === '') {
        healthai_json(['error' => 'Değerlendirilecek yanıt boş.'], 422);
    }

    $stmt = $pdo->prepare(
        'INSERT INTO evaluations (user_id, category, question, answer, accuracy, relevance, clarity, source_score, response_time_ms, comment)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $userId,
        mb_substr($category, 0, 60, 'UTF-8'),
        $question,
        $answer,
        $scores['accuracy'],
        $scores['relevance'],
        $scores['clarity'],
        $scores['source_score'],
        max(0, (int) ($body['response_time_ms'] ?? 0)),
        mb_substr($comment, 0, 1000, 'UTF-8'),
    ]);

    healthai_json(['ok' => true, 'id' => (int) $pdo->lastInsertId()], 201);
}

$rows = $pdo->prepare('SELECT * FROM evaluations WHERE user_id = ? ORDER BY id DESC LIMIT 100');
$rows->execute([$userId]);
$items = $rows->fetchAll();
$sum = ['accuracy' => 0, 'relevance' => 0, 'clarity' => 0, 'source_score' => 0];
foreach ($items as $r) {
    foreach ($sum as $k => $_) {
        $sum[$k] += (int) $r[$k];
    }
}
$n = count($items);
$avg = [];
foreach ($sum as $k => $v) {
    $avg[$k] = $n > 0 ? round($v / $n, 2) : 0;
}
$quality = $n > 0 ? round(array_sum($avg) / 4 * 20, 1) : 0;

healthai_json(['evaluations' => array_reverse($items), 'count' => $n, 'averages' => $avg, 'quality_score' => $quality]);
