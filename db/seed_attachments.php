<?php
require_once __DIR__ . '/../app/db.php';

try {
    $pdo = db();

    // Buscar un ticket existente
    $ticket = $pdo->query("SELECT id FROM tickets ORDER BY id LIMIT 1")->fetch();
    if (!$ticket) {
        throw new Exception("No hay tickets. Crea/seed tickets antes.");
    }
    $ticket_id = (int)$ticket['id'];

    // Buscar un usuario (admin) para uploaded_by
    $user = $pdo->query("SELECT id FROM users WHERE username='admin' LIMIT 1")->fetch();
    $uploaded_by = $user ? (int)$user['id'] : 1;

    // Crear archivo físico de ejemplo
    $dir = __DIR__ . '/../storage/attachments';
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }

    $stored = bin2hex(random_bytes(16)) . ".txt";
    $path = $dir . "/" . $stored;

    $content = "Adjunto de ejemplo para SecureDesk - " . date('Y-m-d H:i:s');
    file_put_contents($path, $content);

    $original = "ejemplo.txt";
    $size = filesize($path);

    // Insertar en BD
    $stmt = $pdo->prepare("
        INSERT INTO ticket_attachments (ticket_id, original_name, stored_name, size_bytes, uploaded_by, created_at)
        VALUES (:ticket_id, :original_name, :stored_name, :size_bytes, :uploaded_by, :created_at)
    ");
    $stmt->execute([
        ':ticket_id' => $ticket_id,
        ':original_name' => $original,
        ':stored_name' => $stored,
        ':size_bytes' => $size,
        ':uploaded_by' => $uploaded_by,
        ':created_at' => date('Y-m-d H:i:s'),
    ]);

    echo "<h1>Adjunto de ejemplo creado ✅</h1>";
    echo "<p>Ticket ID: {$ticket_id}</p>";

} catch (Throwable $e) {
    http_response_code(500);
    echo "<h1>Error ❌</h1>";
    echo "<pre>" . htmlspecialchars($e->getMessage()) . "</pre>";
}