<?php

declare(strict_types=1);

namespace App\Validators;

use Respect\Validation\ValidatorBuilder as v;

final class ValidatorHelper
{
    public static function validateId(mixed $id, string $field = 'id'): array
    {
        $validated = filter_var($id, FILTER_VALIDATE_INT);
        if ($validated === false || $validated < 1) {
            return [$field => 'Debe ser un entero positivo.'];
        }
        return [];
    }

    public static function isPositiveInt(mixed $value): bool
    {
        $validated = filter_var($value, FILTER_VALIDATE_INT);
        return $validated !== false && $validated >= 1;
    }

    public static function isValidDate(mixed $value): bool
    {
        if (!is_string($value)) {
            return false;
        }
        $date = trim($value);
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        $errors = \DateTimeImmutable::getLastErrors();

        return $parsed !== false
            && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))
            && $parsed->format('Y-m-d') === $date;
    }

    public static function isValidTime(mixed $value): bool
    {
        if (!is_string($value)) {
            return false;
        }
        $time = trim($value);
        foreach (['!H:i:s', '!H:i'] as $format) {
            $parsed = \DateTimeImmutable::createFromFormat($format, $time);
            $errors = \DateTimeImmutable::getLastErrors();
            if (
                $parsed !== false
                && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))
                && $parsed->format(ltrim($format, '!')) === $time
            ) {
                return true;
            }
        }
        return false;
    }

    public static function isValidCedula(mixed $value): bool
    {
        return !v::stringType()
            ->notBlank()
            ->regex('/^(?:[1-9][0-9]{8}|5[0-9]{11})$/')
            ->validate($value)
            ->hasFailed();
    }

    public static function isValidFullName(mixed $value): bool
    {
        return !v::stringType()
            ->notBlank()
            ->length(v::between(5, 150))
            ->regex('/^[A-Za-zÑñÁÉÍÓÚáéíóúÜü]{2,}(?: [A-Za-zÑñÁÉÍÓÚáéíóúÜü]{1,}){1,4}$/u')
            ->validate($value)
            ->hasFailed();
    }

    public static function isValidUsername(mixed $value): bool
    {
        return !v::stringType()
            ->notBlank()
            ->length(v::between(4, 30))
            ->regex('/^[a-z0-9._-]{4,30}$/')
            ->validate($value)
            ->hasFailed();
    }

    public static function isValidPassword(mixed $value): bool
    {
        return !v::stringType()
            ->notBlank()
            ->length(v::between(8, 64))
            ->regex('/^(?=.*\d)(?=.*[a-z])(?=.*[A-Z])(?=.*[#$@*!._-])[\s\S]{8,64}$/')
            ->validate($value)
            ->hasFailed();
    }

    public static function isValidPhone(mixed $value): bool
    {
        return !v::stringType()
            ->regex('/^[2-9][0-9]{3}-[0-9]{4}$/')
            ->length(v::equals(9))
            ->validate($value)
            ->hasFailed();
    }

    public static function isValidEmail(mixed $value): bool
    {
        return is_string($value)
            && mb_strlen(trim($value)) <= 120
            && filter_var(trim($value), FILTER_VALIDATE_EMAIL) !== false;
    }
}
