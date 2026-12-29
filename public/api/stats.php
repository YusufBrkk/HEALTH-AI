<?php
declare(strict_types=1);

require_once __DIR__ . '/../../src/bootstrap.php';
[$config, $pdo] = healthai_bootstrap();

$total = (int) $pdo->query('SELECT COUNT(*) FROM conversations')->fetchColumn();
$avgMs = (int) round((float) ($pdo->query('SELECT AVG(response_time_ms) FROM conversations')->fetchColumn() ?: 0));
$modes = $pdo->query('SELECT mode, COUNT(*) AS cnt FROM conversations GROUP BY mode')->fetchAll();
$evalCount = (int) $pdo->query('SELECT COUNT(*) FROM evaluations')->fetchColumn();
$evalAvg = $pdo->query('SELECT AVG((accuracy + relevance + clarity + source_score) / 4.0) FROM evaluations')->fetchColumn();
$entries = KnowledgeBase::load($config['knowledge_base_path']);
$categories = [];
foreach ($entries as $entry) {
    $cat = (string) ($entry['category'] ?? 'Genel');
    $categories[$cat] = ($categories[$cat] ?? 0) + 1;
}

healthai_json([
    'total_questions' => $total,
    'avg_response_ms' => $avgMs,
    'modes' => $modes,
    'knowledge_count' => count($entries),
    'source_count' => array_sum(array_map(static fn(array $e): int => count($e['sources'] ?? []), $entries)),
    'categories' => $categories,
    'evaluation_count' => $evalCount,
    'evaluation_avg' => $evalAvg !== null ? round((float) $evalAvg, 2) : null,
    'api_enabled' => ($config['ai']['api_key'] ?? '') !== '',
]);
