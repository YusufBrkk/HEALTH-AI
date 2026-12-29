<?php
declare(strict_types=1);

/** Yerel Türkçe sağlık bilgi tabanı (MedQuAD mantığında küçük örnek küme). */
final class KnowledgeBase
{
    /** @return array<int,array<string,mixed>> */
    public static function load(string $path): array
    {
        if (!is_file($path)) {
            throw new RuntimeException('Bilgi tabanı bulunamadı: ' . $path);
        }
        $data = json_decode((string) file_get_contents($path), true);
        if (!is_array($data)) {
            throw new RuntimeException('Bilgi tabanı JSON biçimi geçersiz.');
        }
        return $data;
    }

    public static function normalize(string $text): string
    {
        $text = str_replace(['İ', 'I'], 'i', $text); // Türkçe arama kolaylığı
        $text = mb_strtolower($text, 'UTF-8');
        $text = str_replace('ı', 'i', $text);
        $text = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $text) ?? '';
        return trim(preg_replace('/\s+/u', ' ', $text) ?? '');
    }

    /**
     * Soru ile bilgi tabanı kayıtları arasında basit anahtar kelime puanlaması yapar.
     * @param array<int,array<string,mixed>> $entries
     * @return array<int,array<string,mixed>> (score alanı eklenmiş, azalan sırada)
     */
    public static function search(string $question, array $entries, int $limit = 3): array
    {
        $q = self::normalize($question);
        if ($q === '') {
            return [];
        }
        $qTokens = array_filter(explode(' ', $q), static fn(string $t): bool => mb_strlen($t, 'UTF-8') > 2);

        $scored = [];
        foreach ($entries as $entry) {
            $score = 0.0;
            $entryTitle = self::normalize((string) $entry['question']);

            foreach ($entry['keywords'] as $keyword) {
                $k = self::normalize((string) $keyword);
                if ($k === '') {
                    continue;
                }
                if (preg_match('/(^|\s)' . preg_quote($k, '/') . '(\s|$)/u', $q) === 1) {
                    $score += 4.0;
                } elseif (str_contains($q, $k)) {
                    $score += 2.0;
                }
                if (str_contains($entryTitle, $k)) {
                    $score += 0.5;
                }
            }

            foreach ($qTokens as $token) {
                if (str_contains($entryTitle, $token)) {
                    $score += 0.35;
                }
            }

            if ($score > 0) {
                $entry['score'] = round($score, 2);
                $scored[] = $entry;
            }
        }

        usort($scored, static fn(array $a, array $b): int => $b['score'] <=> $a['score']);
        return array_slice($scored, 0, $limit);
    }

    /** API'ye bağlam (RAG) olarak verilecek güvenilir kaynak özetini üretir. */
    public static function buildContext(array $matches): string
    {
        if ($matches === []) {
            return 'İlgili doğrulanmış kaynak bulunamadı. Bilgi uydurmayın; genel bilgilendirme sınırını aşmayın.';
        }
        $blocks = [];
        foreach ($matches as $m) {
            $source = $m['sources'][0]['title'] ?? 'NIH / MedlinePlus';
            $blocks[] = sprintf(
                "[Kaynak: %s]\nKonu: %s\nBilgi: %s",
                $source,
                $m['question'],
                $m['answer']
            );
        }
        return implode("\n\n", $blocks);
    }
}
