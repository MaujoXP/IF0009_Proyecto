<?php

declare(strict_types=1);

namespace App\Validators;

final class PagoValidator
{
    public const array METODOS_VALIDOS = ['Efectivo', 'Tarjeta', 'Transferencia', 'SINPE Móvil'];
    public const array ESTADOS_VALIDOS = ['Completado', 'Anulado'];

    public function validateCreate(array $data): array
    {
        $errors = [];

        if (!ValidatorHelper::isPositiveInt($data['membresia_id'] ?? null)) {
            $errors['membresia_id'] = 'Debe ser un entero positivo.';
        }

        $monto = $data['monto'] ?? null;
        if (!is_numeric($monto) || (float) $monto <= 0) {
            $errors['monto'] = 'El monto debe ser mayor a cero.';
        }

        $metodo = $data['metodo_pago'] ?? 'Efectivo';
        if (!in_array($metodo, self::METODOS_VALIDOS, true)) {
            $errors['metodo_pago'] = 'Método de pago inválido. Valores permitidos: ' . implode(', ', self::METODOS_VALIDOS) . '.';
        }

        if (array_key_exists('referencia', $data) && $data['referencia'] !== null && (!is_string($data['referencia']) || mb_strlen($data['referencia']) > 100)) {
            $errors['referencia'] = 'La referencia debe tener máximo 100 caracteres.';
        }

        if (array_key_exists('notas', $data) && $data['notas'] !== null && (!is_string($data['notas']) || mb_strlen($data['notas']) > 255)) {
            $errors['notas'] = 'Las notas deben tener máximo 255 caracteres.';
        }

        return $errors;
    }

    public function validateUpdate(array $data): array
    {
        $allowed = ['monto', 'metodo_pago', 'referencia', 'estado', 'notas'];
        $errors = [];

        foreach (array_diff(array_keys($data), $allowed) as $field) {
            $errors[$field] = 'Campo no permitido al actualizar pago.';
        }
        if (array_intersect(array_keys($data), $allowed) === []) {
            $errors['body'] = 'Debe enviar al menos un campo válido para actualizar.';
            return $errors;
        }
        if (array_key_exists('monto', $data) && (!is_numeric($data['monto']) || (float) $data['monto'] <= 0)) {
            $errors['monto'] = 'El monto debe ser mayor a cero.';
        }
        if (array_key_exists('metodo_pago', $data) && !in_array($data['metodo_pago'], self::METODOS_VALIDOS, true)) {
            $errors['metodo_pago'] = 'Método de pago inválido.';
        }
        if (array_key_exists('estado', $data) && !in_array($data['estado'], self::ESTADOS_VALIDOS, true)) {
            $errors['estado'] = 'Estado de pago inválido.';
        }

        return $errors;
    }
}
