<?php
/**
 * Vista: Crear / Editar Servicio
 * CLIENTE: Formulario que envía POST al SERVIDOR (con token CSRF)
 */

require_once __DIR__ . '/../layouts/header.php';
?>

<h2><?php if ($isEdit): ?>Editar Servicio<?php else: ?>Nuevo Servicio<?php endif; ?></h2>

<form method="POST" class="form" action="/index.php?controller=service&action=<?php if ($isEdit): ?>update<?php else: ?>store<?php endif; ?>">
    <?php echo Security::field(); ?>
    <?php if ($isEdit): ?>
        <input type="hidden" name="id" value="<?php echo htmlspecialchars((string) $service['id']); ?>">
    <?php endif; ?>

    <?php Form::input('name', 'Nombre *', $service['name'], $errors, ['required' => true, 'maxlength' => 100]); ?>
    <?php Form::textarea('description', 'Descripción', $service['description'] ?? '', $errors); ?>
    <?php Form::input('price', 'Precio ($) *', $service['price'], $errors, ['type' => 'number', 'step' => '0.01', 'min' => 0, 'required' => true]); ?>
    <?php Form::input('duration_minutes', 'Duración (minutos) *', $service['duration_minutes'], $errors, ['type' => 'number', 'min' => 1, 'max' => 1440, 'required' => true]); ?>
    <?php Form::select('status', 'Estado *', Labels::STATUS, $service['status'], $errors); ?>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Guardar</button>
        <a href="/index.php?controller=service&action=index" class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
