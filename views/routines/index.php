<?php
/**
 * Vista: Rutinas de ejercicios
 */

require_once __DIR__ . '/../layouts/header.php';
?>

<h2>Gestión de Rutinas de Ejercicios</h2>

<div class="actions">
    <a href="/index.php?controller=routine&action=create" class="btn btn-primary">➕ Nueva Rutina</a>
</div>

<table class="table">
    <thead>
        <tr>
            <th>Rutina</th>
            <th>Objetivo</th>
            <th>Nivel</th>
            <th>Miembro</th>
            <th>Ejercicios</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($routines)): ?>
            <tr><td colspan="6" class="text-center">No hay rutinas registradas</td></tr>
        <?php else: ?>
            <?php foreach ($routines as $routine): ?>
                <tr>
                    <td><?php echo htmlspecialchars($routine['name']); ?></td>
                    <td><?php echo htmlspecialchars($routine['goal']); ?></td>
                    <td><span class="badge badge-info"><?php echo htmlspecialchars(Labels::LEVELS[$routine['level']] ?? $routine['level']); ?></span></td>
                    <td><?php echo htmlspecialchars($routine['member_name'] ?? 'General'); ?></td>
                    <td><?php echo htmlspecialchars((string) $routine['exercise_count']); ?></td>
                    <td class="actions-cell">
                        <a href="/index.php?controller=routine&action=show&id=<?php echo htmlspecialchars((string) $routine['id']); ?>" class="btn btn-sm btn-primary">Ver / Ejercicios</a>
                        <a href="/index.php?controller=routine&action=edit&id=<?php echo htmlspecialchars((string) $routine['id']); ?>" class="btn btn-sm btn-secondary">Editar</a>
                        <?php Form::postButton('routine', 'delete', ['id' => $routine['id']], 'Eliminar', 'btn-danger', '¿Eliminar la rutina y todos sus ejercicios?'); ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
