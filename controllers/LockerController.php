<?php
/**
 * Controlador del módulo Casilleros (SERVIDOR)
 */

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/Locker.php';
require_once __DIR__ . '/../models/Member.php';
require_once __DIR__ . '/../config/Labels.php';

class LockerController extends BaseController
{
    private $model;
    private $memberModel;

    public function __construct()
    {
        $this->model = new Locker();
        $this->memberModel = new Member();
    }

    public function index()
    {
        $lockers = $this->model->getAll();
        $members = $this->memberModel->getAll();
        require __DIR__ . '/../views/lockers/index.php';
    }

    public function create()
    {
        $locker = ['number' => '', 'location' => '', 'status' => 'active'];
        $errors = [];
        $isEdit = false;
        require __DIR__ . '/../views/lockers/form.php';
    }

    public function store()
    {
        $this->requirePost();
        $locker = $this->collect($_POST);
        $errors = $this->validate($locker, null);
        if (empty($errors)) {
            $this->model->create($locker);
            $this->redirect('locker', 'index', ['success' => 'created']);
        }
        $isEdit = false;
        require __DIR__ . '/../views/lockers/form.php';
    }

    public function edit()
    {
        $id = $this->toId($_GET['id'] ?? null);
        $locker = $id ? $this->model->getById($id) : false;
        if (!$locker) {
            $this->redirect('locker', 'index', ['error' => 'not_found']);
        }
        $errors = [];
        $isEdit = true;
        require __DIR__ . '/../views/lockers/form.php';
    }

    public function update()
    {
        $this->requirePost();
        $id = $this->toId($_POST['id'] ?? null);
        if (!$id || !$this->model->getById($id)) {
            $this->redirect('locker', 'index', ['error' => 'not_found']);
        }
        $locker = $this->collect($_POST);
        $locker['id'] = $id;
        $errors = $this->validate($locker, $id);
        if (empty($errors)) {
            $this->model->update($id, $locker);
            $this->redirect('locker', 'index', ['success' => 'updated']);
        }
        $isEdit = true;
        require __DIR__ . '/../views/lockers/form.php';
    }

    public function delete()
    {
        $this->requirePost();
        $id = $this->toId($_POST['id'] ?? null);
        // Un casillero ocupado no se elimina: primero hay que liberarlo
        $ok = $id && $this->model->delete($id);
        $this->redirect('locker', 'index', $ok ? ['success' => 'deleted'] : ['error' => 'delete_failed']);
    }

    /** Asigna un casillero libre a un miembro. */
    public function assign()
    {
        $this->requirePost();
        $id = $this->toId($_POST['id'] ?? null);
        $memberId = $this->toId($_POST['member_id'] ?? null);
        if (!$id || !$memberId || !$this->memberModel->getById($memberId)) {
            $this->redirect('locker', 'index', ['error' => 'not_found']);
        }
        if ($this->model->memberHasLocker($memberId)) {
            $this->redirect('locker', 'index', ['error' => 'member_has_locker']);
        }
        $ok = $this->model->assign($id, $memberId);
        $this->redirect('locker', 'index', $ok ? ['success' => 'assigned'] : ['error' => 'locker_unavailable']);
    }

    /** Libera un casillero ocupado. */
    public function release()
    {
        $this->requirePost();
        $id = $this->toId($_POST['id'] ?? null);
        $ok = $id && $this->model->release($id);
        $this->redirect('locker', 'index', $ok ? ['success' => 'released'] : ['error' => 'not_found']);
    }

    /**
     * @param array<string, mixed> $src
     * @return array<string, mixed>
     */
    private function collect(array $src): array
    {
        return [
            'number' => $this->text($src['number'] ?? ''),
            'location' => $this->text($src['location'] ?? ''),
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
        if (!preg_match('/^[A-Za-z0-9-]{1,10}$/', $d['number'])) {
            $errors['number'] = 'El número admite letras, dígitos y guion (máx. 10)';
        } elseif ($this->model->numberExists($d['number'], $excludeId)) {
            $errors['number'] = 'Ya existe un casillero con ese número';
        }
        if ($d['location'] === '' || mb_strlen($d['location']) > 50) {
            $errors['location'] = 'La ubicación es requerida (máx. 50 caracteres)';
        }
        if (!isset(Labels::LOCKER_STATUS[$d['status']])) {
            $errors['status'] = 'Estado inválido';
        }
        return $errors;
    }
}
