<?php
/**
 * Modelo de Rutinas de ejercicios y sus ejercicios (SERVIDOR)
 */

require_once __DIR__ . '/BaseModel.php';

class Routine extends BaseModel
{
    /** @return array<int, array<string, mixed>> */
    public function getAll(): array
    {
        return $this->run(
            'SELECT r.*, m.name AS member_name,
                    (SELECT COUNT(*) FROM routine_exercises e WHERE e.routine_id = r.id) AS exercise_count
             FROM routines r LEFT JOIN members m ON m.id = r.member_id
             ORDER BY r.created_at DESC'
        )->fetchAll();
    }

    /** @return array<string, mixed>|false */
    public function getById(int $id)
    {
        return $this->run(
            'SELECT r.*, m.name AS member_name FROM routines r
             LEFT JOIN members m ON m.id = r.member_id WHERE r.id = :id',
            ['id' => $id]
        )->fetch();
    }

    /** @param array<string, mixed> $d */
    public function create(array $d): int
    {
        $stmt = $this->run(
            'INSERT INTO routines (name, goal, level, member_id, description)
             VALUES (:name, :goal, :level, :member, :description) RETURNING id',
            [
                'name' => $d['name'], 'goal' => $d['goal'], 'level' => $d['level'],
                'member' => $d['member_id'], 'description' => $d['description'] ?: null,
            ]
        );
        return (int) $stmt->fetchColumn();
    }

    /** @param array<string, mixed> $d */
    public function update(int $id, array $d): bool
    {
        $this->run(
            'UPDATE routines SET name = :name, goal = :goal, level = :level,
                    member_id = :member, description = :description WHERE id = :id',
            [
                'id' => $id, 'name' => $d['name'], 'goal' => $d['goal'], 'level' => $d['level'],
                'member' => $d['member_id'], 'description' => $d['description'] ?: null,
            ]
        );
        return true;
    }

    public function delete(int $id): bool
    {
        return $this->run('DELETE FROM routines WHERE id = :id', ['id' => $id])->rowCount() > 0;
    }

    /** @return array<int, array<string, mixed>> */
    public function getExercises(int $routineId): array
    {
        return $this->run(
            'SELECT * FROM routine_exercises WHERE routine_id = :r ORDER BY day_of_week, id',
            ['r' => $routineId]
        )->fetchAll();
    }

    /** @param array<string, mixed> $d */
    public function addExercise(int $routineId, array $d): int
    {
        $stmt = $this->run(
            'INSERT INTO routine_exercises (routine_id, day_of_week, exercise_name, sets, reps, rest_seconds, notes)
             VALUES (:r, :day, :name, :sets, :reps, :rest, :notes) RETURNING id',
            [
                'r' => $routineId, 'day' => $d['day_of_week'], 'name' => $d['exercise_name'],
                'sets' => $d['sets'], 'reps' => $d['reps'], 'rest' => $d['rest_seconds'],
                'notes' => $d['notes'] ?: null,
            ]
        );
        return (int) $stmt->fetchColumn();
    }

    public function deleteExercise(int $routineId, int $exerciseId): bool
    {
        return $this->run(
            'DELETE FROM routine_exercises WHERE id = :e AND routine_id = :r',
            ['e' => $exerciseId, 'r' => $routineId]
        )->rowCount() > 0;
    }
}
