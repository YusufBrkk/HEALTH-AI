<?php
declare(strict_types=1);

/**
 * CSRF koruması (Hosting-Satis-Yonetim projesindeki App\Core\Csrf yaklaşımından uyarlandı).
 * Tüm POST isteklerinde oturuma bağlı token doğrulanır.
 */
final class Csrf
{
    public const SESSION_KEY = '_csrf_token';

    public static function token(): string
    {
        if (empty($_SESSION[self::SESSION_KEY])) {
            $_SESSION[self::SESSION_KEY] = bin2hex(random_bytes(32));
        }
        return (string) $_SESSION[self::SESSION_KEY];
    }

    public static function field(): string
    {
        return '<input type="hidden" name="_token" value="' . htmlspecialchars(self::token(), ENT_QUOTES, 'UTF-8') . '">';
    }

    public static function check(?string $token): bool
    {
        $token = trim((string) $token);
        if ($token === '' || empty($_SESSION[self::SESSION_KEY])) {
            return false;
        }
        return hash_equals((string) $_SESSION[self::SESSION_KEY], $token);
    }

    public static function verifyRequest(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            return;
        }

        $token = $_SERVER['HTTP_X_CSRF_TOKEN']
            ?? $_POST['_token']
            ?? ($_SERVER['HTTP_X_XSRF_TOKEN'] ?? null);

        if (!is_string($token) || !self::check($token)) {
            http_response_code(419);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'error' => 'Oturum doğrulaması başarısız. Sayfayı yenileyip tekrar deneyin.',
                'code' => 'csrf_invalid',
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }
}
