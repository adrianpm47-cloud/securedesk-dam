<?php
require_once __DIR__ . '/../app/db.php';

try {

    $pdo = db();

    // Obtener usuarios existentes
    $users = $pdo->query("SELECT id, username FROM users")->fetchAll();

    $map = [];
    foreach ($users as $u) {
        $map[$u['username']] = (int)$u['id'];
    }

    $created_by  = $map['admin']   ?? 1;
    $assigned_to = $map['tecnico'] ?? null;

    $stmt = $pdo->prepare("
        INSERT INTO tickets
            (title, description, category, status, priority, created_by, assigned_to, created_at, updated_at)
        VALUES
            (:title, :description, :category, :status, :priority, :created_by, :assigned_to, :created_at, NULL)
    ");

    $now = date('Y-m-d H:i:s');

    $tickets = [
        ['Impresora no imprime', 'No imprime en oficina 2', 'hardware', 'nuevo', 'media'],
        ['Error en login', 'Usuario no puede iniciar sesión', 'software', 'en_proceso', 'alta'],
        ['Acceso a carpeta compartida', 'No puede acceder a \\servidor\\docs', 'permisos', 'resuelto', 'baja'],
    ];

    foreach ($tickets as $t) {
        $stmt->execute([
            ':title' => $t[0],
            ':description' => $t[1],
            ':category' => $t[2],
            ':status' => $t[3],
            ':priority' => $t[4],
            ':created_by' => $created_by,
            ':assigned_to' => $assigned_to,
            ':created_at' => $now,
        ]);
    }

    echo "<h1>Tickets de prueba creados ✅</h1>";

} catch (Throwable $e) {
    echo "<h1>Error ❌</h1>";
    echo "<pre>" . htmlspecialchars($e->getMessage()) . "</pre>";
}