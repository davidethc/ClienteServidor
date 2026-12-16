<?php
/**
 * Vista: Productos del gimnasio
 * CLIENTE: Inventario con alerta de stock bajo
 */

require_once __DIR__ . '/../layouts/header.php';
?>

<h2>Gestión de Productos</h2>

<div class="actions">
    <a href="/index.php?controller=product&action=create" class="btn btn-primary">➕ Nuevo Producto</a>
</div>

<table class="table">
    <thead>
        <tr>
            <th>Producto</th>
            <th>Categoría</th>
            <th>Precio</th>
            <th>Stock</th>
            <th>Estado</th>
            <th>Ajustar stock</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($products)): ?>
            <tr><td colspan="7" class="text-center">No hay productos registrados</td></tr>
        <?php else: ?>
            <?php foreach ($products as $product): ?>
                <?php $low = (int) $product['stock'] <= (int) $product['min_stock']; ?>
                <tr>
                    <td><?php echo htmlspecialchars($product['name']); ?></td>
                    <td><?php echo htmlspecialchars($product['category']); ?></td>
                    <td>$<?php echo htmlspecialchars(number_format((float) $product['price'], 2)); ?></td>
                    <td>
                        <?php echo htmlspecialchars((string) $product['stock']); ?>
                        <?php if ($low): ?><span class="badge badge-danger">Stock bajo</span><?php endif; ?>
                    </td>
                    <td>
                        <?php $badge = $product['status'] === 'active' ? 'success' : 'warning'; ?>
                        <span class="badge badge-<?php echo htmlspecialchars($badge); ?>"><?php echo htmlspecialchars(Labels::STATUS[$product['status']] ?? $product['status']); ?></span>
                    </td>
                    <td>
                        <form method="POST" class="inline-form" action="/index.php?controller=product&action=adjustStock">
                            <?php echo Security::field(); ?>
                            <input type="hidden" name="id" value="<?php echo htmlspecialchars((string) $product['id']); ?>">
                            <input type="number" name="delta" value="1" min="-100000" max="100000" class="input-sm" aria-label="Unidades (negativo = salida)">
                            <button type="submit" class="btn btn-sm btn-secondary">Aplicar</button>
                        </form>
                    </td>
                    <td class="actions-cell">
                        <a href="/index.php?controller=product&action=edit&id=<?php echo htmlspecialchars((string) $product['id']); ?>" class="btn btn-sm btn-secondary">Editar</a>
                        <?php Form::postButton('product', 'delete', ['id' => $product['id']], 'Eliminar', 'btn-danger', '¿Está seguro de eliminar este producto?'); ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
