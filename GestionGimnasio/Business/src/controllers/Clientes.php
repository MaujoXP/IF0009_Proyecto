<?php

declare(strict_types=1);

namespace App\controllers;

use App\Services\DataService;
use App\Traits\ApiControllerTrait;
use App\Validators\ClienteValidator;
use App\Validators\ValidatorHelper;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class Clientes
{
    use ApiControllerTrait;

    public function __construct(private ContainerInterface $container)
    {
    }

    public function read(Request $request, Response $response, array $args): Response
    {
        if (isset($args['id'])) {
            $idErrors = ValidatorHelper::validateId($args['id']);
            if ($idErrors !== []) {
                return $this->json($response, ['errors' => $idErrors], 422);
            }
            $path = 'clientes/' . rawurlencode((string) $args['id']);
        } else {
            $path = 'clientes';
        }

        return $this->proxyCall($response, static fn(DataService $ds) => $ds->get($path));
    }

    public function filter(Request $request, Response $response, array $args): Response
    {
        $path = 'clientes/filter/' . rawurlencode((string) $args['offset']) . '/' . rawurlencode((string) $args['limit']);
        $query = $request->getQueryParams();

        return $this->proxyCall($response, static fn(DataService $ds) => $ds->get($path, $query));
    }

    public function byQr(Request $request, Response $response, array $args): Response
    {
        $codigo = trim((string) ($args['codigo'] ?? ''));
        if ($codigo === '') {
            return $this->json($response, ['errors' => ['codigo' => 'El código QR es obligatorio.']], 422);
        }

        return $this->proxyCall(
            $response,
            static fn(DataService $ds) => $ds->get('clientes/qr/' . rawurlencode($codigo))
        );
    }

    public function estadoMembresia(Request $request, Response $response, array $args): Response
    {
        $idErrors = ValidatorHelper::validateId($args['id'] ?? null);
        if ($idErrors !== []) {
            return $this->json($response, ['errors' => $idErrors], 422);
        }

        $id = rawurlencode((string) $args['id']);
        return $this->proxyCall($response, static fn(DataService $ds) => $ds->get('clientes/estado/' . $id));
    }

    public function miPerfil(Request $request, Response $response): Response
    {
        $usuarioId = (int) ($this->getTokenClaim($request, 'sub') ?? 0);
        if ($usuarioId < 1) {
            return $this->json($response, ['error' => 'Usuario no identificado en el token.'], 401);
        }

        return $this->proxyCall(
            $response,
            static fn(DataService $ds) => $ds->get('clientes/usuario/' . $usuarioId)
        );
    }

    public function miMembresia(Request $request, Response $response): Response
    {
        $usuarioId = (int) ($this->getTokenClaim($request, 'sub') ?? 0);
        if ($usuarioId < 1) {
            return $this->json($response, ['error' => 'Usuario no identificado en el token.'], 401);
        }

        return $this->proxyCall($response, function (DataService $ds) use ($usuarioId): Response {
            $perfilResp = $ds->get('clientes/usuario/' . $usuarioId);
            if ($perfilResp->getStatusCode() !== 200) {
                return $perfilResp;
            }
            $perfil = json_decode((string) $perfilResp->getBody(), true);
            $clienteId = (int) ($perfil['data']['cliente_id'] ?? 0);
            return $ds->get('membresias/cliente/' . $clienteId);
        });
    }

    public function create(Request $request, Response $response): Response
    {
        $data = $this->readJsonBody($request);
        if ($data === null) {
            return $this->json($response, ['errors' => ['body' => 'Debe enviar un objeto JSON válido.']], 422);
        }

        $errors = (new ClienteValidator())->validateCreate($data);
        if ($errors !== []) {
            return $this->json($response, ['errors' => $errors], 422);
        }

        return $this->proxyCall(
            $response,
            static fn(DataService $ds) => $ds->post('clientes', json_encode($data, JSON_THROW_ON_ERROR))
        );
    }

    public function update(Request $request, Response $response, array $args): Response
    {
        $idErrors = ValidatorHelper::validateId($args['id'] ?? null);
        if ($idErrors !== []) {
            return $this->json($response, ['errors' => $idErrors], 422);
        }

        $data = $this->readJsonBody($request);
        if ($data === null) {
            return $this->json($response, ['errors' => ['body' => 'Debe enviar un objeto JSON válido.']], 422);
        }

        $errors = (new ClienteValidator())->validateUpdate($data);
        if ($errors !== []) {
            return $this->json($response, ['errors' => $errors], 422);
        }

        $id = rawurlencode((string) $args['id']);
        return $this->proxyCall(
            $response,
            static fn(DataService $ds) => $ds->put('clientes/' . $id, json_encode($data, JSON_THROW_ON_ERROR))
        );
    }

    public function delete(Request $request, Response $response, array $args): Response
    {
        $idErrors = ValidatorHelper::validateId($args['id'] ?? null);
        if ($idErrors !== []) {
            return $this->json($response, ['errors' => $idErrors], 422);
        }

        $id = rawurlencode((string) $args['id']);
        return $this->proxyCall($response, static fn(DataService $ds) => $ds->delete('clientes/' . $id));
    }
}
