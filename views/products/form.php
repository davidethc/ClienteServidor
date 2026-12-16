<?php
/**
 * Vista: Crear / Editar Producto
 */

require_once __DIR__ . '/../layouts/header.php';
?>

<h2><?php if ($isEdit): ?>Editar Producto<?php else: ?>Nuevo Producto<?php endif; ?></h2>

<form method="POST" class="form" action="/index.php?controller=product&action=<?php if ($isEdit): ?>update<?php else: ?>store<?php endif; ?>">
    <?php echo Security::field(); ?>
    <?php if ($isEdit): ?>
        <input type="hidden" name="id" value="<?php echo htmlspecialchars((string) $product['id']); ?>">
    <?php endif; ?>

    <?php Form::input('name', 'Nombre *', $product['name'], $errors, ['required' => true, 'maxlength' => 100]); ?>
    <?php Form::input('category', 'Categoría *', $product['category'], $errors, ['required' => true, 'maxlength' => 50]); ?>
    <?php Form::textarea('description', 'Descripción', $product['description'] ?? '', $errors); ?>
    <?php Form::input('price', 'Precio ($) *', $product['price'], $errors, ['type' => 'number', 'step' => '0.01', 'min' => 0, 'required' => true]); ?>
    <?php Form::input('stock', 'Stock *', $product['stock'], $errors, ['type' => 'number', 'min' => 0, 'required' => true]); ?>
    <?php Form::input('min_stock', 'Stock mínimo (alerta) *', $product['min_stock'], $errors, ['type' => 'number', 'min' => 0, 'required' => true]); ?>
    <?php Form::select('status', 'Estado *', Labels::STATUS, $product['status'], $errors); ?>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Guardar</button>
        <a href="/index.php?controller=product&action=index" class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
