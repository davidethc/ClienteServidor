<?php
/**
 * Vista: Planes de alimentación (dieta semanal)
 */

require_once __DIR__ . '/../layouts/header.php';
?>

<h2>Gestión de Alimentación - Dieta Semanal</h2>

<div class="actions">
    <a href="/index.php?controller=diet&action=create" class="btn btn-primary">➕ Nuevo Plan</a>
</div>

<table class="table">
    <thead>
        <tr>
            <th>Plan</th>
            <th>Miembro</th>
            <th>Inicio</th>
            <th>Calorías semana</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($plans)): ?>
            <tr><td colspan="5" class="text-center">No hay planes de alimentación registrados</td></tr>
        <?php else: ?>
            <?php foreach ($plans as $plan): ?>
                <tr>
                    <td><?php echo htmlspecialchars($plan['name']); ?></td>
                    <td><?php echo htmlspecialchars($plan['member_name']); ?></td>
                    <td><?php echo htmlspecialchars($plan['start_date']); ?></td>
                    <td><?php echo htmlspecialchars(number_format((float) $plan['week_calories'])); ?> kcal</td>
                    <td class="actions-cell">
                        <a href="/index.php?controller=diet&action=show&id=<?php echo htmlspecialchars((string) $plan['id']); ?>" class="btn btn-sm btn-primary">Ver semana</a>
                        <a href="/index.php?controller=diet&action=edit&id=<?php echo htmlspecialchars((string) $plan['id']); ?>" class="btn btn-sm btn-secondary">Editar</a>
                        <?php Form::postButton('diet', 'delete', ['id' => $plan['id']], 'Eliminar', 'btn-danger', '¿Eliminar el plan y todas sus comidas?'); ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
