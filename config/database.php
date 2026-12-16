<?php
/**
 * Configuración de Base de Datos
 * 
 * Este archivo maneja la conexión al servidor de base de datos PostgreSQL.
 * Demuestra la parte SERVIDOR de la arquitectura Cliente-Servidor.
 * Agregar configuraciones adicionales según sea necesario.
 */

class Database {
    private static $instance = null;
    private $connection;
    
    // Configuración de conexión - SERVIDOR
    // Nota: En macOS con Homebrew, PostgreSQL usa el usuario actual como superusuario
    // Cada valor puede sobreescribirse con variables de entorno (DB_HOST, DB_NAME,
    // DB_USER, DB_PASS, DB_PORT) para no dejar credenciales fijas en producción/CI.
    private const DEFAULT_HOST = 'localhost';
    private const DEFAULT_NAME = 'gimnasio_db';
    private const DEFAULT_USER = 'xavicrip';  // Usuario actual (cambiar si es necesario)
    private const DEFAULT_PORT = '5432';
    
    /**
     * Constructor privado para implementar patrón Singleton
     * Solo permite una conexión a la base de datos
     */
    private function __construct() {
        try {
            $host = getenv('DB_HOST') ?: self::DEFAULT_HOST;
            $port = getenv('DB_PORT') ?: self::DEFAULT_PORT;
            $name = getenv('DB_NAME') ?: self::DEFAULT_NAME;
            $user = getenv('DB_USER') ?: self::DEFAULT_USER;
            $secret = getenv('DB_PASS') ?: '';
            $dsn = "pgsql:host=" . $host . ";port=" . $port . ";dbname=" . $name;
            $this->connection = new PDO($dsn, $user, $secret, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ]);
        } catch (PDOException $e) {
            // No se expone el detalle técnico al CLIENTE (evita fuga de información)
            error_log('Error de conexión a la base de datos: ' . $e->getMessage());
            http_response_code(500);
            die('Error de conexión al servidor de base de datos');
        }
    }
    
    /**
     * Obtiene la instancia única de la conexión (Singleton)
     * 
     * @return Database Instancia de la conexión
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Obtiene la conexión PDO
     * 
     * @return PDO Conexión a la base de datos
     */
    public function getConnection() {
        return $this->connection;
    }
    
    /**
     * Previene la clonación de la instancia
     */
    private function __clone() {}
    
    /**
     * Previene la deserialización de la instancia
     */
    public function __wakeup() {
        throw new Exception("Cannot unserialize singleton");
    }
}

