<?php
require_once __DIR__ . '/../app/db.php';

try {
    $pdo = db();
    $pdo->exec("PRAGMA foreign_keys = ON;");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS login_attempts (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            key_type TEXT NOT NULL,         -- 'username' o 'ip'
            key_value TEXT NOT NULL,        -- valor del usuario o la IP
            failed_count INTEGER NOT NULL DEFAULT 0,
            first_failed_at TEXT,
            last_failed_at TEXT,
            locked_until TEXT,
            UNIQUE(key_type, key_value)
        )
    ");

    echo "<h1>Tabla login_attempts creada correctamente ✅</h1>";

} catch (Throwable $e) {
    http_response_code(500);
    echo "<h1>Error ❌</h1>";
    echo "<pre>" . htmlspecialchars($e->getMessage()) . "</pre>";
}