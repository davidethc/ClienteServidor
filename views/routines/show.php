<?php
/**
 * Vista: Detalle de rutina con ejercicios agrupados por día
 */

require_once __DIR__ . '/../layouts/header.php';

$byDay = [];
foreach ($exercises as $item) {
    $byDay[(int) $item['day_of_week']][] = $item;
}
?>

<h2><?php echo htmlspecialchars($routine['name']); ?></h2>
<p>
    <strong>Objetivo:</strong> <?php echo htmlspecialchars($routine['goal']); ?> ·
    <strong>Nivel:</strong> <?php echo htmlspecialchars(Labels::LEVELS[$routine['level']] ?? $routine['level']); ?> ·
    <strong>Miembro:</strong> <?php echo htmlspecialchars($routine['member_name'] ?? 'General'); ?>
</p>
<?php if (!empty($routine['description'])): ?>
    <p><?php echo htmlspecialchars($routine['description']); ?></p>
<?php endif; ?>

<?php if (empty($byDay)): ?>
    <p class="text-center">Esta rutina aún no tiene ejercicios.</p>
<?php else: ?>
    <?php foreach (Labels::DAYS as $dayNumber => $dayName): ?>
        <?php if (!empty($byDay[$dayNumber])): ?>
            <h3><?php echo htmlspecialchars($dayName); ?></h3>
            <table class="table">
                <thead>
                    <tr><th>Ejercicio</th><th>Series</th><th>Repeticiones</th><th>Descanso</th><th>Notas</th><th></th></tr>
                </thead>
                <tbody>
                    <?php foreach ($byDay[$dayNumber] as $item): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($item['exercise_name']); ?></td>
                            <td><?php echo htmlspecialchars((string) $item['sets']); ?></td>
                            <td><?php echo htmlspecialchars((string) $item['reps']); ?></td>
                            <td><?php echo htmlspecialchars((string) $item['rest_seconds']); ?> s</td>
                            <td><?php echo htmlspecialchars($item['notes'] ?? '-'); ?></td>
                            <td class="actions-cell">
                                <?php Form::postButton('routine', 'deleteExercise', ['routine_id' => $routine['id'], 'exercise_id' => $item['id']], 'Quitar', 'btn-danger', '¿Quitar este ejercicio?'); ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    <?php endforeach; ?>
<?php endif; ?>

<h3>Agregar ejercicio</h3>
<form method="POST" class="form" action="/index.php?controller=routine&action=addExercise">
    <?php echo Security::field(); ?>
    <input type="hidden" name="routine_id" value="<?php echo htmlspecialchars((string) $routine['id']); ?>">
    <?php Form::select('day_of_week', 'Día *', Labels::DAYS, $exercise['day_of_week'], $errors); ?>
    <?php Form::input('exercise_name', 'Ejercicio *', $exercise['exercise_name'], $errors, ['required' => true, 'maxlength' => 100]); ?>
    <?php Form::input('sets', 'Series *', $exercise['sets'], $errors, ['type' => 'number', 'min' => 1, 'max' => 50, 'required' => true]); ?>
    <?php Form::input('reps', 'Repeticiones *', $exercise['reps'], $errors, ['type' => 'number', 'min' => 1, 'max' => 500, 'required' => true]); ?>
    <?php Form::input('rest_seconds', 'Descanso (segundos) *', $exercise['rest_seconds'], $errors, ['type' => 'number', 'min' => 0, 'max' => 3600, 'required' => true]); ?>
    <?php Form::textarea('notes', 'Notas', $exercise['notes'], $errors, 2); ?>
    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Agregar ejercicio</button>
        <a href="/index.php?controller=routine&action=index" class="btn btn-secondary">Volver</a>
    </div>
</form>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
