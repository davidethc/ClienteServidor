<?php
/**
 * Controlador del módulo Productos del gimnasio (SERVIDOR)
 */

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/Product.php';
require_once __DIR__ . '/../config/Labels.php';

class ProductController extends BaseController
{
    private $model;

    public function __construct()
    {
        $this->model = new Product();
    }

    public function index()
    {
        $products = $this->model->getAll();
        require __DIR__ . '/../views/products/index.php';
    }

    public function create()
    {
        $product = [
            'name' => '', 'category' => '', 'description' => '', 'price' => '',
            'stock' => 0, 'min_stock' => 5, 'status' => 'active',
        ];
        $errors = [];
        $isEdit = false;
        require __DIR__ . '/../views/products/form.php';
    }

    public function store()
    {
        $this->requirePost();
        $product = $this->collect($_POST);
        $errors = $this->validate($product, null);
        if (empty($errors)) {
            $this->model->create($product);
            $this->redirect('product', 'index', ['success' => 'created']);
        }
        $isEdit = false;
        require __DIR__ . '/../views/products/form.php';
    }

    public function edit()
    {
        $id = $this->toId($_GET['id'] ?? null);
        $product = $id ? $this->model->getById($id) : false;
        if (!$product) {
            $this->redirect('product', 'index', ['error' => 'not_found']);
        }
        $errors = [];
        $isEdit = true;
        require __DIR__ . '/../views/products/form.php';
    }

    public function update()
    {
        $this->requirePost();
        $id = $this->toId($_POST['id'] ?? null);
        if (!$id || !$this->model->getById($id)) {
            $this->redirect('product', 'index', ['error' => 'not_found']);
        }
        $product = $this->collect($_POST);
        $product['id'] = $id;
        $errors = $this->validate($product, $id);
        if (empty($errors)) {
            $this->model->update($id, $product);
            $this->redirect('product', 'index', ['success' => 'updated']);
        }
        $isEdit = true;
        require __DIR__ . '/../views/products/form.php';
    }

    public function delete()
    {
        $this->requirePost();
        $id = $this->toId($_POST['id'] ?? null);
        $ok = $id && $this->model->delete($id);
        $this->redirect('product', 'index', $ok ? ['success' => 'deleted'] : ['error' => 'delete_failed']);
    }

    /** Suma o resta unidades al stock (ingreso de mercadería / venta). */
    public function adjustStock()
    {
        $this->requirePost();
        $id = $this->toId($_POST['id'] ?? null);
        $delta = filter_var($_POST['delta'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => -100000, 'max_range' => 100000]]);
        if (!$id || $delta === false || $delta === 0) {
            $this->redirect('product', 'index', ['error' => 'invalid_stock']);
        }
        $ok = $this->model->adjustStock($id, (int) $delta);
        $this->redirect('product', 'index', $ok ? ['success' => 'stock_updated'] : ['error' => 'insufficient_stock']);
    }

    /**
     * @param array<string, mixed> $src
     * @return array<string, mixed>
     */
    private function collect(array $src): array
    {
        return [
            'name' => $this->text($src['name'] ?? ''),
            'category' => $this->text($src['category'] ?? ''),
            'description' => $this->text($src['description'] ?? ''),
            'price' => $this->text($src['price'] ?? ''),
            'stock' => $this->text($src['stock'] ?? ''),
            'min_stock' => $this->text($src['min_stock'] ?? ''),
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
            $errors['name'] = 'Ya existe un producto con ese nombre';
        }
        if ($d['category'] === '' || mb_strlen($d['category']) > 50) {
            $errors['category'] = 'La categoría es requerida (máx. 50 caracteres)';
        }
        if (!is_numeric($d['price']) || $d['price'] < 0 || $d['price'] > 99999999) {
            $errors['price'] = 'El precio debe ser un número mayor o igual a 0';
        }
        foreach (['stock' => 'El stock', 'min_stock' => 'El stock mínimo'] as $field => $label) {
            if (filter_var($d[$field], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 1000000]]) === false) {
                $errors[$field] = $label . ' debe ser un entero mayor o igual a 0';
            }
        }
        if (!isset(Labels::STATUS[$d['status']])) {
            $errors['status'] = 'Estado inválido';
        }
        return $errors;
    }
}
