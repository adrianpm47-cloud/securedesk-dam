<?php
require_once __DIR__ . '/../app/db.php';

$pdo = db();
$id = (int)($_GET['id'] ?? 0);

/*
|--------------------------------------------------------------------------
| DATOS DEL TICKET
|--------------------------------------------------------------------------
*/
$stmt = $pdo->prepare("
    SELECT
        t.*,
        u_creator.username AS created_by_username,
        u_assign.username AS assigned_username
    FROM tickets t
    LEFT JOIN users u_creator ON u_creator.id = t.created_by
    LEFT JOIN users u_assign ON u_assign.id = t.assigned_to
    WHERE t.id = :id
    LIMIT 1
");
$stmt->execute([':id' => $id]);
$ticket = $stmt->fetch();

if (!$ticket) {
    http_response_code(404);

    $title = 'Ticket no encontrado';
    $message = 'El ticket solicitado no existe o ha sido eliminado.';
    $backUrl = 'index.php?page=tickets';

    require __DIR__ . '/error.php';
    return;
}

$role = $_SESSION['user']['role'] ?? '';
$can_edit = in_array($role, ['admin', 'tecnico'], true);

/*
|--------------------------------------------------------------------------
| ADJUNTOS
|--------------------------------------------------------------------------
*/
$stmtA = $pdo->prepare("
    SELECT
        a.id,
        a.file_name,
        a.file_path,
        a.mime_type,
        a.size,
        a.created_at,
        u.username AS uploaded_by_username
    FROM ticket_attachments a
    LEFT JOIN users u ON u.id = a.uploaded_by
    WHERE a.ticket_id = :ticket_id
    ORDER BY a.created_at DESC
");
$stmtA->execute([':ticket_id' => (int)$ticket['id']]);
$attachments = $stmtA->fetchAll();

/*
|--------------------------------------------------------------------------
| COMENTARIOS
|--------------------------------------------------------------------------
*/
$stmtC = $pdo->prepare("
    SELECT
        c.id,
        c.comment,
        c.created_at,
        u.username AS author_username,
        u.role AS author_role
    FROM ticket_comments c
    LEFT JOIN users u ON u.id = c.user_id
    WHERE c.ticket_id = :ticket_id
    ORDER BY c.created_at ASC
");
$stmtC->execute([':ticket_id' => (int)$ticket['id']]);
$comments = $stmtC->fetchAll();

/*
|--------------------------------------------------------------------------
| HISTORIAL DE CAMBIOS
|--------------------------------------------------------------------------
*/
$stmtH = $pdo->prepare("
    SELECT
        h.id,
        h.field,
        h.old_value,
        h.new_value,
        h.created_at,
        u.username AS changed_by_username,
        u.role AS changed_by_role
    FROM ticket_changes h
    LEFT JOIN users u ON u.id = h.user_id
    WHERE h.ticket_id = :ticket_id
    ORDER BY h.created_at DESC, h.id DESC
");
$stmtH->execute([':ticket_id' => (int)$ticket['id']]);
$history = $stmtH->fetchAll();

function format_bytes(int $bytes): string {
    if ($bytes < 1024) {
        return $bytes . " bytes";
    }
    if ($bytes < 1024 * 1024) {
        return round($bytes / 1024, 1) . " KB";
    }
    return round($bytes / (1024 * 1024), 1) . " MB";
}

function field_label(string $field): string {
    return match ($field) {
        'status' => 'Estado',
        'priority' => 'Prioridad',
        'assigned_to' => 'Asignado a',
        default => $field,
    };
}
?>

<h1>Detalle del Ticket #<?= (int)$ticket['id'] ?></h1>

<?php if (!empty($_SESSION['flash'])): ?>
    <p style="color:green;">
        <strong><?= htmlspecialchars($_SESSION['flash'], ENT_QUOTES, 'UTF-8') ?></strong>
    </p>
    <?php unset($_SESSION['flash']); ?>
<?php endif; ?>

<p><strong>Título:</strong> <?= htmlspecialchars($ticket['title'], ENT_QUOTES, 'UTF-8') ?></p>
<p><strong>Estado:</strong> <?= htmlspecialchars($ticket['status'], ENT_QUOTES, 'UTF-8') ?></p>
<p><strong>Prioridad:</strong> <?= htmlspecialchars($ticket['priority'], ENT_QUOTES, 'UTF-8') ?></p>
<p><strong>Asignado a:</strong> <?= htmlspecialchars($ticket['assigned_username'] ?? '-', ENT_QUOTES, 'UTF-8') ?></p>
<p><strong>Creado:</strong> <?= htmlspecialchars($ticket['created_at'], ENT_QUOTES, 'UTF-8') ?></p>
<p><strong>Actualizado:</strong> <?= htmlspecialchars($ticket['updated_at'] ?? '-', ENT_QUOTES, 'UTF-8') ?></p>

<hr>

<h2>Descripción</h2>
<p><?= nl2br(htmlspecialchars($ticket['description'] ?? '', ENT_QUOTES, 'UTF-8')) ?></p>

<hr>

<h2>Historial de cambios</h2>

<?php if (empty($history)): ?>
    <p>No hay cambios registrados todavía.</p>
<?php else: ?>
    <table border="1" cellpadding="8" cellspacing="0" style="width:100%; border-collapse:collapse;">
        <thead>
            <tr>
                <th>Cuándo</th>
                <th>Quién</th>
                <th>Cambio</th>
                <th>Antes</th>
                <th>Después</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($history as $h): ?>
                <tr>
                    <td><?= htmlspecialchars($h['created_at'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td>
                        <?= htmlspecialchars($h['changed_by_username'] ?? '-', ENT_QUOTES, 'UTF-8') ?>
                        (<?= htmlspecialchars($h['changed_by_role'] ?? '-', ENT_QUOTES, 'UTF-8') ?>)
                    </td>
                    <td><?= htmlspecialchars(field_label((string)$h['field']), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars(($h['old_value'] === '' ? '-' : (string)$h['old_value']), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars(($h['new_value'] === '' ? '-' : (string)$h['new_value']), ENT_QUOTES, 'UTF-8') ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<hr>

<h2>Adjuntos</h2>

<?php if (empty($attachments)): ?>
    <p>No hay adjuntos para este ticket.</p>
<?php else: ?>
    <table border="1" cellpadding="8" cellspacing="0" style="width:100%; border-collapse:collapse;">
        <thead>
            <tr>
                <th>Nombre</th>
                <th>Tamaño</th>
                <th>Fecha</th>
                <th>Subido por</th>
                <th>Descargar</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($attachments as $a): ?>
                <tr>
                    <td><?= htmlspecialchars($a['file_name'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars(format_bytes((int)$a['size']), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($a['created_at'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($a['uploaded_by_username'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                    <td>
                        <a href="index.php?page=attachment_download&id=<?= (int)$a['id'] ?>">Descargar</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<?php if ($can_edit): ?>
    <h3 style="margin-top:15px;">Subir evidencia</h3>
    <form method="POST" action="index.php?page=ticket_attachment_upload" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="ticket_id" value="<?= (int)$ticket['id'] ?>">
        <input type="file" name="attachment" required>
        <button type="submit">Subir evidencia</button>
    </form>
<?php else: ?>
    <p><em>Rol lector: puedes ver y descargar adjuntos, pero no subir.</em></p>
<?php endif; ?>

<hr>

<h2>Comentarios</h2>

<?php if (empty($comments)): ?>
    <p>No hay comentarios todavía.</p>
<?php else: ?>
    <div style="position:relative; margin-top:15px; padding-left:18px;">
        <div style="position:absolute; left:6px; top:0; bottom:0; width:2px; background:#ddd;"></div>

        <?php foreach ($comments as $c): ?>
            <div style="position:relative; margin-bottom:16px;">
                <div style="position:absolute; left:-2px; top:6px; width:12px; height:12px; border-radius:50%; background:#fff; border:2px solid #999;"></div>

                <div style="margin-left:18px; border:1px solid #e2e2e2; border-radius:10px; padding:10px 12px; background:#fafafa;">
                    <div style="display:flex; justify-content:space-between; gap:10px; flex-wrap:wrap;">
                        <div>
                            <strong><?= htmlspecialchars($c['author_username'] ?? '-', ENT_QUOTES, 'UTF-8') ?></strong>
                            <span style="color:#666;">(<?= htmlspecialchars($c['author_role'] ?? '-', ENT_QUOTES, 'UTF-8') ?>)</span>
                        </div>
                        <div style="color:#666;">
                            <?= htmlspecialchars($c['created_at'], ENT_QUOTES, 'UTF-8') ?>
                        </div>
                    </div>

                    <div style="white-space: pre-wrap; margin-top:8px;">
                        <?= htmlspecialchars($c['comment'], ENT_QUOTES, 'UTF-8') ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php if ($can_edit): ?>
    <h3 style="margin-top:18px;">Añadir comentario</h3>
    <form method="POST" action="index.php?page=ticket_comment_add">
        <?= csrf_field() ?>
        <input type="hidden" name="ticket_id" value="<?= (int)$ticket['id'] ?>">
        <textarea name="comment" rows="4" style="width:100%; border-radius:8px; padding:8px;" required maxlength="2000"></textarea>
        <br><br>
        <button type="submit">Publicar comentario</button>
    </form>
<?php else: ?>
    <p><em>Rol lector: puedes leer comentarios, pero no escribir.</em></p>
<?php endif; ?>

<hr>

<p>
    <a href="index.php?page=tickets">← Volver</a>
    <?php if ($can_edit): ?>
        | <a href="index.php?page=ticket_edit&id=<?= (int)$ticket['id'] ?>">Editar ticket</a>
    <?php endif; ?>
    | <a href="index.php?page=ticket_report&id=<?= (int)$ticket['id'] ?>" target="_blank">Exportar informe</a>
</p>