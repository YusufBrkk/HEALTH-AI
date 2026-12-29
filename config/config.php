<?php
declare(strict_types=1);

/**
 * HealthAI prototip yapılandırması.
 * Ortam değişkenleri ile MySQL ve yapay zekâ API'si etkinleştirilebilir.
 * Hiçbir ayar yapılmazsa uygulama yerel SQLite + Türkçe bilgi tabanı ile çalışır.
 */

return [
    'app_name' => 'HealthAI',
    'app_subtitle' => 'Yapay Zekâ Destekli Sağlık Asistanı',

    // Veritabanı: 'mysql' veya 'sqlite'. MYSQL_HOST tanımlıysa MySQL kullanılır.
    'db_driver' => getenv('MYSQL_HOST') ? 'mysql' : 'sqlite',
    'mysql' => [
        'host' => getenv('MYSQL_HOST') ?: '127.0.0.1',
        'port' => (int) (getenv('MYSQL_PORT') ?: 3306),
        'name' => getenv('MYSQL_DATABASE') ?: 'healthai',
        'user' => getenv('MYSQL_USER') ?: 'root',
        'pass' => getenv('MYSQL_PASSWORD') ?: '',
        'charset' => 'utf8mb4',
    ],
    'sqlite_path' => __DIR__ . '/../data/healthai.sqlite',

    // OpenAI uyumlu API (opsiyonel). Örn: OPENAI_API_KEY=sk-... php -S ...
    'ai' => [
        'api_key' => getenv('AI_API_KEY') ?: (getenv('OPENAI_API_KEY') ?: ''),
        'api_base' => rtrim(getenv('AI_API_BASE') ?: 'https://api.openai.com/v1', '/'),
        'model' => getenv('AI_MODEL') ?: 'gpt-4o-mini',
        'timeout' => 25,
    ],

    'max_question_length' => 500,
    'rate_limit_per_minute' => 20,
    'history_limit' => 50,

    'disclaimer' => 'Bu bilgiler genel bilgilendirme amaçlıdır. Tanı ve tedavi için sağlık uzmanına başvurulmalıdır.',
    'emergency_notice' => 'ACİL DURUM: Bu asistan acil müdahale sağlamaz. Hayati belirti varsa hemen 112’yi arayın veya en yakın acil servise başvurun.',

    'knowledge_base_path' => __DIR__ . '/../data/knowledge_base.json',
];
