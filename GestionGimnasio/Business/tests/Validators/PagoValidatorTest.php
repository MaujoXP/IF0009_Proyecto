<?php

declare(strict_types=1);

namespace App\Tests\Validators;

use App\Validators\PagoValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PagoValidatorTest extends TestCase
{
    private PagoValidator $validator;

    protected function setUp(): void
    {
        $this->validator = new PagoValidator();
    }

    public function testAcceptsValidPagoCreate(): void
    {
        self::assertSame([], $this->validator->validateCreate($this->validPago()));
    }

    #[DataProvider('invalidCreateProvider')]
    public function testRejectsInvalidCreateFields(string $field, mixed $value): void
    {
        $data = $this->validPago();
        $data[$field] = $value;

        self::assertArrayHasKey($field, $this->validator->validateCreate($data));
    }

    public static function invalidCreateProvider(): array
    {
        return [
            'membresia_id cero' => ['membresia_id', 0],
            'monto cero' => ['monto', 0],
            'monto negativo' => ['monto', -5000],
            'método inválido' => ['metodo_pago', 'Cheque'],
            'referencia muy larga' => ['referencia', str_repeat('A', 101)],
            'notas muy largas' => ['notas', str_repeat('N', 256)],
        ];
    }

    public function testAcceptsValidPagoUpdate(): void
    {
        $errors = $this->validator->validateUpdate([
            'monto' => 25000,
            'metodo_pago' => 'Tarjeta',
            'estado' => 'Completado',
        ]);

        self::assertSame([], $errors);
    }

    public function testRejectsInvalidEstadoOnUpdate(): void
    {
        $errors = $this->validator->validateUpdate([
            'estado' => 'Pendiente',
        ]);

        self::assertArrayHasKey('estado', $errors);
    }

    public function testRejectsDisallowedFieldOnUpdate(): void
    {
        $errors = $this->validator->validateUpdate([
            'membresia_id' => 2,
        ]);

        self::assertArrayHasKey('membresia_id', $errors);
        self::assertArrayHasKey('body', $errors);
    }

    private function validPago(): array
    {
        return [
            'membresia_id' => 1,
            'monto' => 22000,
            'metodo_pago' => 'SINPE Móvil',
            'referencia' => 'SINPE-452100',
            'notas' => 'Renovación mensual',
        ];
    }
}