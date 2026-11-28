<?php

declare(strict_types=1);

namespace App\Validators;

final class MembresiaValidator
{
    public const array ESTADOS_VALIDOS = ['Activa', 'Vencida', 'Cancelada', 'Pendiente'];

    public function validateAsignar(array $data): array
    {
        $errors = [];

        if (!ValidatorHelper::isPositiveInt($data['cliente_id'] ?? null)) {
            $errors['cliente_id'] = 'Debe ser un entero positivo.';
        }
        if (!ValidatorHelper::isPositiveInt($data['plan_id'] ?? null)) {
            $errors['plan_id'] = 'Debe ser un entero positivo.';
        }
        if (array_key_exists('fecha_inicio', $data) && !ValidatorHelper::isValidDate($data['fecha_inicio'])) {
            $errors['fecha_inicio'] = 'La fecha de inicio debe tener formato Y-m-d.';
        }

        $metodo = $data['metodo_pago'] ?? 'Efectivo';
        if (!in_array($metodo, PagoValidator::METODOS_VALIDOS, true)) {
            $errors['metodo_pago'] = 'Método de pago inválido. Valores permitidos: ' . implode(', ', PagoValidator::METODOS_VALIDOS) . '.';
        }

        return $errors;
    }

    public function validateCreate(array $data): array
    {
        $errors = [];

        if (!ValidatorHelper::isPositiveInt($data['cliente_id'] ?? null)) {
            $errors['cliente_id'] = 'Debe ser un entero positivo.';
        }
        if (!ValidatorHelper::isPositiveInt($data['plan_id'] ?? null)) {
            $errors['plan_id'] = 'Debe ser un entero positivo.';
        }
        if (!ValidatorHelper::isValidDate($data['fecha_inicio'] ?? null)) {
            $errors['fecha_inicio'] = 'La fecha de inicio es obligatoria y debe tener formato Y-m-d.';
        }
        if (!ValidatorHelper::isValidDate($data['fecha_fin'] ?? null)) {
            $errors['fecha_fin'] = 'La fecha de fin es obligatoria y debe tener formato Y-m-d.';
        }
        if (
            !isset($errors['fecha_inicio'], $errors['fecha_fin'])
            && $data['fecha_fin'] < $data['fecha_inicio']
        ) {
            $errors['fecha_fin'] = 'La fecha de fin no puede ser menor a la fecha de inicio.';
        }
        if (array_key_exists('estado', $data) && !in_array($data['estado'], self::ESTADOS_VALIDOS, true)) {
            $errors['estado'] = 'Estado inválido. Valores permitidos: ' . implode(', ', self::ESTADOS_VALIDOS) . '.';
        }

        return $errors;
    }

    public function validateUpdate(array $data): array
    {
        $allowed = ['plan_id', 'fecha_inicio', 'fecha_fin', 'estado'];
        $errors = [];

        foreach (array_diff(array_keys($data), $allowed) as $field) {
            $errors[$field] = 'Campo no permitido al actualizar membresía.';
        }
        if (array_intersect(array_keys($data), $allowed) === []) {
            $errors['body'] = 'Debe indicar al menos un campo válido para actualizar.';
            return $errors;
        }
        if (array_key_exists('plan_id', $data) && !ValidatorHelper::isPositiveInt($data['plan_id'])) {
            $errors['plan_id'] = 'Debe ser un entero positivo.';
        }
        if (array_key_exists('fecha_inicio', $data) && !ValidatorHelper::isValidDate($data['fecha_inicio'])) {
            $errors['fecha_inicio'] = 'Debe tener formato Y-m-d.';
        }
        if (array_key_exists('fecha_fin', $data) && !ValidatorHelper::isValidDate($data['fecha_fin'])) {
            $errors['fecha_fin'] = 'Debe tener formato Y-m-d.';
        }
        if (array_key_exists('estado', $data) && !in_array($data['estado'], self::ESTADOS_VALIDOS, true)) {
            $errors['estado'] = 'Estado inválido.';
        }

        return $errors;
    }
}
