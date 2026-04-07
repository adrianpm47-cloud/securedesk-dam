<?php
$title = $title ?? 'Error';
$message = $message ?? 'Ha ocurrido un error.';
$backUrl = $backUrl ?? 'index.php?page=home';
?>

<h1><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h1>

<p><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>

<p>
    <a href="<?= htmlspecialchars($backUrl, ENT_QUOTES, 'UTF-8') ?>">Volver</a>
</p>