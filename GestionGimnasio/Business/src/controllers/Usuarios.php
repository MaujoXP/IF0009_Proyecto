<?php

declare(strict_types=1);

namespace App\controllers;

use App\Services\DataService;
use App\Traits\ApiControllerTrait;
use App\Validators\UsuarioValidator;
use App\Validators\ValidatorHelper;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class Usuarios
{
    use ApiControllerTrait;

    public function __construct(private ContainerInterface $container)
    {
    }

    public function roles(Request $request, Response $response): Response
    {
        return $this->proxyCall($response, static fn(DataService $ds) => $ds->get('usuarios/roles'));
    }

    public function read(Request $request, Response $response, array $args): Response
    {
        if (isset($args['id'])) {
            $idErrors = ValidatorHelper::validateId($args['id']);
            if ($idErrors !== []) {
                return $this->json($response, ['errors' => $idErrors], 422);
            }
            $path = 'usuarios/' . rawurlencode((string) $args['id']);
        } else {
            $path = 'usuarios';
        }

        return $this->proxyCall($response, static fn(DataService $ds) => $ds->get($path));
    }

    public function filter(Request $request, Response $response, array $args): Response
    {
        $path = 'usuarios/filter/' . rawurlencode((string) $args['offset']) . '/' . rawurlencode((string) $args['limit']);
        $query = $request->getQueryParams();

        return $this->proxyCall($response, static fn(DataService $ds) => $ds->get($path, $query));
    }

    public function create(Request $request, Response $response): Response
    {
        $data = $this->readJsonBody($request);
        if ($data === null) {
            return $this->json($response, ['errors' => ['body' => 'Debe enviar un objeto JSON válido.']], 422);
        }

        $errors = (new UsuarioValidator())->validateCreate($data);
        if ($errors !== []) {
            return $this->json($response, ['errors' => $errors], 422);
        }

        return $this->proxyCall(
            $response,
            static fn(DataService $ds) => $ds->post('usuarios', json_encode($data, JSON_THROW_ON_ERROR))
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

        $errors = (new UsuarioValidator())->validateUpdate($data);
        if ($errors !== []) {
            return $this->json($response, ['errors' => $errors], 422);
        }

        $id = rawurlencode((string) $args['id']);
        return $this->proxyCall(
            $response,
            static fn(DataService $ds) => $ds->put('usuarios/' . $id, json_encode($data, JSON_THROW_ON_ERROR))
        );
    }

    public function delete(Request $request, Response $response, array $args): Response
    {
        $idErrors = ValidatorHelper::validateId($args['id'] ?? null);
        if ($idErrors !== []) {
            return $this->json($response, ['errors' => $idErrors], 422);
        }

        $currentId = (int) ($this->getTokenClaim($request, 'sub') ?? 0);
        if ($currentId === (int) $args['id']) {
            return $this->json($response, ['error' => 'No puede eliminar su propio usuario autenticado.'], 409);
        }

        $id = rawurlencode((string) $args['id']);
        return $this->proxyCall($response, static fn(DataService $ds) => $ds->delete('usuarios/' . $id));
    }
}
