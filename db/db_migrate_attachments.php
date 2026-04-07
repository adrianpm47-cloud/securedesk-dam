<?php
require_once __DIR__ . '/../app/db.php';

try {
    $pdo = db();
    $pdo->exec("PRAGMA foreign_keys = ON;");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS ticket_attachments (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            ticket_id INTEGER NOT NULL,
            original_name TEXT NOT NULL,
            stored_name TEXT NOT NULL UNIQUE,
            size_bytes INTEGER NOT NULL,
            uploaded_by INTEGER NOT NULL,
            created_at TEXT NOT NULL,
            FOREIGN KEY (ticket_id) REFERENCES tickets(id),
            FOREIGN KEY (uploaded_by) REFERENCES users(id)
        )
    ");

    echo "<h1>Migración adjuntos OK ✅</h1>";
    echo "<p>Tabla ticket_attachments creada (si no existía).</p>";

} catch (Throwable $e) {
    http_response_code(500);
    echo "<h1>Error ❌</h1>";
    echo "<pre>" . htmlspecialchars($e->getMessage()) . "</pre>";
}