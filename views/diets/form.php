<?php
/**
 * Vista: Crear / Editar plan de alimentación
 */

require_once __DIR__ . '/../layouts/header.php';

$memberOptions = ['' => 'Seleccione un miembro'];
foreach ($members as $member) {
    $memberOptions[$member['id']] = $member['name'] . ' - ' . $member['email'];
}
?>

<h2><?php if ($isEdit): ?>Editar Plan de Alimentación<?php else: ?>Nuevo Plan de Alimentación<?php endif; ?></h2>

<form method="POST" class="form" action="/index.php?controller=diet&action=<?php if ($isEdit): ?>update<?php else: ?>store<?php endif; ?>">
    <?php echo Security::field(); ?>
    <?php if ($isEdit): ?>
        <input type="hidden" name="id" value="<?php echo htmlspecialchars((string) $plan['id']); ?>">
    <?php endif; ?>

    <?php Form::input('name', 'Nombre del plan *', $plan['name'], $errors, ['required' => true, 'maxlength' => 100]); ?>
    <?php Form::select('member_id', 'Miembro *', $memberOptions, $plan['member_id'], $errors, ['required' => true]); ?>
    <?php Form::input('start_date', 'Fecha de inicio *', $plan['start_date'], $errors, ['type' => 'date', 'required' => true]); ?>
    <?php Form::textarea('notes', 'Notas / restricciones', $plan['notes'] ?? '', $errors); ?>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Guardar</button>
        <a href="/index.php?controller=diet&action=index" class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
