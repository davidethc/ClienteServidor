<?php
/**
 * Modelo de Productos del gimnasio e inventario (SERVIDOR)
 */

require_once __DIR__ . '/BaseModel.php';

class Product extends BaseModel
{
    /** @return array<int, array<string, mixed>> */
    public function getAll(): array
    {
        return $this->run('SELECT * FROM products ORDER BY category, name')->fetchAll();
    }

    /** @return array<string, mixed>|false */
    public function getById(int $id)
    {
        return $this->run('SELECT * FROM products WHERE id = :id', ['id' => $id])->fetch();
    }

    /** @param array<string, mixed> $d */
    public function create(array $d): int
    {
        $stmt = $this->run(
            'INSERT INTO products (name, category, description, price, stock, min_stock, status)
             VALUES (:name, :category, :description, :price, :stock, :min, :status) RETURNING id',
            [
                'name' => $d['name'], 'category' => $d['category'], 'description' => $d['description'] ?: null,
                'price' => $d['price'], 'stock' => $d['stock'], 'min' => $d['min_stock'], 'status' => $d['status'],
            ]
        );
        return (int) $stmt->fetchColumn();
    }

    /** @param array<string, mixed> $d */
    public function update(int $id, array $d): bool
    {
        $this->run(
            'UPDATE products SET name = :name, category = :category, description = :description,
                    price = :price, stock = :stock, min_stock = :min, status = :status WHERE id = :id',
            [
                'id' => $id, 'name' => $d['name'], 'category' => $d['category'],
                'description' => $d['description'] ?: null, 'price' => $d['price'],
                'stock' => $d['stock'], 'min' => $d['min_stock'], 'status' => $d['status'],
            ]
        );
        return true;
    }

    public function delete(int $id): bool
    {
        return $this->run('DELETE FROM products WHERE id = :id', ['id' => $id])->rowCount() > 0;
    }

    public function nameExists(string $name, ?int $excludeId = null): bool
    {
        $stmt = $this->run(
            'SELECT COUNT(*) FROM products WHERE LOWER(name) = LOWER(:name) AND id <> :id',
            ['name' => $name, 'id' => $excludeId ?? 0]
        );
        return $stmt->fetchColumn() > 0;
    }

    /**
     * Ajusta el stock sumando o restando unidades. Nunca deja stock negativo.
     */
    public function adjustStock(int $id, int $delta): bool
    {
        return $this->run(
            'UPDATE products SET stock = stock + :d WHERE id = :id AND stock + :d2 >= 0',
            ['d' => $delta, 'd2' => $delta, 'id' => $id]
        )->rowCount() > 0;
    }
}
