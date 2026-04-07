<?php

require_once __DIR__ . '/../app/db.php';

try {

    $pdo = db();

    // Activar claves foráneas (SQLite)
    $pdo->exec("PRAGMA foreign_keys = ON;");

    /**
     * TABLA USERS (se mantiene)
     */
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT NOT NULL UNIQUE,
            password_hash TEXT NOT NULL,
            role TEXT NOT NULL,
            created_at TEXT NOT NULL
        )
    ");

    /**
     * TABLA TICKETS (modelo definitivo)
     * - Para entorno local: se elimina y se crea de nuevo para asegurar estructura final
     */
    $pdo->exec("DROP TABLE IF EXISTS tickets");

    $pdo->exec("
        CREATE TABLE tickets (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title TEXT NOT NULL,
            description TEXT,
            category TEXT NOT NULL,
            status TEXT NOT NULL CHECK (status IN ('nuevo','en_proceso','resuelto')),
            priority TEXT NOT NULL CHECK (priority IN ('baja','media','alta','critica')),
            created_by INTEGER NOT NULL,
            assigned_to INTEGER,
            created_at TEXT NOT NULL,
            updated_at TEXT,
            FOREIGN KEY (created_by) REFERENCES users(id),
            FOREIGN KEY (assigned_to) REFERENCES users(id)
        )
    ");

    echo "<h1>Tablas creadas correctamente ✅</h1>";
    echo "<p>Users: OK</p>";
    echo "<p>Tickets (modelo definitivo): OK</p>";

} catch (Throwable $e) {

    http_response_code(500);
    echo "<h1>Error al crear las tablas ❌</h1>";
    echo "<pre>" . htmlspecialchars($e->getMessage()) . "</pre>";
}