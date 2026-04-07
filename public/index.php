<?php

session_start();

/*
|--------------------------------------------------------------------------
| EXPIRACIÓN DE SESIÓN POR INACTIVIDAD
|--------------------------------------------------------------------------
*/
$session_timeout_seconds = 15 * 60; // 15 minutos

if (!empty($_SESSION['user'])) {
    $last_activity = $_SESSION['last_activity'] ?? time();

    if ((time() - $last_activity) > $session_timeout_seconds) {
        session_unset();
        session_destroy();

        session_start();
        $_SESSION['flash_login'] = 'Sesión expirada por inactividad. Vuelve a iniciar sesión.';

        header('Location: index.php?page=login');
        exit;
    }

    $_SESSION['last_activity'] = time();
}

require_once __DIR__ . '/../app/db.php';
require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/guard.php';
require_once __DIR__ . '/../app/csrf.php';

$pdo = db();
$page = $_GET['page'] ?? 'home';
$error = null;

/*
|--------------------------------------------------------------------------
| AUDITORÍA
|--------------------------------------------------------------------------
*/
function audit_log(PDO $pdo, ?int $user_id, string $action, string $entity, ?int $entity_id = null, ?string $details = null): void
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'local';

    $stmt = $pdo->prepare("
        INSERT INTO audit_logs (user_id, action, entity, entity_id, details, ip, created_at)
        VALUES (:user_id, :action, :entity, :entity_id, :details, :ip, :created_at)
    ");

    $stmt->execute([
        ':user_id' => $user_id,
        ':action' => $action,
        ':entity' => $entity,
        ':entity_id' => $entity_id,
        ':details' => $details,
        ':ip' => $ip,
        ':created_at' => date('Y-m-d H:i:s'),
    ]);
}

/*
|--------------------------------------------------------------------------
| ANTI FUERZA BRUTA LOGIN
|--------------------------------------------------------------------------
*/
function now_dt(): string
{
    return date('Y-m-d H:i:s');
}

function dt_add_minutes(int $minutes): string
{
    return date('Y-m-d H:i:s', time() + ($minutes * 60));
}

