<?php
require_once __DIR__ . '/../app/db.php';

try {
    $pdo = db();




    $tables = $pdo->query("
    SELECT name FROM sqlite_master
    WHERE type='table'
")->fetchAll();

echo '<h3>Tablas en la base de datos:</h3>';
foreach ($tables as $t) {
    echo $t['name'] . '<br>';
}


    // Consulta simple: versión de SQLite
    $version = $pdo->query("SELECT sqlite_version() AS v")->fetch();
    echo "<h1>Conexión OK ✅</h1>";
    echo "<p>SQLite version: " . htmlspecialchars($version['v']) . "</p>";

    // (Opcional pero útil) Crear tabla mínima y hacer un SELECT
    $pdo->exec("CREATE TABLE IF NOT EXISTS healthcheck (id INTEGER PRIMARY KEY, created_at TEXT)");
    $pdo->exec("INSERT INTO healthcheck (created_at) VALUES (datetime('now'))");

    $count = $pdo->query("SELECT COUNT(*) AS c FROM healthcheck")->fetch();
    echo "<p>Registros en healthcheck: " . htmlspecialchars($count['c']) . "</p>";

    echo "<p>Ruta BD: " . htmlspecialchars(DB_PATH) . "</p>";
} catch (Throwable $e) {
    http_response_code(500);
    echo "<h1>Conexión FALLÓ ❌</h1>";
    echo "<pre>" . htmlspecialchars($e->getMessage()) . "</pre>";
}
