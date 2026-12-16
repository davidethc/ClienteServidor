<?php
/**
 * Controlador del módulo Servicios (SERVIDOR)
 */

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/Service.php';
require_once __DIR__ . '/../config/Labels.php';

class ServiceController extends BaseController
{
    private $model;

    public function __construct()
    {
        $this->model = new Service();
    }

    public function index()
    {
        $services = $this->model->getAll();
        require __DIR__ . '/../views/services/index.php';
    }

    public function create()
    {
        $service = ['name' => '', 'description' => '', 'price' => '', 'duration_minutes' => 60, 'status' => 'active'];
        $errors = [];
        $isEdit = false;
        require __DIR__ . '/../views/services/form.php';
    }

    public function store()
    {
        $this->requirePost();
        $service = $this->collect($_POST);
        $errors = $this->validate($service, null);
        if (empty($errors)) {
            $this->model->create($service);
            $this->redirect('service', 'index', ['success' => 'created']);
        }
        $isEdit = false;
        require __DIR__ . '/../views/services/form.php';
    }

    public function edit()
    {
        $id = $this->toId($_GET['id'] ?? null);
        $service = $id ? $this->model->getById($id) : false;
        if (!$service) {
            $this->redirect('service', 'index', ['error' => 'not_found']);
        }
        $errors = [];
        $isEdit = true;
        require __DIR__ . '/../views/services/form.php';
    }

    public function update()
    {
        $this->requirePost();
        $id = $this->toId($_POST['id'] ?? null);
        if (!$id || !$this->model->getById($id)) {
            $this->redirect('service', 'index', ['error' => 'not_found']);
        }
        $service = $this->collect($_POST);
        $service['id'] = $id;
        $errors = $this->validate($service, $id);
        if (empty($errors)) {
            $this->model->update($id, $service);
            $this->redirect('service', 'index', ['success' => 'updated']);
        }
        $isEdit = true;
        require __DIR__ . '/../views/services/form.php';
    }

    public function delete()
    {
        $this->requirePost();
        $id = $this->toId($_POST['id'] ?? null);
        $ok = $id && $this->model->delete($id);
        $this->redirect('service', 'index', $ok ? ['success' => 'deleted'] : ['error' => 'delete_failed']);
    }

    /**
     * @param array<string, mixed> $src
     * @return array<string, mixed>
     */
    private function collect(array $src): array
    {
        return [
            'name' => $this->text($src['name'] ?? ''),
            'description' => $this->text($src['description'] ?? ''),
            'price' => $this->text($src['price'] ?? ''),
            'duration_minutes' => $this->text($src['duration_minutes'] ?? ''),
            'status' => $this->text($src['status'] ?? 'active'),
        ];
    }

    /**
     * @param array<string, mixed> $d
     * @return array<string, string>
     */
    private function validate(array $d, ?int $excludeId): array
    {
        $errors = [];
        if ($d['name'] === '' || mb_strlen($d['name']) > 100) {
            $errors['name'] = 'El nombre es requerido (máx. 100 caracteres)';
        } elseif ($this->model->nameExists($d['name'], $excludeId)) {
            $errors['name'] = 'Ya existe un servicio con ese nombre';
        }
        if (!is_numeric($d['price']) || $d['price'] < 0 || $d['price'] > 99999999) {
            $errors['price'] = 'El precio debe ser un número mayor o igual a 0';
        }
        if (filter_var($d['duration_minutes'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 1440]]) === false) {
            $errors['duration_minutes'] = 'La duración debe ser un entero entre 1 y 1440 minutos';
        }
        if (!isset(Labels::STATUS[$d['status']])) {
            $errors['status'] = 'Estado inválido';
        }
        return $errors;
    }
}
