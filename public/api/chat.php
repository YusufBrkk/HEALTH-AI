<?php
declare(strict_types=1);

require_once __DIR__ . '/../../src/bootstrap.php';
[$config, $pdo] = healthai_bootstrap();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    healthai_json(['error' => 'Yalnızca POST isteği kabul edilir.'], 405);
}
Csrf::verifyRequest();

$body = json_decode((string) file_get_contents('php://input'), true);
$question = is_array($body) && isset($body['question']) ? trim((string) $body['question']) : '';

if ($question === '') {
    healthai_json(['error' => 'Soru boş olamaz.'], 422);
}
if (mb_strlen($question, 'UTF-8') > $config['max_question_length']) {
    healthai_json(['error' => 'Soru en fazla ' . $config['max_question_length'] . ' karakter olabilir.'], 422);
}

// Oturum başına basit hız sınırı (dakikada N soru)
$now = time();
$_SESSION['rate_times'] = array_values(array_filter(
    $_SESSION['rate_times'] ?? [],
    static fn(int $t): bool => ($now - $t) < 60
));
if (count($_SESSION['rate_times']) >= $config['rate_limit_per_minute']) {
    healthai_json(['error' => 'Çok fazla istek gönderildi. Lütfen bir dakika bekleyin.'], 429);
}
$_SESSION['rate_times'][] = $now;

$entries = KnowledgeBase::load($config['knowledge_base_path']);
$provider = new AiProvider($config, $entries);
$result = $provider->answer($question);

$userId = healthai_user_id($pdo);
$stmt = $pdo->prepare(
    'INSERT INTO conversations (user_id, question, answer, sources, mode, response_time_ms) VALUES (?, ?, ?, ?, ?, ?)'
);
$stmt->execute([
    $userId,
    $question,
    $result['answer'],
    json_encode($result['sources'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
    $result['mode'],
    $result['response_time_ms'],
]);

healthai_json([
    'conversation_id' => (int) $pdo->lastInsertId(),
    'question' => $question,
    'answer' => $result['answer'],
    'sources' => $result['sources'],
    'mode' => $result['mode'],
    'response_time_ms' => $result['response_time_ms'],
    'matched' => $result['matched'],
    'note' => $result['note'] ?? '',
    'disclaimer' => $config['disclaimer'],
]);
