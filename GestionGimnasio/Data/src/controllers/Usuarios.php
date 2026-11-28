<?php

declare(strict_types=1);

namespace App\controllers;

use App\Models\Role;
use App\Models\User;
use App\Traits\JsonResponseTrait;
use Illuminate\Database\QueryException;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class Usuarios
{
    use JsonResponseTrait;

    public function __construct(private ContainerInterface $container)
    {
    }

    public function roles(Request $request, Response $response): Response
    {
        $this->container->get('eloquent');
        $roles = Role::query()->orderBy('id')->get()->toArray();
        return $this->json($response, ['data' => $roles], 200);
    }

    public function read(Request $request, Response $response, array $args): Response
    {
        $this->container->get('eloquent');

        if (isset($args['id'])) {
            $user = User::query()
                ->select(['usuarios.id', 'usuarios.username', 'usuarios.rol_id', 'roles.nombre as rol_nombre', 'usuarios.activo', 'usuarios.creado_en'])
                ->join('roles', 'roles.id', '=', 'usuarios.rol_id')
                ->where('usuarios.id', $args['id'])
                ->first();

            if ($user === null) {
                return $this->json($response, ['error' => 'Usuario no encontrado.'], 404);
            }

            return $this->json($response, ['data' => $user->toArray()], 200);
        }

        $users = User::query()
            ->select(['usuarios.id', 'usuarios.username', 'usuarios.rol_id', 'roles.nombre as rol_nombre', 'usuarios.activo', 'usuarios.creado_en'])
            ->join('roles', 'roles.id', '=', 'usuarios.rol_id')
            ->orderBy('usuarios.id')
            ->get()
            ->toArray();

        return $this->json($response, ['data' => $users], 200);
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
        $username = trim((string) ($params['username'] ?? ''));
        $rolId = $params['rol_id'] ?? null;
        $activo = $params['activo'] ?? null;

        $query = User::query()
            ->select(['usuarios.id', 'usuarios.username', 'usuarios.rol_id', 'roles.nombre as rol_nombre', 'usuarios.activo', 'usuarios.creado_en'])
            ->join('roles', 'roles.id', '=', 'usuarios.rol_id');

        if ($username !== '') {
            $query->where('usuarios.username', 'like', "%{$username}%");
        }
        if ($rolId !== null && $rolId !== '') {
            $query->where('usuarios.rol_id', (int) $rolId);
        }
        if ($activo !== null && $activo !== '') {
            $query->where('usuarios.activo', filter_var($activo, FILTER_VALIDATE_BOOLEAN));
        }

        $total = (clone $query)->count('usuarios.id');
        $users = $query
            ->orderBy('usuarios.id', 'desc')
            ->offset($offset)
            ->limit($limit)
            ->get()
            ->toArray();

        return $this->json($response, [
            'data' => $users,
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

        $username = trim((string) ($data['username'] ?? ''));
        $password = (string) ($data['password'] ?? '');
        $rolId = filter_var($data['rol_id'] ?? null, FILTER_VALIDATE_INT);
        $activo = array_key_exists('activo', $data) ? (bool) $data['activo'] : true;

        if ($username === '' || $password === '' || $rolId === false || $rolId < 1) {
            return $this->json($response, ['error' => 'Datos de usuario inválidos.'], 422);
        }

        $this->container->get('eloquent');

        if (!Role::query()->where('id', $rolId)->exists()) {
            return $this->json($response, ['error' => 'El rol especificado no existe.'], 422);
        }

        try {
            $user = User::create([
                'username' => $username,
                'password' => password_hash($password, PASSWORD_DEFAULT),
                'rol_id' => $rolId,
                'activo' => $activo,
            ]);
        } catch (QueryException $exception) {
            if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {
                return $this->json($response, ['error' => 'El nombre de usuario ya está registrado.'], 409);
            }
            throw $exception;
        }

        return $this->json($response, ['data' => $user->toArray()], 201);
    }

    public function update(Request $request, Response $response, array $args): Response
    {
        $this->container->get('eloquent');
        $user = User::find($args['id'] ?? null);
        if ($user === null) {
            return $this->json($response, ['error' => 'Usuario no encontrado.'], 404);
        }

        $data = $request->getParsedBody();
        $data = is_array($data) ? $data : [];

        if (isset($data['username'])) {
            $user->username = trim((string) $data['username']);
        }
        if (isset($data['password']) && (string) $data['password'] !== '') {
            $user->password = password_hash((string) $data['password'], PASSWORD_DEFAULT);
        }
        if (isset($data['rol_id'])) {
            $rolId = filter_var($data['rol_id'], FILTER_VALIDATE_INT);
            if ($rolId === false || !Role::query()->where('id', $rolId)->exists()) {
                return $this->json($response, ['error' => 'El rol especificado no existe.'], 422);
            }
            $user->rol_id = $rolId;
        }
        if (array_key_exists('activo', $data)) {
            $user->activo = (bool) $data['activo'];
        }

        try {
            $user->save();
        } catch (QueryException $exception) {
            if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {
                return $this->json($response, ['error' => 'El nombre de usuario ya está registrado.'], 409);
            }
            throw $exception;
        }

        return $this->json($response, ['data' => $user->toArray()], 200);
    }

    public function delete(Request $request, Response $response, array $args): Response
    {
        $this->container->get('eloquent');
        $user = User::find($args['id'] ?? null);
        if ($user === null) {
            return $this->json($response, ['error' => 'Usuario no encontrado.'], 404);
        }

        try {
            $user->delete();
        } catch (QueryException) {
            return $this->json($response, ['error' => 'No se puede eliminar el usuario porque tiene registros asociados.'], 409);
        }

        return $this->json($response, ['message' => 'Usuario eliminado exitosamente.'], 200);
    }
}
