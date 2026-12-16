<?php
/**
 * Modelo de Alimentación: planes de dieta semanal y sus comidas (SERVIDOR)
 */

require_once __DIR__ . '/BaseModel.php';

class Diet extends BaseModel
{
    /** @return array<int, array<string, mixed>> */
    public function getAll(): array
    {
        return $this->run(
            'SELECT d.*, m.name AS member_name,
                    (SELECT COALESCE(SUM(calories), 0) FROM diet_meals x WHERE x.plan_id = d.id) AS week_calories
             FROM diet_plans d JOIN members m ON m.id = d.member_id
             ORDER BY d.created_at DESC'
        )->fetchAll();
    }

    /** @return array<string, mixed>|false */
    public function getById(int $id)
    {
        return $this->run(
            'SELECT d.*, m.name AS member_name FROM diet_plans d
             JOIN members m ON m.id = d.member_id WHERE d.id = :id',
            ['id' => $id]
        )->fetch();
    }

    /** @param array<string, mixed> $d */
    public function create(array $d): int
    {
        $stmt = $this->run(
            'INSERT INTO diet_plans (name, member_id, start_date, notes)
             VALUES (:name, :member, :start, :notes) RETURNING id',
            ['name' => $d['name'], 'member' => $d['member_id'], 'start' => $d['start_date'], 'notes' => $d['notes'] ?: null]
        );
        return (int) $stmt->fetchColumn();
    }

    /** @param array<string, mixed> $d */
    public function update(int $id, array $d): bool
    {
        $this->run(
            'UPDATE diet_plans SET name = :name, member_id = :member, start_date = :start, notes = :notes WHERE id = :id',
            ['id' => $id, 'name' => $d['name'], 'member' => $d['member_id'], 'start' => $d['start_date'], 'notes' => $d['notes'] ?: null]
        );
        return true;
    }

    public function delete(int $id): bool
    {
        return $this->run('DELETE FROM diet_plans WHERE id = :id', ['id' => $id])->rowCount() > 0;
    }

    /**
     * Comidas del plan indexadas [día][tipo de comida] para dibujar la semana.
     *
     * @return array<int, array<string, array<string, mixed>>>
     */
    public function getWeek(int $planId): array
    {
        $rows = $this->run('SELECT * FROM diet_meals WHERE plan_id = :p', ['p' => $planId])->fetchAll();
        $week = [];
        foreach ($rows as $row) {
            $week[(int) $row['day_of_week']][(string) $row['meal_type']] = $row;
        }
        return $week;
    }

    /**
     * Guarda una comida; si ya existe esa franja (día + tipo) la reemplaza.
     *
     * @param array<string, mixed> $d
     */
    public function saveMeal(int $planId, array $d): void
    {
        $this->run(
            'INSERT INTO diet_meals (plan_id, day_of_week, meal_type, description, calories)
             VALUES (:p, :day, :type, :desc, :cal)
             ON CONFLICT (plan_id, day_of_week, meal_type)
             DO UPDATE SET description = EXCLUDED.description, calories = EXCLUDED.calories',
            ['p' => $planId, 'day' => $d['day_of_week'], 'type' => $d['meal_type'], 'desc' => $d['description'], 'cal' => $d['calories']]
        );
    }

    public function deleteMeal(int $planId, int $mealId): bool
    {
        return $this->run(
            'DELETE FROM diet_meals WHERE id = :m AND plan_id = :p',
            ['m' => $mealId, 'p' => $planId]
        )->rowCount() > 0;
    }
}
