<?php
/**
 * Modelo base de los módulos nuevos
 *
 * Capa de acceso a datos del SERVIDOR. Todas las consultas pasan por
 * sentencias preparadas (prepared statements) para evitar inyección SQL.
 */

require_once __DIR__ . '/../config/database.php';

abstract class BaseModel
{
    /** @var PDO */
    protected $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Prepara y ejecuta una consulta parametrizada.
     *
     * @param array<string, mixed> $params
     */
    protected function run(string $sql, array $params = []): PDOStatement
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }
}
