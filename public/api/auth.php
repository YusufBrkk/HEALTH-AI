<?php
declare(strict_types=1);

require_once __DIR__ . '/../../src/bootstrap.php';
[$config, $pdo] = healthai_bootstrap();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    healthai_json(['error' => 'Yalnızca POST isteği kabul edilir.'], 405);
}
Csrf::verifyRequest();

$body = json_decode((string) file_get_contents('php://input'), true);
$action = is_array($body) ? (string) ($body['action'] ?? '') : '';
$email = mb_strtolower(trim((string) ($body['email'] ?? '')));
$password = (string) ($body['password'] ?? '');
$name = trim((string) ($body['name'] ?? ''));

if ($action === 'logout') {
    session_regenerate_id(true);
    unset($_SESSION['user_id'], $_SESSION['user_name']);
    healthai_json(['ok' => true, 'user' => null]);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
    healthai_json(['error' => 'Geçerli bir e-posta ve en az 6 karakterli şifre girin.'], 422);
}

if ($action === 'register') {
    if ($name === '' || mb_strlen($name, 'UTF-8') > 100) {
        healthai_json(['error' => 'Ad alanı zorunludur (en fazla 100 karakter).'], 422);
    }
    $check = $pdo->prepare('SELECT id FROM users WHERE email = ?');
    $check->execute([$email]);
    if ($check->fetchColumn() !== false) {
        healthai_json(['error' => 'Bu e-posta ile kayıtlı bir hesap var.'], 409);
    }
    $stmt = $pdo->prepare('INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)');
    $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
    $userId = (int) $pdo->lastInsertId();
} elseif ($action === 'login') {
    $stmt = $pdo->prepare('SELECT id, name, password_hash FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    if ($user === false || !password_verify($password, (string) $user['password_hash'])) {
        healthai_json(['error' => 'E-posta veya şifre hatalı.'], 401);
    }
    $userId = (int) $user['id'];
    $name = (string) $user['name'];
} else {
    healthai_json(['error' => 'Geçersiz işlem.'], 422);
}

session_regenerate_id(true);
$_SESSION['user_id'] = $userId;
$_SESSION['user_name'] = $name;

healthai_json(['ok' => true, 'user' => ['id' => $userId, 'name' => $name, 'email' => $email]]);
