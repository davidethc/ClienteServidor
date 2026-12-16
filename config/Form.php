<?php
/**
 * Ayudante de formularios HTML para las vistas (CLIENTE).
 *
 * Cada método imprime un grupo de formulario y escapa TODO con
 * htmlspecialchars, de modo que las vistas no concatenan datos sin sanear.
 */

class Form
{
    private static function esc($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }

    /**
     * @param mixed $value
     * @param array<string, string> $errors
     * @param array<string, string|int|bool> $attrs atributos HTML extra (type, min, max, step, required, maxlength)
     */
    public static function input(string $name, string $label, $value, array $errors = [], array $attrs = []): void
    {
        $type = $attrs['type'] ?? 'text';
        unset($attrs['type']);
        echo '<div class="form-group"><label for="' . self::esc($name) . '">' . self::esc($label) . '</label>';
        echo '<input type="' . self::esc($type) . '" id="' . self::esc($name) . '" name="' . self::esc($name) . '"'
            . ' value="' . self::esc($value) . '"' . self::attrs($attrs)
            . (isset($errors[$name]) ? ' class="error"' : '') . '>';
        self::error($name, $errors);
        echo '</div>';
    }

    /**
     * @param array<int|string, string> $options valor => etiqueta
     * @param mixed $selected
     * @param array<string, string> $errors
     * @param array<string, string|int|bool> $attrs
     */
    public static function select(string $name, string $label, array $options, $selected, array $errors = [], array $attrs = []): void
    {
        echo '<div class="form-group"><label for="' . self::esc($name) . '">' . self::esc($label) . '</label>';
        echo '<select id="' . self::esc($name) . '" name="' . self::esc($name) . '"' . self::attrs($attrs)
            . (isset($errors[$name]) ? ' class="error"' : '') . '>';
        foreach ($options as $value => $text) {
            echo '<option value="' . self::esc($value) . '"'
                . ((string) $value === (string) $selected ? ' selected' : '') . '>' . self::esc($text) . '</option>';
        }
        echo '</select>';
        self::error($name, $errors);
        echo '</div>';
    }

    /**
     * @param mixed $value
     * @param array<string, string> $errors
     */
    public static function textarea(string $name, string $label, $value, array $errors = [], int $rows = 3): void
    {
        echo '<div class="form-group"><label for="' . self::esc($name) . '">' . self::esc($label) . '</label>';
        echo '<textarea id="' . self::esc($name) . '" name="' . self::esc($name) . '" rows="' . $rows . '">'
            . self::esc($value) . '</textarea>';
        self::error($name, $errors);
        echo '</div>';
    }

    /**
     * Botón/enlace que envía un POST con CSRF (eliminar, liberar, etc.).
     *
     * @param array<string, scalar> $fields campos ocultos
     */
    public static function postButton(string $controller, string $action, array $fields, string $label, string $class = 'btn-secondary', string $confirm = ''): void
    {
        echo '<form method="POST" class="inline-form" action="/index.php?controller=' . self::esc($controller)
            . '&amp;action=' . self::esc($action) . '">' . Security::field();
        foreach ($fields as $name => $value) {
            echo '<input type="hidden" name="' . self::esc($name) . '" value="' . self::esc($value) . '">';
        }
        echo '<button type="submit" class="btn btn-sm ' . self::esc($class) . '"'
            . ($confirm !== '' ? ' data-confirm="' . self::esc($confirm) . '"' : '') . '>' . self::esc($label) . '</button></form>';
    }

    /**
     * @param array<string, string|int|bool> $attrs
     */
    private static function attrs(array $attrs): string
    {
        $out = '';
        foreach ($attrs as $key => $val) {
            if ($val === true) {
                $out .= ' ' . self::esc($key);
            } elseif ($val !== false) {
                $out .= ' ' . self::esc($key) . '="' . self::esc($val) . '"';
            }
        }
        return $out;
    }

    /**
     * @param array<string, string> $errors
     */
    private static function error(string $name, array $errors): void
    {
        if (isset($errors[$name])) {
            echo '<span class="error-message">' . self::esc($errors[$name]) . '</span>';
        }
    }
}
