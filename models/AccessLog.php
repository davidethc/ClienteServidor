<?php
/**
 * Modelo de Accesos: control de entrada y salida al gimnasio (SERVIDOR)
 *
 * Regla de negocio: solo ingresa un miembro con estado "active" y con una
 * membresía vigente (último pago + duración >= hoy). Los intentos denegados
 * también se registran para auditoría.
 */

require_once __DIR__ . '/BaseModel.php';

class AccessLog extends BaseModel
{
    /** @return array<int, array<string, mixed>> */
    public function getRecent(int $limit = 100): array
    {
        $stmt = $this->db->prepare(
            'SELECT a.*, m.name AS member_name FROM access_logs a
             JOIN members m ON m.id = a.member_id
             ORDER BY a.check_in DESC LIMIT :lim'
        );
        $stmt->bindValue('lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** @return array<int, array<string, mixed>> Miembros dentro del gimnasio ahora */
    public function getInside(): array
    {
        return $this->run(
            'SELECT a.id, a.check_in, m.name AS member_name FROM access_logs a
             JOIN members m ON m.id = a.member_id
             WHERE a.check_out IS NULL AND a.granted ORDER BY a.check_in'
        )->fetchAll();
    }

    public function isInside(int $memberId): bool
    {
        return $this->run(
            'SELECT COUNT(*) FROM access_logs WHERE member_id = :m AND check_out IS NULL AND granted',
            ['m' => $memberId]
        )->fetchColumn() > 0;
    }

    public function hasValidMembership(int $memberId): bool
    {
        $stmt = $this->run(
            'SELECT COUNT(*) FROM payments p
             JOIN membership_types t ON t.id = p.membership_type_id
             WHERE p.member_id = :m AND p.payment_date + t.duration_days >= CURRENT_DATE',
            ['m' => $memberId]
        );
        return $stmt->fetchColumn() > 0;
    }

    /**
     * Intenta registrar una entrada.
     *
     * @return string 'granted' o el motivo de denegación
     */
    public function checkIn(int $memberId, string $method): string
    {
        $member = $this->run('SELECT status FROM members WHERE id = :m', ['m' => $memberId])->fetch();
        $reason = null;
        if (!$member) {
            return 'not_found';
        }
        if ($member['status'] !== 'active') {
            $reason = 'Miembro ' . $member['status'];
        } elseif (!$this->hasValidMembership($memberId)) {
            $reason = 'Sin membresía vigente';
        } elseif ($this->isInside($memberId)) {
            return 'already_inside';
        }

        try {
            $this->run(
                'INSERT INTO access_logs (member_id, method, granted, deny_reason)
                 VALUES (:m, :method, :granted, :reason)',
                ['m' => $memberId, 'method' => $method, 'granted' => $reason === null ? 'true' : 'false', 'reason' => $reason]
            );
        } catch (PDOException $e) {
            // Índice único: otra petición ya abrió la entrada
            return 'already_inside';
        }
        return $reason === null ? 'granted' : 'denied';
    }

    public function checkOut(int $logId): bool
    {
        return $this->run(
            'UPDATE access_logs SET check_out = CURRENT_TIMESTAMP
             WHERE id = :id AND check_out IS NULL AND granted',
            ['id' => $logId]
        )->rowCount() > 0;
    }
}
