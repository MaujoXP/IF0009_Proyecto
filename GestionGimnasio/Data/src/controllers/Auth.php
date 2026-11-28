<?php

declare(strict_types=1);

namespace App\controllers;

use App\Models\User;
use App\Traits\JsonResponseTrait;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class Auth
{
    use JsonResponseTrait;

    public function __construct(private ContainerInterface $container)
    {
    }

    public function credentials(Request $request, Response $response): Response
    {
        $data = $request->getParsedBody();
        $data = is_array($data) ? $data : [];
        $username = trim((string) ($data['username'] ?? ''));
        $password = (string) ($data['password'] ?? '');

        $this->container->get('eloquent');
        $user = User::query()
            ->select(['usuarios.id', 'usuarios.username', 'usuarios.password', 'usuarios.rol_id', 'roles.nombre as rol_nombre'])
            ->join('roles', 'roles.id', '=', 'usuarios.rol_id')
            ->where('usuarios.username', $username)
            ->where('usuarios.activo', true)
            ->first();

        if ($user === null || !password_verify($password, (string) $user->password)) {
            return $this->json($response, ['error' => 'Credenciales inválidas.'], 401);
        }

        return $this->json($response, [
            'id' => (int) $user->id,
            'username' => $user->username,
            'rol_id' => (int) $user->rol_id,
            'rol_nombre' => $user->rol_nombre,
        ], 200);
    }

    public function updateTokenRef(Request $request, Response $response, array $args): Response
    {
        $data = $request->getParsedBody();
        $data = is_array($data) ? $data : [];

        $this->container->get('eloquent');
        $user = User::find($args['id'] ?? null);
        if ($user === null) {
            return $this->json($response, ['error' => 'Usuario no encontrado.'], 404);
        }

        $tkRef = trim((string) ($data['tkRef'] ?? ''));
        $user->tkRef = $tkRef !== '' ? $tkRef : null;
        $user->save();

        return $this->json($response, ['message' => 'Token de refresco actualizado.'], 200);
    }

    public function verifyToken(Request $request, Response $response, array $args): Response
    {
        $body = json_decode((string) $request->getBody(), true);
        $tkRef = is_array($body) ? ($body['tkRef'] ?? null) : null;

        $this->container->get('eloquent');

        $user = null;
        if (is_string($tkRef) && $tkRef !== '') {
            $user = User::query()
                ->select(['usuarios.id', 'usuarios.username', 'usuarios.rol_id', 'roles.nombre as rol_nombre'])
                ->join('roles', 'roles.id', '=', 'usuarios.rol_id')
                ->where('usuarios.id', $args['id'] ?? null)
                ->where('usuarios.tkRef', $tkRef)
                ->where('usuarios.activo', true)
                ->first();
        }

        return $this->json($response, $user?->toArray() ?? [], $user !== null ? 200 : 401);
    }
}
