<?php

declare(strict_types=1);

namespace App\Validators;

final class PlanValidator
{
    public function validateCreate(array $data): array
    {
        $errors = [];

        $nombre = $data['nombre'] ?? null;
        if (!is_string($nombre) || trim($nombre) === '' || mb_strlen(trim($nombre)) > 80) {
            $errors['nombre'] = 'El nombre del plan es obligatorio y debe tener máximo 80 caracteres.';
        }

        if (!ValidatorHelper::isPositiveInt($data['duracion_dias'] ?? null)) {
            $errors['duracion_dias'] = 'La duración en días debe ser un entero positivo.';
        }

        $precio = $data['precio'] ?? null;
        if (!is_numeric($precio) || (float) $precio < 0) {
            $errors['precio'] = 'El precio debe ser un número mayor o igual a cero.';
        }

        if (array_key_exists('descripcion', $data) && $data['descripcion'] !== null && !is_string($data['descripcion'])) {
            $errors['descripcion'] = 'La descripción debe ser texto.';
        }

        return $errors;
    }

    public function validateUpdate(array $data): array
    {
        $allowed = ['nombre', 'descripcion', 'duracion_dias', 'precio', 'activo'];
        $errors = [];

        foreach (array_diff(array_keys($data), $allowed) as $field) {
            $errors[$field] = 'Campo no permitido al actualizar un plan.';
        }
        if (array_intersect(array_keys($data), $allowed) === []) {
            $errors['body'] = 'Debe enviar al menos un campo válido para actualizar.';
            return $errors;
        }
        if (array_key_exists('nombre', $data) && (!is_string($data['nombre']) || trim($data['nombre']) === '' || mb_strlen(trim($data['nombre'])) > 80)) {
            $errors['nombre'] = 'El nombre del plan debe tener máximo 80 caracteres.';
        }
        if (array_key_exists('duracion_dias', $data) && !ValidatorHelper::isPositiveInt($data['duracion_dias'])) {
            $errors['duracion_dias'] = 'La duración en días debe ser un entero positivo.';
        }
        if (array_key_exists('precio', $data) && (!is_numeric($data['precio']) || (float) $data['precio'] < 0)) {
            $errors['precio'] = 'El precio debe ser un número mayor o igual a cero.';
        }
        if (array_key_exists('activo', $data) && !is_bool($data['activo'])) {
            $errors['activo'] = 'El estado activo debe ser booleano.';
        }

        return $errors;
    }
}