function login_is_locked(PDO $pdo, string $key_type, string $key_value): bool
{
    $stmt = $pdo->prepare("
        SELECT locked_until
        FROM login_attempts
        WHERE key_type = :key_type AND key_value = :key_value
        LIMIT 1
    ");
    $stmt->execute([
        ':key_type' => $key_type,
        ':key_value' => $key_value,
    ]);
    $row = $stmt->fetch();

    if (!$row || empty($row['locked_until'])) {
        return false;
    }

    return (strtotime($row['locked_until']) > time());
}

function login_register_failure(PDO $pdo, string $key_type, string $key_value, int $max_attempts, int $lock_minutes): array
{
    $stmt = $pdo->prepare("
        SELECT id, failed_count
        FROM login_attempts
        WHERE key_type = :key_type AND key_value = :key_value
        LIMIT 1
    ");
    $stmt->execute([
        ':key_type' => $key_type,
        ':key_value' => $key_value,
    ]);
    $row = $stmt->fetch();

    $locked_now = false;
    $locked_until = null;

    if (!$row) {
        $failed = 1;

        $stmtI = $pdo->prepare("
            INSERT INTO login_attempts (key_type, key_value, failed_count, first_failed_at, last_failed_at, locked_until)
            VALUES (:key_type, :key_value, :failed_count, :first_failed_at, :last_failed_at, NULL)
        ");
        $stmtI->execute([
            ':key_type' => $key_type,
            ':key_value' => $key_value,
            ':failed_count' => $failed,
            ':first_failed_at' => now_dt(),
            ':last_failed_at' => now_dt(),
        ]);
    } else {
        $failed = (int)$row['failed_count'] + 1;

        $stmtU = $pdo->prepare("
            UPDATE login_attempts
            SET failed_count = :failed_count,
                last_failed_at = :last_failed_at
            WHERE key_type = :key_type AND key_value = :key_value
        ");
        $stmtU->execute([
            ':failed_count' => $failed,
            ':last_failed_at' => now_dt(),
            ':key_type' => $key_type,
            ':key_value' => $key_value,
        ]);
    }

    if ($failed >= $max_attempts) {
        $locked_now = true;
        $locked_until = dt_add_minutes($lock_minutes);

        $stmtL = $pdo->prepare("
            UPDATE login_attempts
            SET locked_until = :locked_until
            WHERE key_type = :key_type AND key_value = :key_value
        ");
        $stmtL->execute([
            ':locked_until' => $locked_until,
            ':key_type' => $key_type,
            ':key_value' => $key_value,
        ]);
    }

    return [$failed, $locked_now, $locked_until];
}

function login_clear_failures(PDO $pdo, string $key_type, string $key_value): void
{
    $stmt = $pdo->prepare("
        DELETE FROM login_attempts
        WHERE key_type = :key_type AND key_value = :key_value
    ");
    $stmt->execute([
        ':key_type' => $key_type,
        ':key_value' => $key_value,
    ]);
}

/*
|--------------------------------------------------------------------------
| LOGOUT
|--------------------------------------------------------------------------
*/
if ($page === 'logout') {
    if (!empty($_SESSION['user'])) {
        audit_log($pdo, (int)$_SESSION['user']['id'], 'logout', 'auth', null, 'Cierre de sesión');
    }

    session_unset();
    session_destroy();

    header("Location: index.php?page=login");
    exit;
}

/*
|--------------------------------------------------------------------------
| EXPORTAR INFORME HTML DE TICKET
|--------------------------------------------------------------------------
*/
if ($page === 'ticket_report') {
    require_login();

    $ticket_id = (int)($_GET['id'] ?? 0);

    audit_log(
        $pdo,
        (int)$_SESSION['user']['id'],
        'export',
        'report',
        $ticket_id,
        'Exportación informe HTML ticket'
    );

    require __DIR__ . '/../views/ticket_report.php';
    exit;
}

/*
|--------------------------------------------------------------------------
| EXPORTAR CSV DEL LISTADO DE TICKETS
|--------------------------------------------------------------------------
*/
if ($page === 'export_csv') {
    require_role(['admin', 'tecnico', 'lector']);

    audit_log(
        $pdo,
        (int)$_SESSION['user']['id'],
        'export',
        'report',
        null,
        'Exportación CSV tickets'
    );

    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="tickets.csv"');

    $output = fopen('php://output', 'w');

    fputcsv($output, [
        'id',
        'title',
        'status',
        'priority',
        'assigned_to',
        'created_at'
    ]);

    $stmt = $pdo->query("
        SELECT
            t.id,
            t.title,
            t.status,
            t.priority,
            u.username AS assigned_to,
            t.created_at
        FROM tickets t
        LEFT JOIN users u ON u.id = t.assigned_to
        ORDER BY t.created_at DESC
    ");

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        fputcsv($output, $row);
    }

    fclose($output);
    exit;
}

/*
|--------------------------------------------------------------------------
| DESCARGA CONTROLADA DE ADJUNTOS
|--------------------------------------------------------------------------
*/
if ($page === 'attachment_download') {
    require_login();

    $id = (int)($_GET['id'] ?? 0);

    $stmt = $pdo->prepare("
        SELECT id, file_name, file_path, mime_type, size
        FROM ticket_attachments
        WHERE id = :id
        LIMIT 1
    ");
    $stmt->execute([':id' => $id]);
    $file = $stmt->fetch();

    if (!$file) {
        die("Archivo no encontrado");
    }

    $path = __DIR__ . '/../' . $file['file_path'];

    if (!file_exists($path)) {
        die("Archivo no encontrado");
    }

    audit_log(
        $pdo,
        (int)$_SESSION['user']['id'],
        'download',
        'attachment',
        $id,
        'Descarga de adjunto: ' . $file['file_name']
    );

    header('Content-Type: ' . ($file['mime_type'] ?: 'application/octet-stream'));
    header('Content-Disposition: attachment; filename="' . basename($file['file_name']) . '"');
    header('Content-Length: ' . (int)$file['size']);

    readfile($path);
    exit;
}

/*
|--------------------------------------------------------------------------
| PROCESAR FORMULARIOS (POST + CSRF)
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $csrf_protected = [
        'login',
        'ticket_new',
        'ticket_edit',
        'ticket_comment_add',
        'ticket_attachment_upload',
    ];

    if (in_array($page, $csrf_protected, true)) {
        $token = $_POST['csrf_token'] ?? null;
        if (!csrf_validate(is_string($token) ? $token : null)) {
            http_response_code(403);
            echo "403 - CSRF inválido (envío bloqueado)";
            exit;
        }
    }

    /*
    ----------------------------------------------------------------------
    LOGIN
    ----------------------------------------------------------------------
    */
    if ($page === 'login') {

        $MAX_ATTEMPTS = 5;
        $LOCK_MINUTES = 5;

        $username = trim((string)($_POST['username'] ?? ''));
        $password = (string)($_POST['password'] ?? '');

        $ip = $_SERVER['REMOTE_ADDR'] ?? 'local';
        $username_key = mb_strtolower($username);

        if ($username_key !== '' && login_is_locked($pdo, 'username', $username_key)) {
            audit_log($pdo, null, 'blocked', 'auth', null, "Login bloqueado por usuario: {$username_key} (IP: {$ip})");
            $error = "Demasiados intentos. Usuario bloqueado temporalmente. Prueba más tarde.";
        } elseif (login_is_locked($pdo, 'ip', $ip)) {
            audit_log($pdo, null, 'blocked', 'auth', null, "Login bloqueado por IP: {$ip}");
            $error = "Demasiados intentos desde esta IP. Prueba más tarde.";
        } else {

            if ($username === '' || $password === '') {
                $error = "Introduce usuario y contraseña.";
            } elseif (strlen($username) > 50) {
                $error = "Usuario no válido.";
            } else {

                [$ok, $user] = login_attempt($username, $password);

                if ($ok) {
                    login_clear_failures($pdo, 'username', $username_key);
                    login_clear_failures($pdo, 'ip', $ip);

                    $_SESSION['user'] = $user;
                    $_SESSION['last_activity'] = time();

                    audit_log($pdo, (int)$user['id'], 'login', 'auth', null, 'Inicio sesión');

                    $role = $user['role'] ?? '';
                    if ($role === 'admin') {
                        header("Location: index.php?page=home");
                    } else {
                        header("Location: index.php?page=tickets");
                    }
                    exit;
                } else {
                    [$failedUser, $lockedUserNow, $untilUser] = login_register_failure($pdo, 'username', $username_key, $MAX_ATTEMPTS, $LOCK_MINUTES);
                    [$failedIp, $lockedIpNow, $untilIp] = login_register_failure($pdo, 'ip', $ip, $MAX_ATTEMPTS, $LOCK_MINUTES);

                    if ($lockedUserNow) {
                        audit_log($pdo, null, 'lockout', 'auth', null, "Bloqueo usuario {$username_key} hasta {$untilUser} (IP: {$ip})");
                    }
                    if ($lockedIpNow) {
                        audit_log($pdo, null, 'lockout', 'auth', null, "Bloqueo IP {$ip} hasta {$untilIp}");
                    }

                    $remaining = max(0, $MAX_ATTEMPTS - $failedUser);
                    if ($remaining > 0) {
                        $error = "Credenciales incorrectas. Intentos restantes: {$remaining}.";
                    } else {
                        $error = "Demasiados intentos. Bloqueado {$LOCK_MINUTES} minutos.";
                    }
                }
            }
        }
    }

    /*
    ----------------------------------------------------------------------
    CREAR TICKET
    ----------------------------------------------------------------------
    */
    if ($page === 'ticket_new') {
        require_role(['admin', 'tecnico']);

        $title = trim((string)($_POST['title'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));
        $category = trim((string)($_POST['category'] ?? ''));
        $priority = (string)($_POST['priority'] ?? '');

        $valid_priority = ['baja', 'media', 'alta', 'critica'];

        if ($title === '') {
            $error = "El título es obligatorio.";
        } elseif (strlen($title) > 120) {
            $error = "El título es demasiado largo (máx 120).";
        } elseif ($category === '') {
            $error = "La categoría es obligatoria.";
        } elseif (strlen($category) > 60) {
            $error = "Categoría demasiado larga (máx 60).";
        } elseif (!in_array($priority, $valid_priority, true)) {
            $error = "Prioridad no válida.";
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO tickets
                    (title, description, category, status, priority, created_by, assigned_to, created_at, updated_at)
                VALUES
                    (:title, :description, :category, 'nuevo', :priority, :created_by, NULL, :created_at, NULL)
            ");
            $stmt->execute([
                ':title' => $title,
                ':description' => $description,
                ':category' => $category,
                ':priority' => $priority,
                ':created_by' => (int)$_SESSION['user']['id'],
                ':created_at' => date('Y-m-d H:i:s'),
            ]);

            $ticket_id = (int)$pdo->lastInsertId();

            audit_log($pdo, (int)$_SESSION['user']['id'], 'create', 'ticket', $ticket_id, "Creación de ticket: {$title}");

            $_SESSION['flash'] = "Ticket creado correctamente ✅";
            header("Location: index.php?page=tickets");
            exit;
        }
    }

    /*
    ----------------------------------------------------------------------
    EDITAR TICKET
    ----------------------------------------------------------------------
    */
    if ($page === 'ticket_edit') {
        require_role(['admin', 'tecnico']);

        $id = (int)($_POST['id'] ?? 0);
        $description = trim((string)($_POST['description'] ?? ''));
        $status = (string)($_POST['status'] ?? '');
        $priority = (string)($_POST['priority'] ?? '');

        $assigned_to_raw = $_POST['assigned_to'] ?? '';
        $assigned_to = ($assigned_to_raw === '' ? null : (int)$assigned_to_raw);

        $valid_status = ['nuevo', 'en_proceso', 'resuelto'];
        $valid_priority = ['baja', 'media', 'alta', 'critica'];

        if ($id <= 0) {
            $error = "ID de ticket no válido.";
        } elseif (!in_array($status, $valid_status, true)) {
            $error = "Estado no válido.";
        } elseif (!in_array($priority, $valid_priority, true)) {
            $error = "Prioridad no válida.";
        } else {
            $stmtOld = $pdo->prepare("
                SELECT status, priority, assigned_to
                FROM tickets
                WHERE id = :id
                LIMIT 1
            ");
            $stmtOld->execute([':id' => $id]);
            $old = $stmtOld->fetch();

            if (!$old) {
                $error = "Ticket no encontrado.";
            } else {

                if ($assigned_to !== null) {
                    $stmtU = $pdo->prepare("
                        SELECT id
                        FROM users
                        WHERE id = :id AND role = 'tecnico'
                        LIMIT 1
                    ");
                    $stmtU->execute([':id' => $assigned_to]);

                    if (!$stmtU->fetch()) {
                        $error = "Usuario asignado no válido (debe ser Técnico).";
                    }
                }

                if ($error === null) {
                    $now = date('Y-m-d H:i:s');

                    $stmt = $pdo->prepare("
                        UPDATE tickets
                        SET description = :description,
                            status = :status,
                            priority = :priority,
                            assigned_to = :assigned_to,
                            updated_at = :updated_at
                        WHERE id = :id
                    ");
                    $stmt->execute([
                        ':description' => $description,
                        ':status' => $status,
                        ':priority' => $priority,
                        ':assigned_to' => $assigned_to,
                        ':updated_at' => $now,
                        ':id' => $id,
                    ]);

                    $changes_for_audit = [];
                    $changes_for_table = [];

                    if ((string)$old['status'] !== (string)$status) {
                        $changes_for_audit[] = "Estado: {$old['status']} → {$status}";
                        $changes_for_table[] = ['status', (string)$old['status'], (string)$status];
                    }

                    if ((string)$old['priority'] !== (string)$priority) {
                        $changes_for_audit[] = "Prioridad: {$old['priority']} → {$priority}";
                        $changes_for_table[] = ['priority', (string)$old['priority'], (string)$priority];
                    }

                    $oldAssignedStr = ($old['assigned_to'] === null ? '' : (string)$old['assigned_to']);
                    $newAssignedStr = ($assigned_to === null ? '' : (string)$assigned_to);

                    if ($oldAssignedStr !== $newAssignedStr) {
                        $changes_for_audit[] = "Asignado: {$oldAssignedStr} → {$newAssignedStr}";
                        $changes_for_table[] = ['assigned_to', $oldAssignedStr, $newAssignedStr];
                    }

                    if (!empty($changes_for_table)) {
                        $stmtLog = $pdo->prepare("
                            INSERT INTO ticket_changes (ticket_id, user_id, field, old_value, new_value, created_at)
                            VALUES (:ticket_id, :user_id, :field, :old_value, :new_value, :created_at)
                        ");

                        foreach ($changes_for_table as $c) {
                            $stmtLog->execute([
                                ':ticket_id' => $id,
                                ':user_id' => (int)$_SESSION['user']['id'],
                                ':field' => $c[0],
                                ':old_value' => $c[1],
                                ':new_value' => $c[2],
                                ':created_at' => $now,
                            ]);
                        }

                        audit_log($pdo, (int)$_SESSION['user']['id'], 'update', 'ticket', $id, implode(' | ', $changes_for_audit));
                    }

                    $_SESSION['flash'] = "Ticket actualizado ✅";
                    header("Location: index.php?page=ticket&id=" . $id);
                    exit;
                }
            }
        }
    }

    /*
    ----------------------------------------------------------------------
    SUBIR EVIDENCIA / ADJUNTO
    ----------------------------------------------------------------------
    */
    if ($page === 'ticket_attachment_upload') {
        require_role(['admin', 'tecnico']);

        $ticket_id = (int)($_POST['ticket_id'] ?? 0);

        if ($ticket_id <= 0) {
            $_SESSION['flash'] = "Ticket no válido.";
            header("Location: index.php?page=tickets");
            exit;
        }

        if (!isset($_FILES['attachment']) || $_FILES['attachment']['error'] !== UPLOAD_ERR_OK) {
            $_SESSION['flash'] = "Error al subir archivo.";
            header("Location: index.php?page=ticket&id=" . $ticket_id);
            exit;
        }

        $file = $_FILES['attachment'];

        $maxSize = 5 * 1024 * 1024;
        if ((int)$file['size'] > $maxSize) {
            $_SESSION['flash'] = "Archivo demasiado grande (máx 5MB)";
            header("Location: index.php?page=ticket&id=" . $ticket_id);
            exit;
        }

        $allowedExtensions = ['png', 'jpg', 'jpeg', 'pdf', 'txt', 'log', 'csv'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if (!in_array($ext, $allowedExtensions, true)) {
            $_SESSION['flash'] = "Tipo de archivo no permitido";
            header("Location: index.php?page=ticket&id=" . $ticket_id);
            exit;
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        $allowedMime = [
            'image/png',
            'image/jpeg',
            'application/pdf',
            'text/plain',
            'text/csv',
            'application/vnd.ms-excel',
        ];

        if (!in_array($mime, $allowedMime, true)) {
            $_SESSION['flash'] = "Tipo MIME no permitido";
            header("Location: index.php?page=ticket&id=" . $ticket_id);
            exit;
        }

        $dir = __DIR__ . '/../uploads/ticket_' . $ticket_id;
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        $safeName = bin2hex(random_bytes(16)) . "_" . time() . "." . $ext;
        $dest = $dir . '/' . $safeName;

        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            $_SESSION['flash'] = "No se pudo guardar el archivo.";
            header("Location: index.php?page=ticket&id=" . $ticket_id);
            exit;
        }

        $path = 'uploads/ticket_' . $ticket_id . '/' . $safeName;

        $stmt = $pdo->prepare("
            INSERT INTO ticket_attachments
            (ticket_id, uploaded_by, file_name, file_path, mime_type, size, created_at)
            VALUES
            (:ticket, :user, :name, :path, :mime, :size, :date)
        ");

        $stmt->execute([
            ':ticket' => $ticket_id,
            ':user' => (int)$_SESSION['user']['id'],
            ':name' => $file['name'],
            ':path' => $path,
            ':mime' => $mime,
            ':size' => (int)$file['size'],
            ':date' => date('Y-m-d H:i:s'),
        ]);

        audit_log(
            $pdo,
            (int)$_SESSION['user']['id'],
            'upload',
            'attachment',
            $ticket_id,
            'Subida de adjunto: ' . $file['name']
        );

        $_SESSION['flash'] = "Evidencia subida correctamente";
        header("Location: index.php?page=ticket&id=" . $ticket_id);
        exit;
    }

    /*
    ----------------------------------------------------------------------
    AÑADIR COMENTARIO
    ----------------------------------------------------------------------
    */
    if ($page === 'ticket_comment_add') {
        require_role(['admin', 'tecnico']);

        $ticket_id = (int)($_POST['ticket_id'] ?? 0);
        $comment = trim((string)($_POST['comment'] ?? ''));

        if ($ticket_id <= 0) {
            $_SESSION['flash'] = "Ticket no válido.";
            header("Location: index.php?page=tickets");
            exit;
        }

        if ($comment === '') {
            $_SESSION['flash'] = "El comentario no puede estar vacío.";
            header("Location: index.php?page=ticket&id=" . $ticket_id);
            exit;
        }

        if (strlen($comment) > 2000) {
            $_SESSION['flash'] = "El comentario es demasiado largo (máx 2000).";
            header("Location: index.php?page=ticket&id=" . $ticket_id);
            exit;
        }

        $stmt = $pdo->prepare("
            INSERT INTO ticket_comments (ticket_id, user_id, comment, created_at)
            VALUES (:ticket_id, :user_id, :comment, :created_at)
        ");
        $stmt->execute([
            ':ticket_id' => $ticket_id,
            ':user_id' => (int)$_SESSION['user']['id'],
            ':comment' => $comment,
            ':created_at' => date('Y-m-d H:i:s'),
        ]);

        audit_log($pdo, (int)$_SESSION['user']['id'], 'create', 'comment', $ticket_id, 'Nuevo comentario añadido');

        $_SESSION['flash'] = "Comentario añadido ✅";
        header("Location: index.php?page=ticket&id=" . $ticket_id);
        exit;
    }
}

/*
|--------------------------------------------------------------------------
| CONTROL DE ACCESO POR ROL
|--------------------------------------------------------------------------
*/
$role_routes = [
    'tickets' => ['admin', 'tecnico', 'lector'],
    'ticket' => ['admin', 'tecnico', 'lector'],
    'my_account' => ['admin', 'tecnico', 'lector'],

    'ticket_new' => ['admin', 'tecnico'],
    'ticket_edit' => ['admin', 'tecnico'],
    'ticket_attachment_upload' => ['admin', 'tecnico'],
    'ticket_comment_add' => ['admin', 'tecnico'],

    'audit' => ['admin'],
    'users' => ['admin'],
];

if (isset($role_routes[$page])) {
    require_role($role_routes[$page]);
}

/*
|--------------------------------------------------------------------------
| CARGAR VISTAS
|--------------------------------------------------------------------------
*/
switch ($page) {
    case 'login':
        $view = __DIR__ . '/../views/login.php';
        break;

    case 'tickets':
        $view = __DIR__ . '/../views/tickets.php';
        break;

    case 'ticket':
        $view = __DIR__ . '/../views/ticket.php';
        break;

    case 'ticket_new':
        $view = __DIR__ . '/../views/ticket_new.php';
        break;

    case 'ticket_edit':
        $view = __DIR__ . '/../views/ticket_edit.php';
        break;

    case 'audit':
        $view = __DIR__ . '/../views/audit.php';
        break;

    case 'users':
        $view = __DIR__ . '/../views/users.php';
        break;

    case 'my_account':
        $view = __DIR__ . '/../views/my_account.php';
        break;

    default:
        $view = __DIR__ . '/../views/home.php';
        break;
}

try {
    require __DIR__ . '/../views/layout.php';
} catch (Throwable $e) {
    http_response_code(500);

    $title = 'Error interno';
    $message = 'Ha ocurrido un error inesperado. Inténtalo de nuevo.';
    $backUrl = 'index.php?page=home';

    require __DIR__ . '/../views/error.php';
    exit;
}