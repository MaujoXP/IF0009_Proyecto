<?php

declare(strict_types=1);

namespace App\controllers;

use App\Services\DataService;
use Firebase\JWT\JWT;
use Psr\Container\ContainerInterface;

class Tokens
{
    public function __construct(protected ContainerInterface $container)
    {
    }

    public function generateTokens(array $credentials): array
    {
        $id = (int) $credentials['id'];
        $username = (string) $credentials['username'];
        $rolId = (int) $credentials['rol_id'];
        $rolNombre = (string) ($credentials['rol_nombre'] ?? '');
        $now = time();
        $config = $this->container->get('config');

        $payload = [
            'iss' => 'gestion-gimnasio-business',
            'iat' => $now,
            'exp' => $now + $config->jwt_ttl,
            'sub' => $id,
            'username' => $username,
            'rol_id' => $rolId,
            'rol_nombre' => $rolNombre,
        ];

        $payloadRef = [
            'iss' => 'gestion-gimnasio-business',
            'iat' => $now,
            'exp' => $now + ($config->jwt_ttl * 24),
            'sub' => $id,
        ];

        return [
            'token' => JWT::encode($payload, $config->key, 'HS256'),
            'tkRef' => JWT::encode($payloadRef, $config->key, 'HS256'),
            'user' => [
                'id' => $id,
                'username' => $username,
                'rol_id' => $rolId,
                'rol_nombre' => $rolNombre,
            ],
        ];
    }

    protected function saveRefreshToken(string $id, string $tkRef): mixed
    {
        $service = $this->container->get(DataService::class);
        return $service->put('auth/tkref/' . rawurlencode($id), json_encode(
            ['tkRef' => $tkRef],
            JSON_THROW_ON_ERROR
        ));
    }

    protected function verifyToken(string $id, string $tkRef): mixed
    {
        $service = $this->container->get(DataService::class);
        $upstream = $service->post('auth/verify_token/' . rawurlencode($id), json_encode(
            ['tkRef' => $tkRef],
            JSON_THROW_ON_ERROR
        ));

        return json_decode((string) $upstream->getBody(), true);
    }
}
