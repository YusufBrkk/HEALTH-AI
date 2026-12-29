<?php
declare(strict_types=1);

/** YZ API (OpenAI uyumlu) + yerel bilgi tabanı yedekli yanıt üretici. */
final class AiProvider
{
    private const EMERGENCY_PATTERNS = [
        'kalp krizi', 'nefes alam', 'bayıldı', 'bilinç kaybı', 'intihar',
        'zehirlen', 'anafilaksi', 'boğul', 'felç', 'inme geçir', 'şiddetli kanama',
        'en şiddetli baş ağrım', 'acil durum', '112',
    ];

    /** @param array<string,mixed> $config @param array<int,array<string,mixed>> $entries */
    public function __construct(private array $config, private array $entries) {}

    /** @return array{answer:string,sources:array<int,array<string,string>>,mode:string,response_time_ms:int,matched:?string} */
    public function answer(string $question): array
    {
        $start = microtime(true);
        $matches = KnowledgeBase::search($question, $this->entries, 3);
        $emergency = $this->isEmergency($question);
        // Yalnızca anlamlı eşleşen kayıtların kaynaklarını göster (zayıf kelime örtüşmesini ele)
        $sources = [];
        foreach ($matches as $m) {
            if ((float) $m['score'] < 2.0) {
                continue;
            }
            foreach ($m['sources'] as $s) {
                $sources[$s['url']] = $s;
            }
        }

        $apiKey = $this->config['ai']['api_key'];
        $mode = 'local';
        $note = '';

        if ($apiKey !== '') {
            try {
                $generated = $this->callApi($question, KnowledgeBase::buildContext($matches), $apiKey);
                $mode = 'api';
            } catch (Throwable $e) {
                $generated = null;
                $note = 'YZ API’sine ulaşılamadığı için yerel bilgi tabanına geçildi. ';
            }
        } else {
            $generated = null;
        }

        $matched = null;
        if ($generated !== null) {
            $answer = $generated;
            $matched = $matches[0]['id'] ?? null;
        } elseif ($matches !== [] && (float) $matches[0]['score'] >= 2.0) {
            $answer = (string) $matches[0]['answer'];
            $matched = (string) $matches[0]['id'];
        } else {
            $answer = 'Bu soru için doğrulanmış yerel bilgi tabanımda yeterli kaynak bulamadım. '
                . 'Genel sağlık bilgileri için güvenilir kaynaklara (ör. NIH / MedlinePlus, Sağlık Bakanlığı) '
                . 'başvurabilir veya bir sağlık uzmanına danışabilirsiniz. Kişisel tanı ve tedavi önerisi veremem.';
            $sources = [];
        }

        if ($emergency) {
            $answer = $this->config['emergency_notice'] . "\n\n" . $answer;
        }
        $answer = trim($answer) . "\n\n" . $this->config['disclaimer'];

        return [
            'answer' => $answer,
            'sources' => array_values($sources),
            'mode' => $mode,
            'response_time_ms' => (int) round((microtime(true) - $start) * 1000),
            'matched' => $matched,
            'note' => $note,
        ];
    }

    private function isEmergency(string $question): bool
    {
        $q = KnowledgeBase::normalize($question);
        foreach (self::EMERGENCY_PATTERNS as $pattern) {
            if (str_contains($q, KnowledgeBase::normalize($pattern))) {
                return true;
            }
        }
        return false;
    }

    private function callApi(string $question, string $context, string $apiKey): ?string
    {
        $ai = $this->config['ai'];
        $system = "Sen \"HealthAI\" adlı, yalnızca genel sağlık bilgilendirmesi yapan bir asistansın."
            . " Kurallar: (1) Asla doktor gibi davranma, tanı koyma, ilaç dozu veya tedavi reçetesi verme."
            . " (2) Yalnızca aşağıdaki doğrulanmış kaynak metnine dayanarak Türkçe, sade ve anlaşılır yanıt ver."
            . " (3) Kaynakta olmayan bilgi uydurma; yetersizse bunu açıkça söyle."
            . " (4) Acil/yaşamı tehdit eden belirtilerde 112'ye başvurulmasını söyle."
            . " (5) Yanıtın sonuna doktor uyarısı ekleme; uygulama bunu otomatik ekliyor."
            . "\n\nDOĞRULANMIŞ KAYNAKLAR:\n" . $context;

        $payload = json_encode([
            'model' => $ai['model'],
            'temperature' => 0.2,
            'max_tokens' => 500,
            'messages' => [
                ['role' => 'system', 'content' => $system],
                ['role' => 'user', 'content' => $question],
            ],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $ch = curl_init($ai['api_base'] . '/chat/completions');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $ai['timeout'],
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $apiKey,
            ],
        ]);
        $raw = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($raw === false || $status >= 400) {
            throw new RuntimeException('API hatası (' . $status . '): ' . $error);
        }
        $json = json_decode((string) $raw, true);
        $content = $json['choices'][0]['message']['content'] ?? null;
        return is_string($content) && trim($content) !== '' ? trim($content) : null;
    }
}
