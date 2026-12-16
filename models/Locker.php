<?php
/**
 * Modelo de Casilleros (SERVIDOR)
 * Un casillero está ocupado cuando member_id no es nulo.
 */

require_once __DIR__ . '/BaseModel.php';

class Locker extends BaseModel
{
    /** @return array<int, array<string, mixed>> */
    public function getAll(): array
    {
        return $this->run(
            'SELECT l.*, m.name AS member_name
             FROM lockers l LEFT JOIN members m ON m.id = l.member_id
             ORDER BY l.number'
        )->fetchAll();
    }

    /** @return array<string, mixed>|false */
    public function getById(int $id)
    {
        return $this->run('SELECT * FROM lockers WHERE id = :id', ['id' => $id])->fetch();
    }

    /** @param array<string, mixed> $d */
    public function create(array $d): int
    {
        $stmt = $this->run(
            'INSERT INTO lockers (number, location, status) VALUES (:number, :location, :status) RETURNING id',
            ['number' => $d['number'], 'location' => $d['location'], 'status' => $d['status']]
        );
        return (int) $stmt->fetchColumn();
    }

    /** @param array<string, mixed> $d */
    public function update(int $id, array $d): bool
    {
        $this->run(
            'UPDATE lockers SET number = :number, location = :location, status = :status WHERE id = :id',
            ['id' => $id, 'number' => $d['number'], 'location' => $d['location'], 'status' => $d['status']]
        );
        return true;
    }

    public function delete(int $id): bool
    {
        return $this->run('DELETE FROM lockers WHERE id = :id AND member_id IS NULL', ['id' => $id])->rowCount() > 0;
    }

    public function numberExists(string $number, ?int $excludeId = null): bool
    {
        $stmt = $this->run(
            'SELECT COUNT(*) FROM lockers WHERE LOWER(number) = LOWER(:n) AND id <> :id',
            ['n' => $number, 'id' => $excludeId ?? 0]
        );
        return $stmt->fetchColumn() > 0;
    }

    /**
     * Asigna el casillero a un miembro. La condición en el UPDATE evita
     * asignar uno ocupado o en mantenimiento aunque dos peticiones lleguen a la vez.
     */
    public function assign(int $id, int $memberId): bool
    {
        try {
            $stmt = $this->run(
                "UPDATE lockers SET member_id = :m, assigned_at = CURRENT_TIMESTAMP
                 WHERE id = :id AND member_id IS NULL AND status = 'active'",
                ['m' => $memberId, 'id' => $id]
            );
        } catch (PDOException $e) {
            // Violación del índice único: el miembro ya tiene otro casillero
            return false;
        }
        return $stmt->rowCount() > 0;
    }

    public function release(int $id): bool
    {
        return $this->run(
            'UPDATE lockers SET member_id = NULL, assigned_at = NULL WHERE id = :id',
            ['id' => $id]
        )->rowCount() > 0;
    }

    public function memberHasLocker(int $memberId): bool
    {
        return $this->run('SELECT COUNT(*) FROM lockers WHERE member_id = :m', ['m' => $memberId])->fetchColumn() > 0;
    }
}
