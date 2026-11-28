<?php

declare(strict_types=1);

namespace App\Validators;

final class UsuarioValidator
{
    public function validateCreate(array $data): array
    {
        $errors = [];

        if (!ValidatorHelper::isValidUsername($data['username'] ?? null)) {
            $errors['username'] = 'El username debe tener entre 4 y 30 caracteres (minúsculas, números, ., _ o -).';
        }
        if (!ValidatorHelper::isValidPassword($data['password'] ?? null)) {
            $errors['password'] = 'La contraseña debe tener entre 8 y 64 caracteres e incluir mayúscula, minúscula, número y símbolo.';
        }
        if (!ValidatorHelper::isPositiveInt($data['rol_id'] ?? null)) {
            $errors['rol_id'] = 'Debe seleccionar un rol válido.';
        }
        if (array_key_exists('activo', $data) && !is_bool($data['activo'])) {
            $errors['activo'] = 'El estado activo debe ser booleano.';
        }

        return $errors;
    }

    public function validateUpdate(array $data): array
    {
        $allowed = ['username', 'password', 'rol_id', 'activo'];
        $errors = [];

        foreach (array_diff(array_keys($data), $allowed) as $field) {
            $errors[$field] = 'Campo no permitido al actualizar usuario.';
        }
        if (array_intersect(array_keys($data), $allowed) === []) {
            $errors['body'] = 'Debe enviar al menos un campo válido para actualizar.';
            return $errors;
        }
        if (array_key_exists('username', $data) && !ValidatorHelper::isValidUsername($data['username'])) {
            $errors['username'] = 'El username debe tener entre 4 y 30 caracteres (minúsculas, números, ., _ o -).';
        }
        if (array_key_exists('password', $data) && $data['password'] !== '' && !ValidatorHelper::isValidPassword($data['password'])) {
            $errors['password'] = 'La contraseña debe tener entre 8 y 64 caracteres e incluir mayúscula, minúscula, número y símbolo.';
        }
        if (array_key_exists('rol_id', $data) && !ValidatorHelper::isPositiveInt($data['rol_id'])) {
            $errors['rol_id'] = 'Debe seleccionar un rol válido.';
        }
        if (array_key_exists('activo', $data) && !is_bool($data['activo'])) {
            $errors['activo'] = 'El estado activo debe ser booleano.';
        }

        return $errors;
    }
}
