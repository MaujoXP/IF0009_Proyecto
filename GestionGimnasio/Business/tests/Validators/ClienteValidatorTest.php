<?php

declare(strict_types=1);

namespace App\Tests\Validators;

use App\Validators\ClienteValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ClienteValidatorTest extends TestCase
{
    private ClienteValidator $validator;

    protected function setUp(): void
    {
        $this->validator = new ClienteValidator();
    }

    public function testAcceptsValidClienteCreate(): void
    {
        self::assertSame([], $this->validator->validateCreate($this->validCliente()));
    }

    public function testAcceptsValidDimex(): void
    {
        $cliente = $this->validCliente();
        $cliente['cedula'] = '512345678901';

        self::assertSame([], $this->validator->validateCreate($cliente));
    }

    public function testPhoneAndEmailAreOptionalOnCreate(): void
    {
        $cliente = $this->validCliente();
        unset($cliente['telefono'], $cliente['email']);

        self::assertSame([], $this->validator->validateCreate($cliente));
    }

    #[DataProvider('invalidCreateFieldProvider')]
    public function testRejectsInvalidFieldsOnCreate(string $field, mixed $value): void
    {
        $cliente = $this->validCliente();
        $cliente[$field] = $value;

        self::assertArrayHasKey($field, $this->validator->validateCreate($cliente));
    }

    public static function invalidCreateFieldProvider(): array
    {
        return [
            'cédula corta' => ['cedula', '12345678'],
            'nombre sin apellido' => ['nombre_completo', 'Laura'],
            'fecha inválida' => ['fecha_nacimiento', '15/05/1997'],
            'username con mayúsculas' => ['username', 'LauraMora'],
            'contraseña sin símbolo' => ['password', 'Clave1234'],
            'teléfono sin guion' => ['telefono', '88889999'],
            'correo inválido' => ['email', 'laura-sin-arroba'],
        ];
    }

    public function testAcceptsValidClienteUpdate(): void
    {
        $errors = $this->validator->validateUpdate([
            'nombre_completo' => 'Laura María Mora',
            'telefono' => '8888-9999',
            'activo' => true,
        ]);

        self::assertSame([], $errors);
    }

    public function testRejectsDisallowedFieldOnUpdate(): void
    {
        $errors = $this->validator->validateUpdate([
            'cedula' => '118880999',
        ]);

        self::assertArrayHasKey('cedula', $errors);
        self::assertArrayHasKey('body', $errors);
    }

    private function validCliente(): array
    {
        return [
            'cedula' => '118880999',
            'nombre_completo' => 'Laura María Mora',
            'email' => 'laura.mora@correo.cr',
            'telefono' => '8888-9999',
            'fecha_nacimiento' => '1997-05-15',
            'username' => 'laura.mora',
            'password' => 'Clave#1234',
        ];
    }
}