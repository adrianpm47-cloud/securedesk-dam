<?php
require_once __DIR__ . '/../app/db.php';

$pdo = db();

// Filtros GET
$user_id = $_GET['user_id'] ?? '';
$action  = $_GET['action'] ?? '';

// Normalizar filtros
$user_id_int = null;
if ($user_id !== '' && ctype_digit($user_id)) {
    $user_id_int = (int)$user_id;
}

// Lista de usuarios para filtro
$users = $pdo->query("SELECT id, username, role FROM users ORDER BY username")->fetchAll();

// Lista de acciones (mínimo). Puedes ampliarla cuando quieras.
$actions = [
    '' => 'Todas',
    'login'  => 'login',
    'logout' => 'logout',
    'create' => 'create',
    'update' => 'update',
];

// Query logs con filtros
$sql = "
SELECT
    a.id,
    a.created_at,
    a.action,
    a.entity,
    a.entity_id,
    a.details,
    u.username AS username
FROM audit_logs a
LEFT JOIN users u ON u.id = a.user_id
";

$where = [];
$params = [];

if ($user_id_int !== null) {
    $where[] = "a.user_id = :user_id";
    $params[':user_id'] = $user_id_int;
}

if ($action !== '' ) {
    $where[] = "a.action = :action";
    $params[':action'] = $action;
}

if (!empty($where)) {
    $sql .= " WHERE " . implode(" AND ", $where);
}

$sql .= " ORDER BY a.created_at DESC, a.id DESC LIMIT 200";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$logs = $stmt->fetchAll();
?>

<h1>Auditoría</h1>

<p><em>Mostrando los últimos 200 registros (ordenados por fecha descendente).</em></p>

<form method="GET" action="index.php" style="margin: 12px 0;">
    <input type="hidden" name="page" value="audit">

    <label><strong>Usuario:</strong></label>
    <select name="user_id">
        <option value="">Todos</option>
        <?php foreach ($users as $u): ?>
            <option value="<?= (int)$u['id'] ?>" <?= ($user_id !== '' && (int)$u['id'] === (int)$user_id) ? 'selected' : '' ?>>
                <?= htmlspecialchars($u['username']) ?> (<?= htmlspecialchars($u['role']) ?>)
            </option>
        <?php endforeach; ?>
    </select>

    <label style="margin-left: 10px;"><strong>Acción:</strong></label>
    <select name="action">
        <?php foreach ($actions as $key => $label): ?>
            <option value="<?= htmlspecialchars($key) ?>" <?= ($action === $key) ? 'selected' : '' ?>>
                <?= htmlspecialchars($label) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <button type="submit" style="margin-left: 10px;">Filtrar</button>
    <a href="index.php?page=audit" style="margin-left: 10px;">Quitar filtros</a>
</form>

<?php if (empty($logs)): ?>
    <p>No hay registros para los filtros seleccionados.</p>
<?php else: ?>
    <table border="1" cellpadding="8" cellspacing="0" style="width:100%; border-collapse:collapse;">
        <thead>
            <tr>
                <th>Fecha</th>
                <th>Usuario</th>
                <th>Acción</th>
                <th>Entidad</th>
                <th>Detalle</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($logs as $l): ?>
                <tr>
                    <td><?= htmlspecialchars($l['created_at']) ?></td>
                    <td><?= htmlspecialchars($l['username'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($l['action']) ?></td>
                    <td>
                        <?= htmlspecialchars($l['entity']) ?>
                        <?php if ($l['entity_id'] !== null && $l['entity_id'] !== ''): ?>
                            #<?= htmlspecialchars((string)$l['entity_id']) ?>
                        <?php endif; ?>
                    </td>
                    <td style="white-space: pre-wrap;"><?= htmlspecialchars($l['details'] ?? '') ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>