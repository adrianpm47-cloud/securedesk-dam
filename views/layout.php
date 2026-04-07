<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>SecureDesk DAM</title>

    <style>
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f2f4f8;
            min-height: 100vh;

            display: flex;
            justify-content: center;
            align-items: center;
        }

        .app-container {
            background: white;
            width: 600px;
            max-width: 90%;
            padding: 30px 40px;
            border-radius: 8px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            font-size: 18px;
        }

        nav {
            text-align: center;
            margin-bottom: 25px;
            font-size: 18px;
        }

        nav a {
            text-decoration: none;
            color: #3366cc;
            margin: 0 10px;
            font-weight: bold;
        }

        nav span {
            margin: 0 10px;
        }

        h1 {
            text-align: center;
        }

        form {
            margin-top: 20px;
        }

        input, button {
            font-size: 16px;
            padding: 8px;
            width: 100%;
        }

        button {
            margin-top: 10px;
            cursor: pointer;
        }
    </style>
</head>
<body>

<div class="app-container">

    <nav style="text-align:center;">
<?php
$user = $_SESSION['user'] ?? null;
$role = $user['role'] ?? null;
?>

<a href="index.php?page=home">Home</a> |

<?php if ($user): ?>
    <a href="index.php?page=my_account">Mi cuenta</a> |

    <a href="index.php?page=tickets">Tickets</a> |

    <?php if (in_array($role, ['admin', 'tecnico'], true)): ?>
        <a href="index.php?page=ticket_new">Crear ticket</a> |
    <?php endif; ?>

    <?php if ($role === 'admin'): ?>
        <a href="index.php?page=users">Usuarios</a> |
    <?php endif; ?>

    <span>
        Hola, <?= htmlspecialchars($user['username']) ?> (<?= htmlspecialchars($role) ?>)
    </span> |
    <a href="index.php?page=logout">Logout</a>

<?php else: ?>
    <a href="index.php?page=login">Login</a>
<?php endif; ?>
</nav>



    <main>
        <?php require $view; ?>
    </main>

</div>

</body>
</html>
