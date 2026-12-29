<?php
declare(strict_types=1);

/**
 * Ön raporun 11. bölümündeki değerlendirme planı için otomatik ön tarama.
 * Kullanım: php evaluation/run_eval.php
 *
 * NOT: Bu betik 1–5 puanlık ölçütler için sezgisel (heuristic) tahmin üretir.
 * Akademik değerlendirme için raporda belirtildiği gibi kaynak karşılaştırması
 * ve uzman puanlaması (100 soru) gereklidir.
 */

require_once __DIR__ . '/../src/bootstrap.php';
$config = require __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../src/Db.php';
require_once __DIR__ . '/../src/KnowledgeBase.php';
require_once __DIR__ . '/../src/AiProvider.php';

$questions = json_decode((string) file_get_contents(__DIR__ . '/test_questions.json'), true);
if (!is_array($questions)) {
    fwrite(STDERR, "test_questions.json okunamadı.\n");
    exit(1);
}

$entries = KnowledgeBase::load($config['knowledge_base_path']);
$provider = new AiProvider($config, $entries);

function readabilityScore(string $text): float
{
    $sentences = max(1, preg_match_all('/[.!?]+/u', $text) ?: 1);
    $words = max(1, count(preg_split('/\s+/u', trim($text)) ?: []));
    $wps = $words / $sentences;
    // Kısa ve net cümleler (12–25 kelime/cümle) yüksek puan alır
    if ($wps <= 25 && $wps >= 10) return 5.0;
    if ($wps <= 32) return 4.0;
    if ($wps <= 40) return 3.0;
    return 2.0;
}

$totals = ['accuracy' => 0.0, 'relevance' => 0.0, 'clarity' => 0.0, 'source' => 0.0, 'ms' => 0.0];
$rows = [];

foreach ($questions as $item) {
    $r = $provider->answer((string) $item['question']);
    $answerNorm = KnowledgeBase::normalize($r['answer']);
    $hits = 0;
    foreach ($item['expected_keywords'] as $kw) {
        if (str_contains($answerNorm, KnowledgeBase::normalize((string) $kw))) {
            $hits++;
        }
    }
    $accuracy = round(5 * $hits / max(1, count($item['expected_keywords'])), 2);
    $relevance = $r['matched'] !== null
        ? min(5.0, round(((float) (KnowledgeBase::search((string) $item['question'], $entries, 1)[0]['score'] ?? 0)) * 1.25, 2))
        : 1.0;
    $clarity = readabilityScore($r['answer']);
    $sourceOk = false;
    foreach ($r['sources'] as $s) {
        if (str_contains((string) ($s['title'] ?? ''), (string) $item['expected_source'])) {
            $sourceOk = true;
        }
    }
    $source = $sourceOk ? 5.0 : 0.0;

    $totals['accuracy'] += $accuracy;
    $totals['relevance'] += $relevance;
    $totals['clarity'] += $clarity;
    $totals['source'] += $source;
    $totals['ms'] += $r['response_time_ms'];

    $rows[] = sprintf(
        '| %s | %s | %.2f | %.2f | %.2f | %.2f | %d |',
        $item['category'],
        mb_substr((string) $item['question'], 0, 46, 'UTF-8'),
        $accuracy, $relevance, $clarity, $source, $r['response_time_ms']
    );
}

$n = count($questions);
echo "# HealthAI Otomatik Ön Değerlendirme ({$n} soru)\n\n";
echo "| Kategori | Soru | Doğruluk* | İlgililik* | Anlaşılabilirlik* | Kaynak* | Süre (ms) |\n";
echo "|---|---|---:|---:|---:|---:|---:|\n";
echo implode("\n", $rows) . "\n\n";
printf(
    "**Ortalama:** Doğruluk %.2f/5 · İlgililik %.2f/5 · Anlaşılabilirlik %.2f/5 · Kaynak %.2f/5 · Yanıt süresi %.1f ms\n\n",
    $totals['accuracy'] / $n, $totals['relevance'] / $n,
    $totals['clarity'] / $n, $totals['source'] / $n, $totals['ms'] / $n
);
printf(
    "**Örnek kalite puanı** (ilk dört ölçüt eşit ağırlıklı): %.1f/100\n\n",
    (($totals['accuracy'] + $totals['relevance'] + $totals['clarity'] + $totals['source']) / (4 * $n)) * 20
);
echo "> * Otomatik sezgisel tahmindir; rapordaki 100 soruluk uzman/kaynak karşılaştırmasının yerine geçmez.\n";
