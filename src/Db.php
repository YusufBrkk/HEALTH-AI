<?php
declare(strict_types=1);

final class Db
{
    public static function connect(array $config): PDO
    {
        if ($config['db_driver'] === 'mysql') {
            $m = $config['mysql'];
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                $m['host'], $m['port'], $m['name'], $m['charset']
            );
            $pdo = new PDO($dsn, $m['user'], $m['pass'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } else {
            $path = $config['sqlite_path'];
            $dir = dirname($path);
            if (!is_dir($dir)) {
                mkdir($dir, 0775, true);
            }
            $pdo = new PDO('sqlite:' . $path, null, null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        }

        self::init($pdo, $config['db_driver']);
        return $pdo;
    }

    private static function init(PDO $pdo, string $driver): void
    {
        $autoInc = $driver === 'mysql' ? 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
        $bigAutoInc = $driver === 'mysql' ? 'BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
        $timestamp = $driver === 'mysql' ? 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP' : 'TEXT NOT NULL DEFAULT (datetime(\'now\'))';

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS users (
                id {$autoInc},
                name VARCHAR(100) NOT NULL,
                email VARCHAR(190) NOT NULL UNIQUE,
                password_hash VARCHAR(255) NOT NULL,
                created_at {$timestamp}
            )
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS conversations (
                id {$bigAutoInc},
                user_id INT NOT NULL,
                question TEXT NOT NULL,
                answer TEXT NOT NULL,
                sources TEXT NULL,
                mode VARCHAR(20) NOT NULL DEFAULT 'local',
                response_time_ms INT NOT NULL DEFAULT 0,
                created_at {$timestamp}
            )
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS evaluations (
                id {$bigAutoInc},
                user_id INT NOT NULL,
                category VARCHAR(60) NOT NULL DEFAULT 'Genel',
                question TEXT NOT NULL,
                answer TEXT NOT NULL,
                accuracy TINYINT NOT NULL DEFAULT 0,
                relevance TINYINT NOT NULL DEFAULT 0,
                clarity TINYINT NOT NULL DEFAULT 0,
                source_score TINYINT NOT NULL DEFAULT 0,
                response_time_ms INT NOT NULL DEFAULT 0,
                comment TEXT NULL,
                created_at {$timestamp}
            )
        ");

        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_conversations_user_created ON conversations(user_id, created_at)');
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_evaluations_user_created ON evaluations(user_id, created_at)');
    }

    /** Giriş yapılmamışken kullanılan demo kullanıcısını döndürür. */
    public static function demoUserId(PDO $pdo): int
    {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute(['demo@healthai.local']);
        $id = $stmt->fetchColumn();
        if ($id !== false) {
            return (int) $id;
        }

        $stmt = $pdo->prepare('INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)');
        $stmt->execute(['Demo Kullanıcı', 'demo@healthai.local', password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT)]);
        return (int) $pdo->lastInsertId();
    }
}
