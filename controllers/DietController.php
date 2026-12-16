<?php
/**
 * Controlador del módulo Alimentación: dieta semanal (SERVIDOR)
 */

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/Diet.php';
require_once __DIR__ . '/../models/Member.php';
require_once __DIR__ . '/../config/Labels.php';

class DietController extends BaseController
{
    private $model;
    private $memberModel;

    public function __construct()
    {
        $this->model = new Diet();
        $this->memberModel = new Member();
    }

    public function index()
    {
        $plans = $this->model->getAll();
        require __DIR__ . '/../views/diets/index.php';
    }

    /** Muestra la semana completa del plan (tabla día x comida). */
    public function show()
    {
        $id = $this->toId($_GET['id'] ?? null);
        $plan = $id ? $this->model->getById($id) : false;
        if (!$plan) {
            $this->redirect('diet', 'index', ['error' => 'not_found']);
        }
        $week = $this->model->getWeek((int) $id);
        $meal = ['day_of_week' => 1, 'meal_type' => 'breakfast', 'description' => '', 'calories' => ''];
        $errors = [];
        require __DIR__ . '/../views/diets/show.php';
    }

    public function create()
    {
        $plan = ['name' => '', 'member_id' => '', 'start_date' => date('Y-m-d'), 'notes' => ''];
        $members = $this->memberModel->getAll();
        $errors = [];
        $isEdit = false;
        require __DIR__ . '/../views/diets/form.php';
    }

    public function store()
    {
        $this->requirePost();
        $plan = $this->collect($_POST);
        $errors = $this->validate($plan);
        if (empty($errors)) {
            $id = $this->model->create($plan);
            $this->redirect('diet', 'show', ['id' => $id, 'success' => 'created']);
        }
        $members = $this->memberModel->getAll();
        $isEdit = false;
        require __DIR__ . '/../views/diets/form.php';
    }

    public function edit()
    {
        $id = $this->toId($_GET['id'] ?? null);
        $plan = $id ? $this->model->getById($id) : false;
        if (!$plan) {
            $this->redirect('diet', 'index', ['error' => 'not_found']);
        }
        $members = $this->memberModel->getAll();
        $errors = [];
        $isEdit = true;
        require __DIR__ . '/../views/diets/form.php';
    }

    public function update()
    {
        $this->requirePost();
        $id = $this->toId($_POST['id'] ?? null);
        if (!$id || !$this->model->getById($id)) {
            $this->redirect('diet', 'index', ['error' => 'not_found']);
        }
        $plan = $this->collect($_POST);
        $plan['id'] = $id;
        $errors = $this->validate($plan);
        if (empty($errors)) {
            $this->model->update($id, $plan);
            $this->redirect('diet', 'show', ['id' => $id, 'success' => 'updated']);
        }
        $members = $this->memberModel->getAll();
        $isEdit = true;
        require __DIR__ . '/../views/diets/form.php';
    }

    public function delete()
    {
        $this->requirePost();
        $id = $this->toId($_POST['id'] ?? null);
        $ok = $id && $this->model->delete($id);
        $this->redirect('diet', 'index', $ok ? ['success' => 'deleted'] : ['error' => 'delete_failed']);
    }

    /** Guarda (o reemplaza) la comida de un día y franja. */
    public function saveMeal()
    {
        $this->requirePost();
        $planId = $this->toId($_POST['plan_id'] ?? null);
        $plan = $planId ? $this->model->getById($planId) : false;
        if (!$plan) {
            $this->redirect('diet', 'index', ['error' => 'not_found']);
        }
        $meal = [
            'day_of_week' => $this->text($_POST['day_of_week'] ?? ''),
            'meal_type' => $this->text($_POST['meal_type'] ?? ''),
            'description' => $this->text($_POST['description'] ?? ''),
            'calories' => $this->text($_POST['calories'] ?? ''),
        ];
        $errors = [];
        if (!isset(Labels::DAYS[(int) $meal['day_of_week']])) {
            $errors['day_of_week'] = 'Día inválido';
        }
        if (!isset(Labels::MEALS[$meal['meal_type']])) {
            $errors['meal_type'] = 'Tipo de comida inválido';
        }
        if ($meal['description'] === '' || mb_strlen($meal['description']) > 255) {
            $errors['description'] = 'La descripción es requerida (máx. 255 caracteres)';
        }
        if ($meal['calories'] !== '' && filter_var($meal['calories'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 10000]]) === false) {
            $errors['calories'] = 'Las calorías deben ser un entero entre 0 y 10000';
        }
        if (empty($errors)) {
            $meal['calories'] = $meal['calories'] === '' ? null : (int) $meal['calories'];
            $this->model->saveMeal((int) $planId, $meal);
            $this->redirect('diet', 'show', ['id' => $planId, 'success' => 'updated']);
        }
        $week = $this->model->getWeek((int) $planId);
        require __DIR__ . '/../views/diets/show.php';
    }

    public function deleteMeal()
    {
        $this->requirePost();
        $planId = $this->toId($_POST['plan_id'] ?? null);
        $mealId = $this->toId($_POST['meal_id'] ?? null);
        if (!$planId || !$mealId) {
            $this->redirect('diet', 'index', ['error' => 'not_found']);
        }
        $ok = $this->model->deleteMeal($planId, $mealId);
        $this->redirect('diet', 'show', ['id' => $planId] + ($ok ? ['success' => 'deleted'] : ['error' => 'delete_failed']));
    }

    /**
     * @param array<string, mixed> $src
     * @return array<string, mixed>
     */
    private function collect(array $src): array
    {
        return [
            'name' => $this->text($src['name'] ?? ''),
            'member_id' => $this->text($src['member_id'] ?? ''),
            'start_date' => $this->text($src['start_date'] ?? ''),
            'notes' => $this->text($src['notes'] ?? ''),
        ];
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
        if (!$this->toId($d['member_id']) || !$this->memberModel->getById((int) $d['member_id'])) {
            $errors['member_id'] = 'Debe seleccionar un miembro válido';
        }
        if (!$this->isDate($d['start_date'])) {
            $errors['start_date'] = 'Fecha de inicio inválida';
        }
        return $errors;
    }
}
