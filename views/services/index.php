<?php
/**
 * Vista: Lista de Servicios
 * CLIENTE: Muestra los servicios recibidos del SERVIDOR
 */

require_once __DIR__ . '/../layouts/header.php';
?>

<h2>Gestión de Servicios</h2>

<div class="actions">
    <a href="/index.php?controller=service&action=create" class="btn btn-primary">➕ Nuevo Servicio</a>
</div>

<table class="table">
    <thead>
        <tr>
            <th>ID</th>
            <th>Servicio</th>
            <th>Descripción</th>
            <th>Precio</th>
            <th>Duración</th>
            <th>Estado</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($services)): ?>
            <tr><td colspan="7" class="text-center">No hay servicios registrados</td></tr>
        <?php else: ?>
            <?php foreach ($services as $service): ?>
                <tr>
                    <td><?php echo htmlspecialchars((string) $service['id']); ?></td>
                    <td><?php echo htmlspecialchars($service['name']); ?></td>
                    <td><?php echo htmlspecialchars($service['description'] ?? '-'); ?></td>
                    <td>$<?php echo htmlspecialchars(number_format((float) $service['price'], 2)); ?></td>
                    <td><?php echo htmlspecialchars((string) $service['duration_minutes']); ?> min</td>
                    <td>
                        <?php $badge = $service['status'] === 'active' ? 'success' : 'warning'; ?>
                        <span class="badge badge-<?php echo htmlspecialchars($badge); ?>"><?php echo htmlspecialchars(Labels::STATUS[$service['status']] ?? $service['status']); ?></span>
                    </td>
                    <td class="actions-cell">
                        <a href="/index.php?controller=service&action=edit&id=<?php echo htmlspecialchars((string) $service['id']); ?>" class="btn btn-sm btn-secondary">Editar</a>
                        <?php Form::postButton('service', 'delete', ['id' => $service['id']], 'Eliminar', 'btn-danger', '¿Está seguro de eliminar este servicio?'); ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
