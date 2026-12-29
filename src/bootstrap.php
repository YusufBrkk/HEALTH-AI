<?php
declare(strict_types=1);

/** Ortak başlatma: güvenlik başlıkları, oturum, CSRF, yapılandırma ve veritabanı. */
function healthai_bootstrap(): array
{
    // Kaynak projedeki güvenlik başlıkları yaklaşımı
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');

    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_set_cookie_params([
            'httponly' => true,
            'samesite' => 'Lax',
            'secure' => !empty($_SERVER['HTTPS']),
        ]);
        session_start();
    }

    require_once __DIR__ . '/Db.php';
    require_once __DIR__ . '/KnowledgeBase.php';
    require_once __DIR__ . '/AiProvider.php';
    require_once __DIR__ . '/Csrf.php';

    $config = require __DIR__ . '/../config/config.php';
    $pdo = Db::connect($config);

    return [$config, $pdo];
}

function healthai_user_id(PDO $pdo): int
{
    return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : Db::demoUserId($pdo);
}

function healthai_json(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** XSS güvenli çıkış (kaynak projenin e() yardımcısı) */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_meta(): string
{
    return '<meta name="csrf-token" content="' . e(Csrf::token()) . '">';
}

/** Flash mesajı (kaynak projenin Session::flash yaklaşımı) */
function flash(string $type, ?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['_flash'][$type] = $message;
        return null;
    }
    $value = $_SESSION['_flash'][$type] ?? null;
    unset($_SESSION['_flash'][$type]);
    return is_string($value) ? $value : null;
}
