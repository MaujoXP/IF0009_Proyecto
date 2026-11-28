<?php

declare(strict_types=1);

namespace App\Validators;

final class ClaseValidator
{
    public const array DIAS_VALIDOS = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];

    public function validateCreate(array $data): array
    {
        $errors = [];

        $nombre = $data['nombre'] ?? null;
        if (!is_string($nombre) || trim($nombre) === '' || mb_strlen(trim($nombre)) > 100) {
            $errors['nombre'] = 'El nombre de la clase es obligatorio (máximo 100 caracteres).';
        }
        $instructor = $data['instructor'] ?? null;
        if (!is_string($instructor) || trim($instructor) === '' || mb_strlen(trim($instructor)) > 150) {
            $errors['instructor'] = 'El nombre del instructor es obligatorio (máximo 150 caracteres).';
        }
        if (!in_array($data['dia_semana'] ?? null, self::DIAS_VALIDOS, true)) {
            $errors['dia_semana'] = 'Día de la semana inválido.';
        }
        if (!ValidatorHelper::isValidTime($data['hora_inicio'] ?? null)) {
            $errors['hora_inicio'] = 'La hora de inicio debe tener formato HH:MM o HH:MM:SS.';
        }
        if (!ValidatorHelper::isValidTime($data['hora_fin'] ?? null)) {
            $errors['hora_fin'] = 'La hora de fin debe tener formato HH:MM o HH:MM:SS.';
        }
        if (
            !isset($errors['hora_inicio'], $errors['hora_fin'])
            && strtotime((string) $data['hora_fin']) <= strtotime((string) $data['hora_inicio'])
        ) {
            $errors['hora_fin'] = 'La hora de fin debe ser posterior a la hora de inicio.';
        }
        if (array_key_exists('cupo_maximo', $data) && !ValidatorHelper::isPositiveInt($data['cupo_maximo'])) {
            $errors['cupo_maximo'] = 'El cupo máximo debe ser un entero positivo.';
        }

        return $errors;
    }

    public function validateUpdate(array $data): array
    {
        $allowed = ['nombre', 'descripcion', 'instructor', 'dia_semana', 'hora_inicio', 'hora_fin', 'cupo_maximo', 'activa'];
        $errors = [];

        foreach (array_diff(array_keys($data), $allowed) as $field) {
            $errors[$field] = 'Campo no permitido al actualizar clase.';
        }
        if (array_intersect(array_keys($data), $allowed) === []) {
            $errors['body'] = 'Debe enviar al menos un campo válido para actualizar.';
            return $errors;
        }
        if (array_key_exists('dia_semana', $data) && !in_array($data['dia_semana'], self::DIAS_VALIDOS, true)) {
            $errors['dia_semana'] = 'Día de la semana inválido.';
        }
        if (array_key_exists('hora_inicio', $data) && !ValidatorHelper::isValidTime($data['hora_inicio'])) {
            $errors['hora_inicio'] = 'Formato de hora inválido.';
        }
        if (array_key_exists('hora_fin', $data) && !ValidatorHelper::isValidTime($data['hora_fin'])) {
            $errors['hora_fin'] = 'Formato de hora inválido.';
        }
        if (array_key_exists('cupo_maximo', $data) && !ValidatorHelper::isPositiveInt($data['cupo_maximo'])) {
            $errors['cupo_maximo'] = 'El cupo máximo debe ser un entero positivo.';
        }

        return $errors;
    }

    public function validateReserva(array $data): array
    {
        $errors = [];

        if (!ValidatorHelper::isPositiveInt($data['clase_id'] ?? null)) {
            $errors['clase_id'] = 'Debe ser un entero positivo.';
        }
        if (!ValidatorHelper::isPositiveInt($data['cliente_id'] ?? null)) {
            $errors['cliente_id'] = 'Debe ser un entero positivo.';
        }
        if (array_key_exists('fecha_clase', $data) && !ValidatorHelper::isValidDate($data['fecha_clase'])) {
            $errors['fecha_clase'] = 'La fecha de la clase debe tener formato Y-m-d.';
        }

        return $errors;
    }
}
