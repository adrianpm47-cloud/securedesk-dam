<h1>Nuevo ticket</h1>

<?php if (!empty($error)): ?>
    <p style="color:red;"><strong><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></strong></p>
<?php endif; ?>

<form method="POST" action="index.php?page=ticket_new">
    <?= csrf_field() ?>

    <label><strong>Título *</strong></label><br>
    <input type="text" name="title" required maxlength="120" style="width:100%;">
    <br><br>

    <label><strong>Categoría *</strong></label><br>
    <input type="text" name="category" required maxlength="60" style="width:100%;">
    <br><br>

    <label><strong>Prioridad *</strong></label><br>
    <select name="priority" required>
        <option value="baja">baja</option>
        <option value="media" selected>media</option>
        <option value="alta">alta</option>
        <option value="critica">critica</option>
    </select>
    <br><br>

    <label><strong>Descripción</strong></label><br>
    <textarea name="description" rows="6" style="width:100%;"></textarea>
    <br><br>

    <button type="submit">Crear</button>
    <a href="index.php?page=tickets" style="margin-left:10px;">Cancelar</a>
</form>