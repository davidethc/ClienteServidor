<?php
/**
 * Vista: Control de accesos
 * CLIENTE: Registrar entradas/salidas y ver el historial
 */

require_once __DIR__ . '/../layouts/header.php';

$memberOptions = ['' => 'Seleccione un miembro'];
foreach ($members as $member) {
    $memberOptions[$member['id']] = $member['name'] . ' (' . $member['status'] . ')';
}
?>

<h2>Control de Accesos</h2>

<form method="POST" class="form" action="/index.php?controller=access&action=checkIn">
    <?php echo Security::field(); ?>
    <h3>Registrar entrada</h3>
    <?php Form::select('member_id', 'Miembro *', $memberOptions, '', [], ['required' => true]); ?>
    <?php Form::select('method', 'Método', Labels::METHODS, 'manual'); ?>
    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Registrar entrada</button>
    </div>
</form>

<h3>Dentro del gimnasio ahora (<?php echo htmlspecialchars((string) count($inside)); ?>)</h3>
<table class="table">
    <thead>
        <tr><th>Miembro</th><th>Entrada</th><th>Acciones</th></tr>
    </thead>
    <tbody>
        <?php if (empty($inside)): ?>
            <tr><td colspan="3" class="text-center">Nadie dentro en este momento</td></tr>
        <?php else: ?>
            <?php foreach ($inside as $row): ?>
                <tr>
                    <td><?php echo htmlspecialchars($row['member_name']); ?></td>
                    <td><?php echo htmlspecialchars(substr((string) $row['check_in'], 0, 16)); ?></td>
                    <td class="actions-cell">
                        <?php Form::postButton('access', 'checkOut', ['id' => $row['id']], 'Registrar salida', 'btn-secondary'); ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<h3>Historial reciente</h3>
<table class="table">
    <thead>
        <tr><th>Miembro</th><th>Entrada</th><th>Salida</th><th>Método</th><th>Resultado</th></tr>
    </thead>
    <tbody>
        <?php if (empty($logs)): ?>
            <tr><td colspan="5" class="text-center">Sin registros de acceso</td></tr>
        <?php else: ?>
            <?php foreach ($logs as $log): ?>
                <tr>
                    <td><?php echo htmlspecialchars($log['member_name']); ?></td>
                    <td><?php echo htmlspecialchars(substr((string) $log['check_in'], 0, 16)); ?></td>
                    <td><?php echo htmlspecialchars($log['check_out'] ? substr((string) $log['check_out'], 0, 16) : '-'); ?></td>
                    <td><?php echo htmlspecialchars(Labels::METHODS[$log['method']] ?? $log['method']); ?></td>
                    <td>
                        <?php if ($log['granted']): ?>
                            <span class="badge badge-success">Permitido</span>
                        <?php else: ?>
                            <span class="badge badge-danger">Denegado</span>
                            <small><?php echo htmlspecialchars($log['deny_reason'] ?? ''); ?></small>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
