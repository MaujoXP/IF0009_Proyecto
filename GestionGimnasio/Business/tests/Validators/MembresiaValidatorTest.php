<?php

declare(strict_types=1);

namespace App\Tests\Validators;

use App\Validators\MembresiaValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MembresiaValidatorTest extends TestCase
{
    private MembresiaValidator $validator;

    protected function setUp(): void
    {
        $this->validator = new MembresiaValidator();
    }

    public function testAcceptsValidAsignar(): void
    {
        $errors = $this->validator->validateAsignar([
            'cliente_id' => 3,
            'plan_id' => 2,
            'fecha_inicio' => '2026-11-28',
            'metodo_pago' => 'SINPE Móvil',
        ]);

        self::assertSame([], $errors);
    }

    public function testRejectsInvalidMetodoPagoOnAsignar(): void
    {
        $errors = $this->validator->validateAsignar([
            'cliente_id' => 3,
            'plan_id' => 2,
            'metodo_pago' => 'Criptomoneda',
        ]);

        self::assertArrayHasKey('metodo_pago', $errors);
    }

    public function testAcceptsValidCreate(): void
    {
        self::assertSame([], $this->validator->validateCreate($this->validMembresia()));
    }

    public function testRejectsFechaFinBeforeFechaInicio(): void
    {
        $data = $this->validMembresia();
        $data['fecha_inicio'] = '2026-12-10';
        $data['fecha_fin'] = '2026-12-01';

        self::assertArrayHasKey('fecha_fin', $this->validator->validateCreate($data));
    }

    #[DataProvider('invalidCreateProvider')]
    public function testRejectsInvalidCreateFields(string $field, mixed $value): void
    {
        $data = $this->validMembresia();
        $data[$field] = $value;

        self::assertArrayHasKey($field, $this->validator->validateCreate($data));
    }

    public static function invalidCreateProvider(): array
    {
        return [
            'cliente_id cero' => ['cliente_id', 0],
            'plan_id negativo' => ['plan_id', -2],
            'fecha_inicio inválida' => ['fecha_inicio', '28-11-2026'],
            'fecha_fin inválida' => ['fecha_fin', 'no-fecha'],
            'estado no permitido' => ['estado', 'Suspendida'],
        ];
    }

    public function testAcceptsValidUpdate(): void
    {
        $errors = $this->validator->validateUpdate([
            'estado' => 'Vencida',
            'fecha_fin' => '2026-12-28',
        ]);

        self::assertSame([], $errors);
    }

    public function testRejectsDisallowedFieldOnUpdate(): void
    {
        $errors = $this->validator->validateUpdate([
            'cliente_id' => 5,
        ]);

        self::assertArrayHasKey('cliente_id', $errors);
        self::assertArrayHasKey('body', $errors);
    }

    private function validMembresia(): array
    {
        return [
            'cliente_id' => 1,
            'plan_id' => 2,
            'fecha_inicio' => '2026-11-28',
            'fecha_fin' => '2026-12-28',
            'estado' => 'Activa',
        ];
    }
}
