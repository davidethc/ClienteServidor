<?php
/**
 * Controlador del módulo Accesos (SERVIDOR)
 * Registra entradas y salidas y valida quién puede ingresar.
 */

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/AccessLog.php';
require_once __DIR__ . '/../models/Member.php';
require_once __DIR__ . '/../config/Labels.php';

class AccessController extends BaseController
{
    private $model;
    private $memberModel;

    public function __construct()
    {
        $this->model = new AccessLog();
        $this->memberModel = new Member();
    }

    public function index()
    {
        $logs = $this->model->getRecent();
        $inside = $this->model->getInside();
        $members = $this->memberModel->getAll();
        require __DIR__ . '/../views/access/index.php';
    }

    /** Registra una entrada (puede quedar concedida o denegada). */
    public function checkIn()
    {
        $this->requirePost();
        $memberId = $this->toId($_POST['member_id'] ?? null);
        $method = $this->text($_POST['method'] ?? 'manual');
        if (!$memberId || !isset(Labels::METHODS[$method])) {
            $this->redirect('access', 'index', ['error' => 'not_found']);
        }
        $result = $this->model->checkIn($memberId, $method);
        $map = [
            'granted' => ['success' => 'checked_in'],
            'denied' => ['error' => 'access_denied'],
            'already_inside' => ['error' => 'already_inside'],
        ];
        $this->redirect('access', 'index', $map[$result] ?? ['error' => 'not_found']);
    }

    /** Registra la salida de un miembro que está dentro. */
    public function checkOut()
    {
        $this->requirePost();
        $logId = $this->toId($_POST['id'] ?? null);
        $ok = $logId && $this->model->checkOut($logId);
        $this->redirect('access', 'index', $ok ? ['success' => 'checked_out'] : ['error' => 'not_found']);
    }
}
