<?php
/**
 * Utilidades de seguridad del SERVIDOR
 *
 * - Sesión con cookies endurecidas (HttpOnly, SameSite).
 * - Token CSRF para toda petición POST que modifica datos.
 * - Cabeceras HTTP de seguridad enviadas al CLIENTE.
 */

class Security
{
    /**
     * Inicia la sesión de forma segura (una sola vez).
     */
    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_set_cookie_params([
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            session_start();
        }
    }

    /**
     * Envía las cabeceras de seguridad al CLIENTE.
     */
    public static function sendHeaders(): void
    {
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: same-origin');
        header("Content-Security-Policy: default-src 'self'; frame-ancestors 'none'");
    }

    /**
     * Devuelve (y crea si hace falta) el token CSRF de la sesión.
     */
    public static function token(): string
    {
        self::startSession();
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return (string) $_SESSION['csrf_token'];
    }

    /**
     * Campo oculto HTML listo para incluir en formularios POST.
     */
    public static function field(): string
    {
        return '<input type="hidden" name="csrf_token" value="'
            . htmlspecialchars(self::token(), ENT_QUOTES, 'UTF-8') . '">';
    }

    /**
     * Exige método POST y token CSRF válido (acciones que modifican datos).
     */
    public static function requirePost(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            http_response_code(405);
            die('Método no permitido');
        }
        self::verifyCsrf();
    }

    /**
     * Valida el token CSRF recibido; corta la petición si no coincide.
     */
    public static function verifyCsrf(): void
    {
        self::startSession();
        $sent = (string) ($_POST['csrf_token'] ?? '');
        $expected = (string) ($_SESSION['csrf_token'] ?? '');
        if ($expected === '' || !hash_equals($expected, $sent)) {
            http_response_code(403);
            die('Petición rechazada: token CSRF inválido');
        }
    }
}
