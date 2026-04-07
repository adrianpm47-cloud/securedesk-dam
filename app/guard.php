<?php

function require_login(): void
{
    if (empty($_SESSION['user'])) {
        header('Location: index.php?page=login');
        exit;
    }
}

function require_role(array $roles): void
{
    require_login();

    $role = $_SESSION['user']['role'] ?? '';

    if (!in_array($role, $roles, true)) {
        http_response_code(403);

        $title = 'Acceso denegado';
        $message = 'No tienes permisos para acceder a esta sección.';
        $backUrl = 'index.php?page=home';

        require __DIR__ . '/../views/error.php';
        exit;
    }
}