<?php
// Variables esperadas:
// $error
?>

<h1>Iniciar sesión</h1>

<?php if (!empty($_SESSION['flash_login'])): ?>
    <p style="color:#b45309;">
        <strong><?= htmlspecialchars($_SESSION['flash_login'], ENT_QUOTES, 'UTF-8') ?></strong>
    </p>
    <?php unset($_SESSION['flash_login']); ?>
<?php endif; ?>

<?php if (!empty($error)): ?>
    <p style="color:#b91c1c;">
        <strong><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></strong>
    </p>
<?php endif; ?>

<form method="POST" action="index.php?page=login" style="max-width:420px; margin:60px auto;">
    <?= csrf_field() ?>

    <div style="margin-bottom:12px;">
        <label for="username"><strong>Usuario</strong></label><br>
        <input
            type="text"
            id="username"
            name="username"
            required
            maxlength="50"
            style="width:100%; padding:8px; box-sizing:border-box;"
        >
    </div>

    <div style="margin-bottom:12px;">
        <label for="password"><strong>Contraseña</strong></label><br>
        <input
            type="password"
            id="password"
            name="password"
            required
            style="width:100%; padding:8px; box-sizing:border-box;"
        >
    </div>

    <button type="submit">Entrar</button>
</form>