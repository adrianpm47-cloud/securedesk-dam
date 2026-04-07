<?php
require_once __DIR__ . '/../app/db.php';

$pdo = db();

$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("SELECT * FROM tickets WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $id]);
$ticket = $stmt->fetch();

if (!$ticket) {
    echo "<h1>Ticket no encontrado</h1>";
    echo "<p><a href='index.php?page=tickets'>← Volver</a></p>";
    return;
}

$valid_status = ['nuevo', 'en_proceso', 'resuelto'];
$valid_priority = ['baja', 'media', 'alta', 'critica'];

$techs = $pdo->query("SELECT id, username FROM users WHERE role = 'tecnico' ORDER BY username")->fetchAll();
?>

<h1>Editar ticket #<?= (int)$ticket['id'] ?></h1>

<?php if (!empty($error)): ?>
    <p style="color:red;"><strong><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></strong></p>
<?php endif; ?>

<form method="POST" action="index.php?page=ticket_edit">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int)$ticket['id'] ?>">

    <p><strong>Título:</strong> <?= htmlspecialchars($ticket['title'], ENT_QUOTES, 'UTF-8') ?></p>
    <p><strong>Categoría:</strong> <?= htmlspecialchars($ticket['category'], ENT_QUOTES, 'UTF-8') ?></p>

    <div>
        <label><strong>Estado *</strong></label><br>
        <select name="status" required>
            <?php foreach ($valid_status as $s): ?>
                <option value="<?= htmlspecialchars($s, ENT_QUOTES, 'UTF-8') ?>" <?= $ticket['status'] === $s ? 'selected' : '' ?>>
                    <?= htmlspecialchars($s, ENT_QUOTES, 'UTF-8') ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <br>

    <div>
        <label><strong>Prioridad *</strong></label><br>
        <select name="priority" required>
            <?php foreach ($valid_priority as $p): ?>
                <option value="<?= htmlspecialchars($p, ENT_QUOTES, 'UTF-8') ?>" <?= $ticket['priority'] === $p ? 'selected' : '' ?>>
                    <?= htmlspecialchars($p, ENT_QUOTES, 'UTF-8') ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <br>

    <div>
        <label><strong>Asignado a (Técnico)</strong></label><br>
        <select name="assigned_to">
            <option value="">(Sin asignar)</option>
            <?php foreach ($techs as $t): ?>
                <option value="<?= (int)$t['id'] ?>" <?= (int)$ticket['assigned_to'] === (int)$t['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($t['username'], ENT_QUOTES, 'UTF-8') ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <br>

    <div>
        <label><strong>Descripción</strong></label><br>
        <textarea name="description" rows="6" style="width:100%;"><?= htmlspecialchars($ticket['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
    </div>

    <br>

    <button type="submit">Guardar cambios</button>
    <a href="index.php?page=ticket&id=<?= (int)$ticket['id'] ?>" style="margin-left:10px;">Cancelar</a>
</form>