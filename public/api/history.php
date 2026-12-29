<?php
declare(strict_types=1);

require_once __DIR__ . '/../../src/bootstrap.php';
[$config, $pdo] = healthai_bootstrap();
$userId = healthai_user_id($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    Csrf::verifyRequest();
    $pdo->prepare('DELETE FROM conversations WHERE user_id = ?')->execute([$userId]);
    healthai_json(['ok' => true, 'message' => 'Soru geçmişi temizlendi.']);
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    healthai_json(['error' => 'Desteklenmeyen yöntem.'], 405);
}

$stmt = $pdo->prepare(
    'SELECT id, question, answer, sources, mode, response_time_ms, created_at
     FROM conversations WHERE user_id = ? ORDER BY id DESC LIMIT ?'
);
$stmt->bindValue(1, $userId, PDO::PARAM_INT);
$stmt->bindValue(2, (int) $config['history_limit'], PDO::PARAM_INT);
$stmt->execute();

$rows = array_map(static function (array $row): array {
    $row['sources'] = json_decode((string) ($row['sources'] ?? '[]'), true) ?: [];
    $row['response_time_ms'] = (int) $row['response_time_ms'];
    return $row;
}, $stmt->fetchAll());

healthai_json(['conversations' => array_reverse($rows)]);
