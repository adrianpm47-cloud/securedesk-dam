<?php

require_once __DIR__ . '/../app/db.php';

$pdo = db();

$ticket_id = (int)($_GET['id'] ?? 0);

/*
|--------------------------------------------------------------------------
| DATOS DEL TICKET
|--------------------------------------------------------------------------
*/
$stmt = $pdo->prepare("
    SELECT
        t.*,
        u1.username AS created_by_username,
        u2.username AS assigned_username
    FROM tickets t
    LEFT JOIN users u1 ON u1.id = t.created_by
    LEFT JOIN users u2 ON u2.id = t.assigned_to
    WHERE t.id = :id
    LIMIT 1
");
$stmt->execute([':id' => $ticket_id]);
$ticket = $stmt->fetch();

if (!$ticket) {
    die("Ticket no encontrado");
}

/*
|--------------------------------------------------------------------------
| COMENTARIOS
|--------------------------------------------------------------------------
*/
$stmt = $pdo->prepare("
    SELECT
        c.comment,
        c.created_at,
        u.username,
        u.role
    FROM ticket_comments c
    LEFT JOIN users u ON u.id = c.user_id
    WHERE c.ticket_id = :id
    ORDER BY c.created_at ASC
");
$stmt->execute([':id' => $ticket_id]);
$comments = $stmt->fetchAll();

/*
|--------------------------------------------------------------------------
| HISTORIAL DE CAMBIOS
|--------------------------------------------------------------------------
*/
$stmt = $pdo->prepare("
    SELECT
        tc.field,
        tc.old_value,
        tc.new_value,
        tc.created_at,
        u.username AS changed_by_username
    FROM ticket_changes tc
    LEFT JOIN users u ON u.id = tc.user_id
    WHERE tc.ticket_id = :id
    ORDER BY tc.created_at DESC, tc.id DESC
");
$stmt->execute([':id' => $ticket_id]);
$changes = $stmt->fetchAll();

/*
|--------------------------------------------------------------------------
| ADJUNTOS
|--------------------------------------------------------------------------
*/
$stmt = $pdo->prepare("
    SELECT
        ta.file_name,
        ta.mime_type,
        ta.size,
        ta.created_at,
        u.username AS uploaded_by_username
    FROM ticket_attachments ta
    LEFT JOIN users u ON u.id = ta.uploaded_by
    WHERE ta.ticket_id = :id
    ORDER BY ta.created_at DESC
");
$stmt->execute([':id' => $ticket_id]);
$attachments = $stmt->fetchAll();

function report_format_bytes(int $bytes): string
{
    if ($bytes < 1024) {
        return $bytes . ' bytes';
    }
    if ($bytes < 1024 * 1024) {
        return round($bytes / 1024, 1) . ' KB';
    }
    return round($bytes / (1024 * 1024), 1) . ' MB';
}

function report_field_label(string $field): string
{
    return match ($field) {
        'status' => 'Estado',
        'priority' => 'Prioridad',
        'assigned_to' => 'Asignado a',
        default => $field,
    };
}

$generated_by = $_SESSION['user']['username'] ?? 'desconocido';
$generated_at = date('Y-m-d H:i:s');

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Informe Ticket #<?= (int)$ticket['id'] ?></title>
    <style>
        body {
            font-family: Arial, Helvetica, sans-serif;
            margin: 40px;
            color: #222;
            line-height: 1.4;
        }

        .report-header {
            border-bottom: 3px solid #333;
            padding-bottom: 14px;
            margin-bottom: 30px;
        }

        .report-header h1 {
            margin: 0 0 8px 0;
            font-size: 32px;
        }

        .report-header .subtitle {
            font-size: 20px;
            font-weight: bold;
            margin: 0 0 12px 0;
        }

        .meta {
            margin: 4px 0;
        }

        h2 {
            margin-top: 34px;
            margin-bottom: 12px;
            font-size: 22px;
            border-bottom: 1px solid #ccc;
            padding-bottom: 6px;
        }

        table {
            border-collapse: collapse;
            width: 100%;
            margin-bottom: 20px;
        }

        th, td {
            border: 1px solid #ccc;
            padding: 8px 10px;
            vertical-align: top;
            text-align: left;
        }

        th {
            background: #f4f4f4;
        }

        .description-box {
            border: 1px solid #ccc;
            padding: 12px;
            background: #fafafa;
            white-space: pre-wrap;
        }

        .comment-box {
            border: 1px solid #ddd;
            background: #fafafa;
            padding: 12px;
            margin-bottom: 12px;
        }

        .comment-meta {
            font-weight: bold;
            margin-bottom: 8px;
        }

        .empty {
            color: #666;
            font-style: italic;
        }

        .no-print {
            margin: 20px 0 30px 0;
        }

        .no-print button {
            padding: 10px 16px;
            cursor: pointer;
        }

        @media print {
            body {
                margin: 20px;
            }

            .no-print {
                display: none;
            }
        }
    </style>
</head>
<body>

    <div class="report-header">
        <h1>SecureDesk DAM</h1>
        <div class="subtitle">Informe de Ticket #<?= (int)$ticket['id'] ?></div>

        <p class="meta">
            <strong>Generado por:</strong>
            <?= htmlspecialchars($generated_by, ENT_QUOTES, 'UTF-8') ?>
        </p>

        <p class="meta">
            <strong>Fecha de generación:</strong>
            <?= htmlspecialchars($generated_at, ENT_QUOTES, 'UTF-8') ?>
        </p>
    </div>

    <div class="no-print">
        <button onclick="window.print()">Imprimir / Guardar PDF</button>
    </div>

    <h2>Datos del Ticket</h2>

    <table>
        <tr>
            <th style="width: 220px;">Título</th>
            <td><?= htmlspecialchars($ticket['title'], ENT_QUOTES, 'UTF-8') ?></td>
        </tr>
        <tr>
            <th>Estado</th>
            <td><?= htmlspecialchars($ticket['status'], ENT_QUOTES, 'UTF-8') ?></td>
        </tr>
        <tr>
            <th>Prioridad</th>
            <td><?= htmlspecialchars($ticket['priority'], ENT_QUOTES, 'UTF-8') ?></td>
        </tr>
        <tr>
            <th>Asignado</th>
            <td><?= htmlspecialchars($ticket['assigned_username'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
        </tr>
        <tr>
            <th>Creado por</th>
            <td><?= htmlspecialchars($ticket['created_by_username'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
        </tr>
        <tr>
            <th>Creado</th>
            <td><?= htmlspecialchars($ticket['created_at'], ENT_QUOTES, 'UTF-8') ?></td>
        </tr>
        <tr>
            <th>Actualizado</th>
            <td><?= htmlspecialchars($ticket['updated_at'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
        </tr>
    </table>

    <h2>Descripción</h2>

    <div class="description-box"><?= htmlspecialchars($ticket['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></div>

    <h2>Comentarios</h2>

    <?php if (empty($comments)): ?>
        <p class="empty">No hay comentarios registrados.</p>
    <?php else: ?>
        <?php foreach ($comments as $c): ?>
            <div class="comment-box">
                <div class="comment-meta">
                    <?= htmlspecialchars($c['username'] ?? '-', ENT_QUOTES, 'UTF-8') ?>
                    <?php if (!empty($c['role'])): ?>
                        (<?= htmlspecialchars($c['role'], ENT_QUOTES, 'UTF-8') ?>)
                    <?php endif; ?>
                    — <?= htmlspecialchars($c['created_at'], ENT_QUOTES, 'UTF-8') ?>
                </div>

                <div><?= nl2br(htmlspecialchars($c['comment'], ENT_QUOTES, 'UTF-8')) ?></div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

    <h2>Historial de cambios</h2>

    <?php if (empty($changes)): ?>
        <p class="empty">No hay cambios críticos registrados.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Campo</th>
                    <th>Antes</th>
                    <th>Después</th>
                    <th>Fecha</th>
                    <th>Usuario</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($changes as $c): ?>
                    <tr>
                        <td><?= htmlspecialchars(report_field_label((string)$c['field']), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars(($c['old_value'] === '' ? '-' : (string)$c['old_value']), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars(($c['new_value'] === '' ? '-' : (string)$c['new_value']), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($c['created_at'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($c['changed_by_username'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <h2>Adjuntos</h2>

    <?php if (empty($attachments)): ?>
        <p class="empty">No hay adjuntos asociados a este ticket.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Nombre</th>
                    <th>Tipo MIME</th>
                    <th>Tamaño</th>
                    <th>Fecha</th>
                    <th>Subido por</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($attachments as $a): ?>
                    <tr>
                        <td><?= htmlspecialchars($a['file_name'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($a['mime_type'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars(report_format_bytes((int)$a['size']), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($a['created_at'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($a['uploaded_by_username'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

</body>
</html>