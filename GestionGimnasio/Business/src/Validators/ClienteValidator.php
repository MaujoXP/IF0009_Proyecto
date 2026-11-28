<?php

declare(strict_types=1);

namespace App\Validators;

final class ClienteValidator
{
    public function validateCreate(array $data): array
    {
        $errors = [];

        if (!ValidatorHelper::isValidCedula($data['cedula'] ?? null)) {
            $errors['cedula'] = 'La cédula es obligatoria y debe tener 9 dígitos o DIMEX de 12 dígitos iniciando con 5.';
        }
        if (!ValidatorHelper::isValidFullName($data['nombre_completo'] ?? null)) {
            $errors['nombre_completo'] = 'El nombre completo es obligatorio y debe incluir nombre y apellido válidos.';
        }
        if (!ValidatorHelper::isValidDate($data['fecha_nacimiento'] ?? null)) {
            $errors['fecha_nacimiento'] = 'La fecha de nacimiento es obligatoria y debe tener formato Y-m-d.';
        }
        if (!ValidatorHelper::isValidUsername($data['username'] ?? null)) {
            $errors['username'] = 'El username debe tener entre 4 y 30 caracteres (minúsculas, números, ., _ o -).';
        }
        if (!ValidatorHelper::isValidPassword($data['password'] ?? null)) {
            $errors['password'] = 'La contraseña debe tener entre 8 y 64 caracteres e incluir mayúscula, minúscula, número y símbolo.';
        }

        $telefono = $data['telefono'] ?? null;
        if ($telefono !== null && $telefono !== '' && !ValidatorHelper::isValidPhone($telefono)) {
            $errors['telefono'] = 'El teléfono debe tener el formato 0000-0000.';
        }

        $email = $data['email'] ?? null;
        if ($email !== null && $email !== '' && !ValidatorHelper::isValidEmail($email)) {
            $errors['email'] = 'El correo electrónico no tiene un formato válido.';
        }

        return $errors;
    }

    public function validateUpdate(array $data): array
    {
        $allowed = ['nombre_completo', 'email', 'telefono', 'fecha_nacimiento', 'activo'];
        $errors = [];

        foreach (array_diff(array_keys($data), $allowed) as $field) {
            $errors[$field] = 'Campo no permitido al actualizar cliente.';
        }
        if (array_intersect(array_keys($data), $allowed) === []) {
            $errors['body'] = 'Debe enviar al menos un campo válido para actualizar.';
            return $errors;
        }
        if (array_key_exists('nombre_completo', $data) && !ValidatorHelper::isValidFullName($data['nombre_completo'])) {
            $errors['nombre_completo'] = 'El nombre completo debe incluir nombre y apellido válidos.';
        }
        if (array_key_exists('fecha_nacimiento', $data) && !ValidatorHelper::isValidDate($data['fecha_nacimiento'])) {
            $errors['fecha_nacimiento'] = 'La fecha de nacimiento debe tener formato Y-m-d.';
        }
        if (array_key_exists('telefono', $data) && $data['telefono'] !== null && $data['telefono'] !== '' && !ValidatorHelper::isValidPhone($data['telefono'])) {
            $errors['telefono'] = 'El teléfono debe tener el formato 0000-0000.';
        }
        if (array_key_exists('email', $data) && $data['email'] !== null && $data['email'] !== '' && !ValidatorHelper::isValidEmail($data['email'])) {
            $errors['email'] = 'El correo electrónico no tiene un formato válido.';
        }
        if (array_key_exists('activo', $data) && !is_bool($data['activo'])) {
            $errors['activo'] = 'El estado activo debe ser booleano.';
        }

        return $errors;
    }
}
