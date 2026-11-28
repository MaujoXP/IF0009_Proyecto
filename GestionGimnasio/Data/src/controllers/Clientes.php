<?php

declare(strict_types=1);

namespace App\controllers;

use App\Models\Cliente;
use App\Models\User;
use App\Traits\JsonResponseTrait;
use Illuminate\Database\QueryException;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class Clientes
{
    use JsonResponseTrait;

    private const PUBLIC_COLUMNS = [
        'clientes.id',
        'clientes.usuario_id',
        'clientes.cedula',
        'clientes.nombre_completo',
        'clientes.email',
        'clientes.telefono',
        'clientes.fecha_nacimiento',
        'clientes.codigo_qr',
        'clientes.fecha_registro',
        'clientes.activo',
    ];

    public function __construct(private ContainerInterface $container)
    {
    }

    public function read(Request $request, Response $response, array $args): Response
    {
        $this->container->get('eloquent');

        if (isset($args['id'])) {
            $cliente = Cliente::query()->select(self::PUBLIC_COLUMNS)->find($args['id']);
            if ($cliente === null) {
                return $this->json($response, ['error' => 'Cliente no encontrado.'], 404);
            }
            return $this->json($response, ['data' => $cliente->toArray()], 200);
        }

        $clientes = Cliente::query()
            ->select(self::PUBLIC_COLUMNS)
            ->orderBy('clientes.id', 'desc')
            ->get()
            ->toArray();

        return $this->json($response, ['data' => $clientes], 200);
    }

    public function byQr(Request $request, Response $response, array $args): Response
    {
        $this->container->get('eloquent');
        $codigo = trim((string) ($args['codigo'] ?? ''));

        $cliente = $this->container->get('eloquent')->table('vw_clientes_estado_membresia')
            ->where('codigo_qr', $codigo)
            ->first();

        if ($cliente === null) {
            return $this->json($response, ['error' => 'Cliente no encontrado para ese código QR.'], 404);
        }

        return $this->json($response, ['data' => (array) $cliente], 200);
    }

    public function byUsuario(Request $request, Response $response, array $args): Response
    {
        $this->container->get('eloquent');
        $usuarioId = filter_var($args['usuario_id'] ?? null, FILTER_VALIDATE_INT);
        if ($usuarioId === false || $usuarioId < 1) {
            return $this->json($response, ['error' => 'Identificador de usuario inválido.'], 422);
        }

        $cliente = $this->container->get('eloquent')->table('vw_clientes_estado_membresia')
            ->where('usuario_id', $usuarioId)
            ->first();

        if ($cliente === null) {
            return $this->json($response, ['error' => 'No existe un perfil de cliente asociado a este usuario.'], 404);
        }

        return $this->json($response, ['data' => (array) $cliente], 200);
    }

    public function estadoMembresia(Request $request, Response $response, array $args): Response
    {
        $eloquent = $this->container->get('eloquent');
        $clienteId = filter_var($args['id'] ?? null, FILTER_VALIDATE_INT);
        if ($clienteId === false || $clienteId < 1) {
            return $this->json($response, ['error' => 'Identificador de cliente inválido.'], 422);
        }

        $estado = $eloquent->table('vw_clientes_estado_membresia')
            ->where('cliente_id', $clienteId)
            ->first();

        if ($estado === null) {
            return $this->json($response, ['error' => 'Cliente no encontrado.'], 404);
        }

        return $this->json($response, ['data' => (array) $estado], 200);
    }

    public function filter(Request $request, Response $response, array $args): Response
    {
        $pagination = $this->validatePagination($args);
        if ($pagination === null) {
            return $this->json($response, [
                'error' => 'El offset debe ser mayor o igual a 0 y el límite debe estar entre 1 y 100.',
            ], 422);
        }
        [$offset, $limit] = $pagination;

        $this->container->get('eloquent');
        $params = $request->getQueryParams();
        $cedula = trim((string) ($params['cedula'] ?? ''));
        $nombre = trim((string) ($params['nombre'] ?? $params['nombre_completo'] ?? ''));
        $codigoQr = trim((string) ($params['codigo_qr'] ?? ''));
        $activo = $params['activo'] ?? null;

        $query = Cliente::query()->select(self::PUBLIC_COLUMNS);

        if ($nombre !== '') {
            $query->where('clientes.nombre_completo', 'like', "%{$nombre}%");
        }
        if ($cedula !== '') {
            $query->where('clientes.cedula', 'like', "%{$cedula}%");
        }
        if ($codigoQr !== '') {
            $query->where('clientes.codigo_qr', 'like', "%{$codigoQr}%");
        }
        if ($activo !== null && $activo !== '') {
            $query->where('clientes.activo', filter_var($activo, FILTER_VALIDATE_BOOLEAN));
        }

        $total = (clone $query)->count('clientes.id');
        $clientes = $query
            ->orderBy('clientes.nombre_completo')
            ->offset($offset)
            ->limit($limit)
            ->get()
            ->toArray();

        return $this->json($response, [
            'data' => $clientes,
            'pagination' => [
                'offset' => $offset,
                'limit' => $limit,
                'total' => $total,
            ],
        ], 200);
    }

    public function create(Request $request, Response $response): Response
    {
        $data = $request->getParsedBody();
        $data = is_array($data) ? $data : [];

        $cedula = trim((string) ($data['cedula'] ?? ''));
        $fullName = trim((string) ($data['nombre_completo'] ?? ''));
        $email = isset($data['email']) && trim((string) $data['email']) !== '' ? trim((string) $data['email']) : null;
        $phone = isset($data['telefono']) && trim((string) $data['telefono']) !== '' ? trim((string) $data['telefono']) : null;
        $birthDate = trim((string) ($data['fecha_nacimiento'] ?? ''));
        $username = trim((string) ($data['username'] ?? ''));
        $password = (string) ($data['password'] ?? '');
        $codigoQr = isset($data['codigo_qr']) && trim((string) $data['codigo_qr']) !== ''
            ? trim((string) $data['codigo_qr'])
            : 'GYM-' . strtoupper(bin2hex(random_bytes(6)));

        try {
            $eloquent = $this->container->get('eloquent');
            $cliente = $eloquent->connection()->transaction(
                static function () use ($cedula, $fullName, $email, $phone, $birthDate, $username, $password, $codigoQr): Cliente {
                    $roleId = User::query()
                        ->from('roles')
                        ->where('nombre', 'Cliente')
                        ->value('id');

                    if ($roleId === null) {
                        throw new \RuntimeException('El rol Cliente no está configurado.');
                    }

                    $user = User::create([
                        'username' => $username,
                        'password' => password_hash($password, PASSWORD_DEFAULT),
                        'rol_id' => $roleId,
                        'activo' => true,
                    ]);

                    return Cliente::create([
                        'usuario_id' => $user->id,
                        'cedula' => $cedula,
                        'nombre_completo' => $fullName,
                        'email' => $email,
                        'telefono' => $phone,
                        'fecha_nacimiento' => $birthDate,
                        'codigo_qr' => $codigoQr,
                        'fecha_registro' => date('Y-m-d'),
                        'activo' => true,
                    ]);
                }
            );
        } catch (QueryException $exception) {
            if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {
                $message = (string) ($exception->errorInfo[2] ?? '');
                if (str_contains($message, 'username')) {
                    return $this->json($response, ['error' => 'El nombre de usuario ya está registrado.'], 409);
                }
                if (str_contains($message, 'email')) {
                    return $this->json($response, ['error' => 'El correo electrónico ya está registrado.'], 409);
                }
                if (str_contains($message, 'codigo_qr')) {
                    return $this->json($response, ['error' => 'El código QR ya está asignado a otro cliente.'], 409);
                }
                return $this->json($response, ['error' => 'La cédula ya está registrada.'], 409);
            }
            throw $exception;
        }

        return $this->json($response, ['data' => $cliente->toArray()], 201);
    }

    public function update(Request $request, Response $response, array $args): Response
    {
        $this->container->get('eloquent');
        $cliente = Cliente::find($args['id'] ?? null);
        if ($cliente === null) {
            return $this->json($response, ['error' => 'Cliente no encontrado.'], 404);
        }

        $data = $request->getParsedBody();
        $data = is_array($data) ? $data : [];

        if (isset($data['nombre_completo'])) {
            $cliente->nombre_completo = trim((string) $data['nombre_completo']);
        }
        if (array_key_exists('email', $data)) {
            $email = trim((string) ($data['email'] ?? ''));
            $cliente->email = $email !== '' ? $email : null;
        }
        if (array_key_exists('telefono', $data)) {
            $phone = trim((string) ($data['telefono'] ?? ''));
            $cliente->telefono = $phone !== '' ? $phone : null;
        }
        if (isset($data['fecha_nacimiento'])) {
            $cliente->fecha_nacimiento = trim((string) $data['fecha_nacimiento']);
        }
        if (array_key_exists('activo', $data)) {
            $cliente->activo = (bool) $data['activo'];
        }

        try {
            $cliente->save();
        } catch (QueryException $exception) {
            if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {
                return $this->json($response, ['error' => 'El correo electrónico ya pertenece a otro cliente.'], 409);
            }
            throw $exception;
        }

        return $this->json($response, ['data' => $cliente->toArray()], 200);
    }

    public function delete(Request $request, Response $response, array $args): Response
    {
        $eloquent = $this->container->get('eloquent');
        $cliente = Cliente::find($args['id'] ?? null);
        if ($cliente === null) {
            return $this->json($response, ['error' => 'Cliente no encontrado.'], 404);
        }

        $membresiasCount = $eloquent->table('membresias')->where('cliente_id', $cliente->id)->count();
        if ($membresiasCount > 0) {
            return $this->json($response, [
                'error' => 'No se puede eliminar el cliente porque tiene historial de membresías o pagos.',
            ], 409);
        }

        $eloquent->connection()->transaction(static function () use ($cliente): void {
            $usuarioId = $cliente->usuario_id;
            $cliente->delete();
            if ($usuarioId !== null) {
                $usuario = User::find($usuarioId);
                $usuario?->delete();
            }
        });

        return $this->json($response, ['message' => 'Cliente y usuario eliminados exitosamente.'], 200);
    }
}
