<?php
/**
 * Vista: Dieta semanal (tabla día x comida)
 */

require_once __DIR__ . '/../layouts/header.php';
?>

<h2><?php echo htmlspecialchars($plan['name']); ?></h2>
<p>
    <strong>Miembro:</strong> <?php echo htmlspecialchars($plan['member_name']); ?> ·
    <strong>Inicio:</strong> <?php echo htmlspecialchars($plan['start_date']); ?>
</p>
<?php if (!empty($plan['notes'])): ?>
    <p><?php echo htmlspecialchars($plan['notes']); ?></p>
<?php endif; ?>

<div class="table-scroll">
<table class="table diet-table">
    <thead>
        <tr>
            <th>Día</th>
            <?php foreach (Labels::MEALS as $mealName): ?>
                <th><?php echo htmlspecialchars($mealName); ?></th>
            <?php endforeach; ?>
            <th>Total</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach (Labels::DAYS as $dayNumber => $dayName): ?>
            <?php $total = 0; ?>
            <tr>
                <th><?php echo htmlspecialchars($dayName); ?></th>
                <?php foreach (Labels::MEALS as $type => $mealName): ?>
                    <td>
                        <?php if (isset($week[$dayNumber][$type])): ?>
                            <?php $cell = $week[$dayNumber][$type]; $total += (int) $cell['calories']; ?>
                            <?php echo htmlspecialchars($cell['description']); ?>
                            <?php if ($cell['calories'] !== null): ?>
                                <small>(<?php echo htmlspecialchars((string) $cell['calories']); ?> kcal)</small>
                            <?php endif; ?>
                            <?php Form::postButton('diet', 'deleteMeal', ['plan_id' => $plan['id'], 'meal_id' => $cell['id']], '✕', 'btn-danger', '¿Quitar esta comida?'); ?>
                        <?php else: ?>
                            <span class="muted">-</span>
                        <?php endif; ?>
                    </td>
                <?php endforeach; ?>
                <td><strong><?php echo htmlspecialchars((string) $total); ?> kcal</strong></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
</div>

<h3>Agregar / reemplazar comida</h3>
<form method="POST" class="form" action="/index.php?controller=diet&action=saveMeal">
    <?php echo Security::field(); ?>
    <input type="hidden" name="plan_id" value="<?php echo htmlspecialchars((string) $plan['id']); ?>">
    <?php Form::select('day_of_week', 'Día *', Labels::DAYS, $meal['day_of_week'], $errors); ?>
    <?php Form::select('meal_type', 'Comida *', Labels::MEALS, $meal['meal_type'], $errors); ?>
    <?php Form::input('description', 'Descripción *', $meal['description'], $errors, ['required' => true, 'maxlength' => 255]); ?>
    <?php Form::input('calories', 'Calorías (kcal)', $meal['calories'], $errors, ['type' => 'number', 'min' => 0, 'max' => 10000]); ?>
    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Guardar comida</button>
        <a href="/index.php?controller=diet&action=index" class="btn btn-secondary">Volver</a>
    </div>
</form>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
