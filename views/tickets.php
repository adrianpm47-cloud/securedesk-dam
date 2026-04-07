<?php
require_once __DIR__ . '/../app/db.php';

$pdo = db();

// Valores válidos
$valid_status = ['nuevo', 'en_proceso', 'resuelto'];
$valid_priority = ['baja', 'media', 'alta', 'critica'];
$valid_assigned = ['unassigned'];

// Filtros
$status = $_GET['status'] ?? '';
$priority = $_GET['priority'] ?? '';
$assigned = $_GET['assigned'] ?? '';
$q = trim((string)($_GET['q'] ?? ''));

// Validar filtros
if ($status !== '' && !in_array($status, $valid_status, true)) {
    $status = '';
}

if ($priority !== '' && !in_array($priority, $valid_priority, true)) {
    $priority = '';
}

if ($assigned !== '' && !in_array($assigned, $valid_assigned, true)) {
    $assigned = '';
}

/*
|--------------------------------------------------------------------------
| AUDITORÍA LIGERA: BÚSQUEDA
|--------------------------------------------------------------------------
*/
if ($q !== '' && !empty($_SESSION['user'])) {
    $stmtLog = $pdo->prepare("
        INSERT INTO audit_logs (user_id, action, entity, entity_id, details, created_at)
        VALUES (:user_id, :action, :entity, :entity_id, :details, :created_at)
    ");

    $stmtLog->execute([
        ':user_id' => (int)$_SESSION['user']['id'],
        ':action' => 'search',
        ':entity' => 'tickets',
        ':entity_id' => null,
        ':details' => 'Búsqueda: ' . $q,
        ':created_at' => date('Y-m-d H:i:s')
    ]);
}

// Título dinámico
$pageTitle = 'Listado de tickets';

if ($priority === 'critica') {
    $pageTitle = 'Tickets con prioridad crítica';
}

if ($assigned === 'unassigned') {
    $pageTitle = 'Tickets sin asignar';
}

if ($q !== '') {
    $pageTitle = 'Búsqueda de tickets';
}

// Construcción SQL
$sql = "
SELECT
    t.id,
    t.title,
    t.description,
    t.status,
    t.priority,
    t.created_at,
    u_assign.username AS assigned_username
FROM tickets t
LEFT JOIN users u_assign ON u_assign.id = t.assigned_to
";

$where = [];
$params = [];

if ($status !== '') {
    $where[] = "t.status = :status";
    $params[':status'] = $status;
}

if ($priority !== '') {
    $where[] = "t.priority = :priority";
    $params[':priority'] = $priority;
}

if ($assigned === 'unassigned') {
    $where[] = "t.assigned_to IS NULL";
}

if ($q !== '') {
    $where[] = "(t.title LIKE :q OR t.description LIKE :q)";
    $params[':q'] = '%' . $q . '%';
}

if (!empty($where)) {
    $sql .= " WHERE " . implode(" AND ", $where);
}

$sql .= " ORDER BY t.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$tickets = $stmt->fetchAll();

$role = $_SESSION['user']['role'] ?? '';
$can_manage = in_array($role, ['admin', 'tecnico'], true);
?>

<h1><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></h1>

<?php if (!empty($_SESSION['flash'])): ?>
    <p style="color:green;">
        <strong><?= htmlspecialchars($_SESSION['flash'], ENT_QUOTES, 'UTF-8') ?></strong>
    </p>
    <?php unset($_SESSION['flash']); ?>
<?php endif; ?>

<p>
    <?php if ($can_manage): ?>
        <a href="index.php?page=ticket_new">Nuevo ticket</a>
        |
    <?php endif; ?>
    <a href="index.php?page=export_csv">Export CSV</a>
</p>

<form method="GET" action="index.php" style="margin-bottom: 15px;">
    <input type="hidden" name="page" value="tickets">

    <label><strong>Búsqueda:</strong></label>
    <input
        type="text"
        name="q"
        value="<?= htmlspecialchars($q, ENT_QUOTES, 'UTF-8') ?>"
        placeholder="Buscar por título o descripción"
        style="min-width:260px;"
    >

    <label style="margin-left: 10px;"><strong>Estado:</strong></label>
    <select name="status">
        <option value="">Todos</option>
        <?php foreach ($valid_status as $s): ?>
            <option value="<?= htmlspecialchars($s, ENT_QUOTES, 'UTF-8') ?>" <?= $status === $s ? 'selected' : '' ?>>
                <?= htmlspecialchars($s, ENT_QUOTES, 'UTF-8') ?>
            </option>
        <?php endforeach; ?>
    </select>

    <label style="margin-left: 10px;"><strong>Prioridad:</strong></label>
    <select name="priority">
        <option value="">Todas</option>
        <?php foreach ($valid_priority as $p): ?>
            <option value="<?= htmlspecialchars($p, ENT_QUOTES, 'UTF-8') ?>" <?= $priority === $p ? 'selected' : '' ?>>
                <?= htmlspecialchars($p, ENT_QUOTES, 'UTF-8') ?>
            </option>
        <?php endforeach; ?>
    </select>

    <label style="margin-left: 10px;"><strong>Asignación:</strong></label>
    <select name="assigned">
        <option value="">Todas</option>
        <option value="unassigned" <?= $assigned === 'unassigned' ? 'selected' : '' ?>>Sin asignar</option>
    </select>

    <button type="submit" style="margin-left: 10px;">Buscar / Filtrar</button>
    <a href="index.php?page=tickets" style="margin-left: 10px;">Quitar filtros</a>
</form>

<?php if ($q !== ''): ?>
    <p>
        <strong>Texto buscado:</strong>
        <?= htmlspecialchars($q, ENT_QUOTES, 'UTF-8') ?>
    </p>
<?php endif; ?>

<?php if (empty($tickets)): ?>
    <p>No hay tickets para los filtros o búsqueda seleccionados.</p>
<?php else: ?>
    <table border="1" cellpadding="8" cellspacing="0" style="width:100%; border-collapse:collapse;">
        <thead>
            <tr>
                <th>ID</th>
                <th>Título</th>
                <th>Estado</th>
                <th>Prioridad</th>
                <th>Asignado</th>
                <th>Fecha</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($tickets as $t): ?>
                <tr>
                    <td><?= (int)$t['id'] ?></td>
                    <td>
                        <a href="index.php?page=ticket&id=<?= (int)$t['id'] ?>">
                            <?= htmlspecialchars($t['title'], ENT_QUOTES, 'UTF-8') ?>
                        </a>
                    </td>
                    <td><?= htmlspecialchars($t['status'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($t['priority'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($t['assigned_username'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($t['created_at'], ENT_QUOTES, 'UTF-8') ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>