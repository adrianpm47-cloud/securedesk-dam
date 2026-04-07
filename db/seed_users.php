<?php
require_once __DIR__ . '/../app/db.php';

try {
    $pdo = db();

    // Roles válidos
    $valid_roles = ['admin', 'tecnico', 'lector'];

    // Usuarios iniciales (puedes cambiar las contraseñas si tu profe te dio otras)
    $users = [
        ['username' => 'admin',   'password' => 'admin123',   'role' => 'admin'],
        ['username' => 'tecnico', 'password' => 'tecnico123', 'role' => 'tecnico'],
        ['username' => 'lector',  'password' => 'lector123',  'role' => 'lector'],
    ];

    $stmt = $pdo->prepare("
        INSERT OR IGNORE INTO users (username, password_hash, role, created_at)
        VALUES (:username, :password_hash, :role, :created_at)
    ");

    $created = 0;

    foreach ($users as $u) {
        if (!in_array($u['role'], $valid_roles, true)) {
            throw new Exception("Rol inválido: " . $u['role']);
        }

        $stmt->execute([
            ':username'      => $u['username'],
            ':password_hash' => password_hash($u['password'], PASSWORD_DEFAULT),
            ':role'          => $u['role'],
            ':created_at'    => date('Y-m-d H:i:s'),
        ]);

        // rowCount() será 1 si insertó, 0 si ya existía (por OR IGNORE)
        $created += (int)$stmt->rowCount();
    }

    echo "<h1>Seed usuarios OK ✅</h1>";
    echo "<p>Usuarios insertados ahora: {$created}</p>";

    $rows = $pdo->query("SELECT id, username, role, created_at FROM users ORDER BY id")->fetchAll();
    echo "<h3>Usuarios en BD:</h3><pre>" . htmlspecialchars(print_r($rows, true)) . "</pre>";

} catch (Throwable $e) {
    http_response_code(500);
    echo "<h1>Error ❌</h1>";
    echo "<pre>" . htmlspecialchars($e->getMessage()) . "</pre>";
}

