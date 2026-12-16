<?php
/**
 * Etiquetas en español compartidas por controladores y vistas.
 */

class Labels
{
    public const DAYS = [
        1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves',
        5 => 'Viernes', 6 => 'Sábado', 7 => 'Domingo',
    ];

    public const MEALS = [
        'breakfast' => 'Desayuno', 'snack_am' => 'Colación AM', 'lunch' => 'Almuerzo',
        'snack_pm' => 'Colación PM', 'dinner' => 'Cena',
    ];

    public const LEVELS = [
        'beginner' => 'Principiante', 'intermediate' => 'Intermedio', 'advanced' => 'Avanzado',
    ];

    public const STATUS = ['active' => 'Activo', 'inactive' => 'Inactivo'];

    public const LOCKER_STATUS = ['active' => 'Operativo', 'maintenance' => 'Mantenimiento'];

    public const METHODS = ['manual' => 'Manual', 'card' => 'Tarjeta', 'qr' => 'Código QR'];
}
