<?php
/**
 * Modelo de Servicios del gimnasio (SERVIDOR)
 */

require_once __DIR__ . '/BaseModel.php';

class Service extends BaseModel
{
    /** @return array<int, array<string, mixed>> */
    public function getAll(): array
    {
        return $this->run('SELECT * FROM services ORDER BY name')->fetchAll();
    }

    /** @return array<string, mixed>|false */
    public function getById(int $id)
    {
        return $this->run('SELECT * FROM services WHERE id = :id', ['id' => $id])->fetch();
    }

    /** @param array<string, mixed> $d */
    public function create(array $d): int
    {
        $stmt = $this->run(
            'INSERT INTO services (name, description, price, duration_minutes, status)
             VALUES (:name, :description, :price, :duration, :status) RETURNING id',
            [
                'name' => $d['name'], 'description' => $d['description'] ?: null,
                'price' => $d['price'], 'duration' => $d['duration_minutes'], 'status' => $d['status'],
            ]
        );
        return (int) $stmt->fetchColumn();
    }

    /** @param array<string, mixed> $d */
    public function update(int $id, array $d): bool
    {
        $this->run(
            'UPDATE services SET name = :name, description = :description, price = :price,
                    duration_minutes = :duration, status = :status WHERE id = :id',
            [
                'id' => $id, 'name' => $d['name'], 'description' => $d['description'] ?: null,
                'price' => $d['price'], 'duration' => $d['duration_minutes'], 'status' => $d['status'],
            ]
        );
        return true;
    }

    public function delete(int $id): bool
    {
        return $this->run('DELETE FROM services WHERE id = :id', ['id' => $id])->rowCount() > 0;
    }

    public function nameExists(string $name, ?int $excludeId = null): bool
    {
        $stmt = $this->run(
            'SELECT COUNT(*) FROM services WHERE LOWER(name) = LOWER(:name) AND id <> :id',
            ['name' => $name, 'id' => $excludeId ?? 0]
        );
        return $stmt->fetchColumn() > 0;
    }
}
