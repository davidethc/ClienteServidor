<?php
/**
 * Controlador del módulo Rutinas de ejercicios (SERVIDOR)
 */

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/Routine.php';
require_once __DIR__ . '/../models/Member.php';
require_once __DIR__ . '/../config/Labels.php';

class RoutineController extends BaseController
{
    private $model;
    private $memberModel;

    public function __construct()
    {
        $this->model = new Routine();
        $this->memberModel = new Member();
    }

    public function index()
    {
        $routines = $this->model->getAll();
        require __DIR__ . '/../views/routines/index.php';
    }

    /** Detalle de la rutina con sus ejercicios por día. */
    public function show()
    {
        $id = $this->toId($_GET['id'] ?? null);
        $routine = $id ? $this->model->getById($id) : false;
        if (!$routine) {
            $this->redirect('routine', 'index', ['error' => 'not_found']);
        }
        $exercises = $this->model->getExercises((int) $id);
        $exercise = ['day_of_week' => 1, 'exercise_name' => '', 'sets' => 3, 'reps' => 10, 'rest_seconds' => 60, 'notes' => ''];
        $errors = [];
        require __DIR__ . '/../views/routines/show.php';
    }

    public function create()
    {
        $routine = ['name' => '', 'goal' => '', 'level' => 'beginner', 'member_id' => '', 'description' => ''];
        $members = $this->memberModel->getAll();
        $errors = [];
        $isEdit = false;
        require __DIR__ . '/../views/routines/form.php';
    }

    public function store()
    {
        $this->requirePost();
        $routine = $this->collect($_POST);
        $errors = $this->validate($routine);
        if (empty($errors)) {
            $id = $this->model->create($this->prepare($routine));
            $this->redirect('routine', 'show', ['id' => $id, 'success' => 'created']);
        }
        $members = $this->memberModel->getAll();
        $isEdit = false;
        require __DIR__ . '/../views/routines/form.php';
    }

    public function edit()
    {
        $id = $this->toId($_GET['id'] ?? null);
        $routine = $id ? $this->model->getById($id) : false;
        if (!$routine) {
            $this->redirect('routine', 'index', ['error' => 'not_found']);
        }
        $members = $this->memberModel->getAll();
        $errors = [];
        $isEdit = true;
        require __DIR__ . '/../views/routines/form.php';
    }

    public function update()
    {
        $this->requirePost();
        $id = $this->toId($_POST['id'] ?? null);
        if (!$id || !$this->model->getById($id)) {
            $this->redirect('routine', 'index', ['error' => 'not_found']);
        }
        $routine = $this->collect($_POST);
        $routine['id'] = $id;
        $errors = $this->validate($routine);
        if (empty($errors)) {
            $this->model->update($id, $this->prepare($routine));
            $this->redirect('routine', 'show', ['id' => $id, 'success' => 'updated']);
        }
        $members = $this->memberModel->getAll();
        $isEdit = true;
        require __DIR__ . '/../views/routines/form.php';
    }

    public function delete()
    {
        $this->requirePost();
        $id = $this->toId($_POST['id'] ?? null);
        $ok = $id && $this->model->delete($id);
        $this->redirect('routine', 'index', $ok ? ['success' => 'deleted'] : ['error' => 'delete_failed']);
    }

    /** Agrega un ejercicio a la rutina. */
    public function addExercise()
    {
        $this->requirePost();
        $routineId = $this->toId($_POST['routine_id'] ?? null);
        $routine = $routineId ? $this->model->getById($routineId) : false;
        if (!$routine) {
            $this->redirect('routine', 'index', ['error' => 'not_found']);
        }
        $exercise = [
            'day_of_week' => $this->text($_POST['day_of_week'] ?? ''),
            'exercise_name' => $this->text($_POST['exercise_name'] ?? ''),
            'sets' => $this->text($_POST['sets'] ?? ''),
            'reps' => $this->text($_POST['reps'] ?? ''),
            'rest_seconds' => $this->text($_POST['rest_seconds'] ?? ''),
            'notes' => $this->text($_POST['notes'] ?? ''),
        ];
        $errors = $this->validateExercise($exercise);
        if (empty($errors)) {
            $this->model->addExercise((int) $routineId, $exercise);
            $this->redirect('routine', 'show', ['id' => $routineId, 'success' => 'created']);
        }
        $exercises = $this->model->getExercises((int) $routineId);
        require __DIR__ . '/../views/routines/show.php';
    }

    public function deleteExercise()
    {
        $this->requirePost();
        $routineId = $this->toId($_POST['routine_id'] ?? null);
        $exerciseId = $this->toId($_POST['exercise_id'] ?? null);
        if (!$routineId || !$exerciseId) {
            $this->redirect('routine', 'index', ['error' => 'not_found']);
        }
        $ok = $this->model->deleteExercise($routineId, $exerciseId);
        $this->redirect('routine', 'show', ['id' => $routineId] + ($ok ? ['success' => 'deleted'] : ['error' => 'delete_failed']));
    }

    /**
     * @param array<string, mixed> $src
     * @return array<string, mixed>
     */
    private function collect(array $src): array
    {
        return [
            'name' => $this->text($src['name'] ?? ''),
            'goal' => $this->text($src['goal'] ?? ''),
            'level' => $this->text($src['level'] ?? 'beginner'),
            'member_id' => $this->text($src['member_id'] ?? ''),
            'description' => $this->text($src['description'] ?? ''),
        ];
    }

    /**
     * Normaliza el miembro opcional (vacío = rutina general).
     *
     * @param array<string, mixed> $d
     * @return array<string, mixed>
     */
    private function prepare(array $d): array
    {
        $d['member_id'] = $d['member_id'] === '' ? null : (int) $d['member_id'];
        return $d;
    }

    /**
     * @param array<string, mixed> $d
     * @return array<string, string>
     */
    private function validate(array $d): array
    {
        $errors = [];
        if ($d['name'] === '' || mb_strlen($d['name']) > 100) {
            $errors['name'] = 'El nombre es requerido (máx. 100 caracteres)';
        }
        if ($d['goal'] === '' || mb_strlen($d['goal']) > 100) {
            $errors['goal'] = 'El objetivo es requerido (máx. 100 caracteres)';
        }
        if (!isset(Labels::LEVELS[$d['level']])) {
            $errors['level'] = 'Nivel inválido';
        }
        if ($d['member_id'] !== '' && (!$this->toId($d['member_id']) || !$this->memberModel->getById((int) $d['member_id']))) {
            $errors['member_id'] = 'El miembro seleccionado no existe';
        }
        return $errors;
    }

    /**
     * @param array<string, mixed> $d
     * @return array<string, string>
     */
    private function validateExercise(array $d): array
    {
        $errors = [];
        if (!isset(Labels::DAYS[(int) $d['day_of_week']])) {
            $errors['day_of_week'] = 'Día inválido';
        }
        if ($d['exercise_name'] === '' || mb_strlen($d['exercise_name']) > 100) {
            $errors['exercise_name'] = 'El ejercicio es requerido (máx. 100 caracteres)';
        }
        foreach (['sets' => [1, 50], 'reps' => [1, 500], 'rest_seconds' => [0, 3600]] as $field => $range) {
            if (filter_var($d[$field], FILTER_VALIDATE_INT, ['options' => ['min_range' => $range[0], 'max_range' => $range[1]]]) === false) {
                $errors[$field] = 'Valor entre ' . $range[0] . ' y ' . $range[1];
            }
        }
        return $errors;
    }
}
