<?php
require_once __DIR__ . '/../app/db.php';

try {
    $pdo = db();
    $pdo->exec("PRAGMA foreign_keys = ON;");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS audit_logs (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER,
            action TEXT NOT NULL,
            entity TEXT NOT NULL,
            entity_id INTEGER,
            details TEXT,
            ip TEXT,
            created_at TEXT NOT NULL,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
        )
    ");

    echo "<h1>Tabla audit_logs creada correctamente ✅</h1>";
    echo "<p>Incluye campo opcional ip (origen).</p>";

} catch (Throwable $e) {
    http_response_code(500);
    echo "<h1>Error ❌</h1>";
    echo "<pre>" . htmlspecialchars($e->getMessage()) . "</pre>";
}