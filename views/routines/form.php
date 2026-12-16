<?php
/**
 * Vista: Crear / Editar Rutina
 */

require_once __DIR__ . '/../layouts/header.php';

$memberOptions = ['' => 'Rutina general (sin miembro)'];
foreach ($members as $member) {
    $memberOptions[$member['id']] = $member['name'];
}
?>

<h2><?php if ($isEdit): ?>Editar Rutina<?php else: ?>Nueva Rutina<?php endif; ?></h2>

<form method="POST" class="form" action="/index.php?controller=routine&action=<?php if ($isEdit): ?>update<?php else: ?>store<?php endif; ?>">
    <?php echo Security::field(); ?>
    <?php if ($isEdit): ?>
        <input type="hidden" name="id" value="<?php echo htmlspecialchars((string) $routine['id']); ?>">
    <?php endif; ?>

    <?php Form::input('name', 'Nombre *', $routine['name'], $errors, ['required' => true, 'maxlength' => 100]); ?>
    <?php Form::input('goal', 'Objetivo *', $routine['goal'], $errors, ['required' => true, 'maxlength' => 100]); ?>
    <?php Form::select('level', 'Nivel *', Labels::LEVELS, $routine['level'], $errors); ?>
    <?php Form::select('member_id', 'Miembro', $memberOptions, $routine['member_id'] ?? '', $errors); ?>
    <?php Form::textarea('description', 'Descripción', $routine['description'] ?? '', $errors); ?>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Guardar</button>
        <a href="/index.php?controller=routine&action=index" class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
