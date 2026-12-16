<?php
/**
 * Controlador base de los módulos nuevos
 *
 * Reúne lo común de la capa CONTROLADOR (SERVIDOR): redirecciones,
 * exigir POST + CSRF y saneamiento básico de los datos del CLIENTE.
 */

require_once __DIR__ . '/../config/Security.php';

abstract class BaseController
{
    /**
     * Redirige al CLIENTE a otra acción.
     *
     * @param array<string, scalar> $params
     * @return never
     */
    protected function redirect(string $controller, string $action = 'index', array $params = []): void
    {
        $query = array_merge(['controller' => $controller, 'action' => $action], $params);
        header('Location: /index.php?' . http_build_query($query));
        exit;
    }

    /**
     * Exige método POST y token CSRF válido (acciones que modifican datos).
     */
    protected function requirePost(): void
    {
        Security::requirePost();
    }

    /**
     * Convierte un valor del CLIENTE en un ID entero positivo o null.
     *
     * @param mixed $value
     */
    protected function toId($value): ?int
    {
        $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        return $id === false ? null : (int) $id;
    }

    /**
     * Texto recortado a partir de un valor del CLIENTE.
     *
     * @param mixed $value
     */
    protected function text($value): string
    {
        return trim((string) $value);
    }

    /**
     * Valida que sea una fecha Y-m-d real.
     */
    protected function isDate(string $value): bool
    {
        $d = DateTime::createFromFormat('Y-m-d', $value);
        return $d !== false && $d->format('Y-m-d') === $value;
    }
}
