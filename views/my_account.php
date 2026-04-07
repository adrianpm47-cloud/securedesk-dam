<h1>Mi cuenta</h1>

<?php
$user = $_SESSION['user'] ?? null;
?>

<?php if (!$user): ?>
    <p>No hay sesión activa.</p>
<?php else: ?>
    <p><strong>Usuario:</strong> <?= htmlspecialchars($user['username']) ?></p>
    <p><strong>Rol:</strong> <?= htmlspecialchars($user['role']) ?></p>
<?php endif; ?>
