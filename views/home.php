<?php
require_once __DIR__ . '/../app/db.php';

$pdo = db();

/*
|--------------------------------------------------------------------------
| AUDITORÍA LIGERA: ACCESO AL DASHBOARD
|--------------------------------------------------------------------------
*/
if (!empty($_SESSION['user'])) {
    $stmtAudit = $pdo->prepare("
        INSERT INTO audit_logs (user_id, action, entity, entity_id, details, created_at)
        VALUES (:user_id, :action, :entity, :entity_id, :details, :created_at)
    ");

    $stmtAudit->execute([
        ':user_id' => (int)$_SESSION['user']['id'],
        ':action' => 'view_dashboard',
        ':entity' => 'dashboard',
        ':entity_id' => null,
        ':details' => 'Acceso al dashboard',
        ':created_at' => date('Y-m-d H:i:s')
    ]);
}

/*
|--------------------------------------------------------------------------
| KPIs POR ESTADO
|--------------------------------------------------------------------------
*/
$stmtStatus = $pdo->query("
    SELECT status, COUNT(*) AS total
    FROM tickets
    GROUP BY status
");

$statusCounts = [
    'total' => 0,
    'nuevo' => 0,
    'en_proceso' => 0,
    'resuelto' => 0,
];

while ($row = $stmtStatus->fetch()) {
    $status = $row['status'];
    $count = (int)$row['total'];

    if (isset($statusCounts[$status])) {
        $statusCounts[$status] = $count;
    }

    $statusCounts['total'] += $count;
}

/*
|--------------------------------------------------------------------------
| KPIs POR PRIORIDAD
|--------------------------------------------------------------------------
*/
$stmtPriority = $pdo->query("
    SELECT priority, COUNT(*) AS total
    FROM tickets
    GROUP BY priority
");

$priorityCounts = [
    'baja' => 0,
    'media' => 0,
    'alta' => 0,
    'critica' => 0,
];

while ($row = $stmtPriority->fetch()) {
    $priority = $row['priority'];
    $count = (int)$row['total'];

    if (isset($priorityCounts[$priority])) {
        $priorityCounts[$priority] = $count;
    }
}

/*
|--------------------------------------------------------------------------
| DISTRIBUCIÓN POR CATEGORÍA
|--------------------------------------------------------------------------
*/
$stmtCategory = $pdo->query("
    SELECT category, COUNT(*) AS total
    FROM tickets
    GROUP BY category
");

$categoryCounts = [
    'phishing' => 0,
    'malware' => 0,
    'permisos' => 0,
    'otros' => 0,
];

while ($row = $stmtCategory->fetch()) {
    $category = strtolower(trim((string)$row['category']));
    $count = (int)$row['total'];

    if (isset($categoryCounts[$category])) {
        $categoryCounts[$category] = $count;
    } else {
        $categoryCounts['otros'] += $count;
    }
}

/*
|--------------------------------------------------------------------------
| DISTRIBUCIÓN POR ESTADO
|--------------------------------------------------------------------------
*/
$distributionStatus = [
    'nuevo' => $statusCounts['nuevo'],
    'en_proceso' => $statusCounts['en_proceso'],
    'resuelto' => $statusCounts['resuelto'],
];

/*
|--------------------------------------------------------------------------
| VISTAS RÁPIDAS
|--------------------------------------------------------------------------
*/
$stmtCritical = $pdo->query("
    SELECT COUNT(*) AS total
    FROM tickets
    WHERE priority = 'critica'
");
$criticalCount = (int)($stmtCritical->fetch()['total'] ?? 0);

$stmtUnassigned = $pdo->query("
    SELECT COUNT(*) AS total
    FROM tickets
    WHERE assigned_to IS NULL
");
$unassignedCount = (int)($stmtUnassigned->fetch()['total'] ?? 0);

$updatedAt = date('Y-m-d H:i:s');
?>

<h1>Dashboard SecureDesk DAM</h1>

<p>
    <strong>Última actualización:</strong>
    <?= htmlspecialchars($updatedAt, ENT_QUOTES, 'UTF-8') ?>
</p>

<hr>

<h2>KPIs por estado</h2>

<div style="display:flex; gap:15px; flex-wrap:wrap;">
    <div style="padding:15px; border:1px solid #ccc; border-radius:10px; min-width:120px;">
        <strong>Total</strong><br><?= (int)$statusCounts['total'] ?>
    </div>

    <div style="padding:15px; border:1px solid #ccc; border-radius:10px; min-width:120px;">
        <strong>Nuevos</strong><br><?= (int)$statusCounts['nuevo'] ?>
    </div>

    <div style="padding:15px; border:1px solid #ccc; border-radius:10px; min-width:120px;">
        <strong>En proceso</strong><br><?= (int)$statusCounts['en_proceso'] ?>
    </div>

    <div style="padding:15px; border:1px solid #ccc; border-radius:10px; min-width:120px;">
        <strong>Resueltos</strong><br><?= (int)$statusCounts['resuelto'] ?>
    </div>
</div>

<hr>

<h2>KPIs por prioridad</h2>

<div style="display:flex; gap:15px; flex-wrap:wrap;">
    <div style="padding:15px; border:1px solid #ccc; border-radius:10px; min-width:120px;">
        <strong>Baja</strong><br><?= (int)$priorityCounts['baja'] ?>
    </div>

    <div style="padding:15px; border:1px solid #ccc; border-radius:10px; min-width:120px;">
        <strong>Media</strong><br><?= (int)$priorityCounts['media'] ?>
    </div>

    <div style="padding:15px; border:1px solid #ccc; border-radius:10px; min-width:120px;">
        <strong>Alta</strong><br><?= (int)$priorityCounts['alta'] ?>
    </div>

    <div style="padding:15px; border:1px solid #ccc; border-radius:10px; min-width:120px;">
        <strong>Crítica</strong><br><?= (int)$priorityCounts['critica'] ?>
    </div>
</div>

<hr>

<h2>Distribución por categoría</h2>

<table border="1" cellpadding="10" cellspacing="0" style="border-collapse:collapse; width:100%; max-width:700px;">
    <thead>
        <tr>
            <th>Phishing</th>
            <th>Malware</th>
            <th>Permisos</th>
            <th>Otros</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td><?= (int)$categoryCounts['phishing'] ?></td>
            <td><?= (int)$categoryCounts['malware'] ?></td>
            <td><?= (int)$categoryCounts['permisos'] ?></td>
            <td><?= (int)$categoryCounts['otros'] ?></td>
        </tr>
    </tbody>
</table>

<hr>

<h2>Distribución por estado</h2>

<table border="1" cellpadding="10" cellspacing="0" style="border-collapse:collapse; width:100%; max-width:700px;">
    <thead>
        <tr>
            <th>Nuevo</th>
            <th>En proceso</th>
            <th>Resuelto</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td><?= (int)$distributionStatus['nuevo'] ?></td>
            <td><?= (int)$distributionStatus['en_proceso'] ?></td>
            <td><?= (int)$distributionStatus['resuelto'] ?></td>
        </tr>
    </tbody>
</table>

<hr>

<h2>Vistas rápidas</h2>

<div style="display:flex; gap:15px; flex-wrap:wrap;">
    <a href="index.php?page=tickets&priority=critica"
       style="display:block; padding:15px; border:1px solid #ccc; border-radius:10px; min-width:180px; text-decoration:none; color:inherit;">
        <strong>Prioridad crítica</strong><br>
        Tickets: <?= (int)$criticalCount ?>
    </a>

    <a href="index.php?page=tickets&assigned=unassigned"
       style="display:block; padding:15px; border:1px solid #ccc; border-radius:10px; min-width:180px; text-decoration:none; color:inherit;">
        <strong>Sin asignar</strong><br>
        Tickets: <?= (int)$unassignedCount ?>
    </a>
</div>

<hr>

<p>
    <a href="index.php?page=tickets">Ver listado de tickets</a>
</p>