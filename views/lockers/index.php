<?php
/**
 * Vista: Casilleros
 * CLIENTE: Estado de cada casillero y acciones de asignar / liberar
 */

require_once __DIR__ . '/../layouts/header.php';
?>

<h2>Gestión de Casilleros</h2>

<div class="actions">
    <a href="/index.php?controller=locker&action=create" class="btn btn-primary">➕ Nuevo Casillero</a>
</div>

<table class="table">
    <thead>
        <tr>
            <th>Número</th>
            <th>Ubicación</th>
            <th>Estado</th>
            <th>Asignado a</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($lockers)): ?>
            <tr><td colspan="5" class="text-center">No hay casilleros registrados</td></tr>
        <?php else: ?>
            <?php foreach ($lockers as $locker): ?>
                <?php
                $occupied = $locker['member_id'] !== null;
                if ($locker['status'] === 'maintenance') {
                    $badge = 'warning';
                    $state = 'Mantenimiento';
                } elseif ($occupied) {
                    $badge = 'danger';
                    $state = 'Ocupado';
                } else {
                    $badge = 'success';
                    $state = 'Disponible';
                }
                ?>
                <tr>
                    <td><?php echo htmlspecialchars($locker['number']); ?></td>
                    <td><?php echo htmlspecialchars($locker['location']); ?></td>
                    <td><span class="badge badge-<?php echo htmlspecialchars($badge); ?>"><?php echo htmlspecialchars($state); ?></span></td>
                    <td>
                        <?php if ($occupied): ?>
                            <?php echo htmlspecialchars($locker['member_name']); ?>
                            <small>(desde <?php echo htmlspecialchars(substr((string) $locker['assigned_at'], 0, 16)); ?>)</small>
                        <?php elseif (!$occupied && $locker['status'] === 'active'): ?>
                            <form method="POST" class="inline-form" action="/index.php?controller=locker&action=assign">
                                <?php echo Security::field(); ?>
                                <input type="hidden" name="id" value="<?php echo htmlspecialchars((string) $locker['id']); ?>">
                                <select name="member_id" required aria-label="Miembro">
                                    <option value="">Asignar a...</option>
                                    <?php foreach ($members as $member): ?>
                                        <option value="<?php echo htmlspecialchars((string) $member['id']); ?>"><?php echo htmlspecialchars($member['name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="btn btn-sm btn-primary">Asignar</button>
                            </form>
                        <?php else: ?>
                            -
                        <?php endif; ?>
                    </td>
                    <td class="actions-cell">
                        <?php if ($occupied): ?>
                            <?php Form::postButton('locker', 'release', ['id' => $locker['id']], 'Liberar', 'btn-secondary', '¿Liberar este casillero?'); ?>
                        <?php endif; ?>
                        <a href="/index.php?controller=locker&action=edit&id=<?php echo htmlspecialchars((string) $locker['id']); ?>" class="btn btn-sm btn-secondary">Editar</a>
                        <?php if (!$occupied): ?>
                            <?php Form::postButton('locker', 'delete', ['id' => $locker['id']], 'Eliminar', 'btn-danger', '¿Está seguro de eliminar este casillero?'); ?>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
