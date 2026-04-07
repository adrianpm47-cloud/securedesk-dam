<?php
// app/auth.php
require_once __DIR__ . '/db.php';

function login_attempt(string $username, string $password): array {
    $pdo = db();

    $stmt = $pdo->prepare("SELECT id, username, password_hash, role, created_at FROM users WHERE username = :u LIMIT 1");
    $stmt->execute([':u' => $username]);
    $user = $stmt->fetch();

    if (!$user) {
        return [false, null];
    }

    if (!password_verify($password, $user['password_hash'])) {
        return [false, null];
    }

    // No guardamos el hash en sesión
    unset($user['password_hash']);
    return [true, $user];
}

function current_user(): ?array {
    return $_SESSION['user'] ?? null;
}

function logout(): void {
    unset($_SESSION['user']);
}
