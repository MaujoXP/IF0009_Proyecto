<?php

declare(strict_types=1);

namespace App\Validators;

final class ReporteValidator
{
    public function validatePeriodo(array $params): array
    {
        $errors = [];

        $inicio = $params['fecha_inicio'] ?? null;
        $fin = $params['fecha_fin'] ?? null;

        if ($inicio !== null && !ValidatorHelper::isValidDate($inicio)) {
            $errors['fecha_inicio'] = 'La fecha de inicio debe tener formato Y-m-d.';
        }
        if ($fin !== null && !ValidatorHelper::isValidDate($fin)) {
            $errors['fecha_fin'] = 'La fecha de fin debe tener formato Y-m-d.';
        }
        if (!isset($errors['fecha_inicio'], $errors['fecha_fin']) && $inicio !== null && $fin !== null && $fin < $inicio) {
            $errors['fecha_fin'] = 'La fecha de fin no puede ser anterior a la fecha de inicio.';
        }

        return $errors;
    }

    public function validateAnio(mixed $anio): array
    {
        if ($anio === null || $anio === '') {
            return [];
        }
        $val = filter_var($anio, FILTER_VALIDATE_INT);
        if ($val === false || $val < 2000 || $val > 2100) {
            return ['anio' => 'El año debe estar entre 2000 y 2100.'];
        }
        return [];
    }
}
