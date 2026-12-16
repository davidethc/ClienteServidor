<?php
/**
 * Vista: Crear / Editar Casillero
 */

require_once __DIR__ . '/../layouts/header.php';
?>

<h2><?php if ($isEdit): ?>Editar Casillero<?php else: ?>Nuevo Casillero<?php endif; ?></h2>

<form method="POST" class="form" action="/index.php?controller=locker&action=<?php if ($isEdit): ?>update<?php else: ?>store<?php endif; ?>">
    <?php echo Security::field(); ?>
    <?php if ($isEdit): ?>
        <input type="hidden" name="id" value="<?php echo htmlspecialchars((string) $locker['id']); ?>">
    <?php endif; ?>

    <?php Form::input('number', 'Número *', $locker['number'], $errors, ['required' => true, 'maxlength' => 10]); ?>
    <?php Form::input('location', 'Ubicación *', $locker['location'], $errors, ['required' => true, 'maxlength' => 50]); ?>
    <?php Form::select('status', 'Estado *', Labels::LOCKER_STATUS, $locker['status'], $errors); ?>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Guardar</button>
        <a href="/index.php?controller=locker&action=index" class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
