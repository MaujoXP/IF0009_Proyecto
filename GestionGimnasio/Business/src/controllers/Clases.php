<?php

declare(strict_types=1);

namespace App\controllers;

use App\Services\DataService;
use App\Traits\ApiControllerTrait;
use App\Validators\ClaseValidator;
use App\Validators\ValidatorHelper;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class Clases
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
            $path = 'clases/' . rawurlencode((string) $args['id']);
        } else {
            $path = 'clases';
        }

        return $this->proxyCall($response, static fn(DataService $ds) => $ds->get($path));
    }

    public function filter(Request $request, Response $response, array $args): Response
    {
        $path = 'clases/filter/' . rawurlencode((string) $args['offset']) . '/' . rawurlencode((string) $args['limit']);
        $query = $request->getQueryParams();

        return $this->proxyCall($response, static fn(DataService $ds) => $ds->get($path, $query));
    }

    public function create(Request $request, Response $response): Response
    {
        $data = $this->readJsonBody($request);
        if ($data === null) {
            return $this->json($response, ['errors' => ['body' => 'Debe enviar un objeto JSON válido.']], 422);
        }

        $errors = (new ClaseValidator())->validateCreate($data);
        if ($errors !== []) {
            return $this->json($response, ['errors' => $errors], 422);
        }

        return $this->proxyCall(
            $response,
            static fn(DataService $ds) => $ds->post('clases', json_encode($data, JSON_THROW_ON_ERROR))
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

        $errors = (new ClaseValidator())->validateUpdate($data);
        if ($errors !== []) {
            return $this->json($response, ['errors' => $errors], 422);
        }

        $id = rawurlencode((string) $args['id']);
        return $this->proxyCall(
            $response,
            static fn(DataService $ds) => $ds->put('clases/' . $id, json_encode($data, JSON_THROW_ON_ERROR))
        );
    }

    public function delete(Request $request, Response $response, array $args): Response
    {
        $idErrors = ValidatorHelper::validateId($args['id'] ?? null);
        if ($idErrors !== []) {
            return $this->json($response, ['errors' => $idErrors], 422);
        }

        $id = rawurlencode((string) $args['id']);
        return $this->proxyCall($response, static fn(DataService $ds) => $ds->delete('clases/' . $id));
    }

    public function reservar(Request $request, Response $response): Response
    {
        $data = $this->readJsonBody($request);
        if ($data === null) {
            return $this->json($response, ['errors' => ['body' => 'Debe enviar un objeto JSON válido.']], 422);
        }

        $errors = (new ClaseValidator())->validateReserva($data);
        if ($errors !== []) {
            return $this->json($response, ['errors' => $errors], 422);
        }

        return $this->proxyCall(
            $response,
            static fn(DataService $ds) => $ds->post('clases/reservar', json_encode($data, JSON_THROW_ON_ERROR))
        );
    }

    public function reservasPorCliente(Request $request, Response $response, array $args): Response
    {
        $idErrors = ValidatorHelper::validateId($args['id'] ?? null, 'cliente_id');
        if ($idErrors !== []) {
            return $this->json($response, ['errors' => $idErrors], 422);
        }

        $id = rawurlencode((string) $args['id']);
        return $this->proxyCall($response, static fn(DataService $ds) => $ds->get('clases/reservas/cliente/' . $id));
    }

    public function cancelarReserva(Request $request, Response $response, array $args): Response
    {
        $idErrors = ValidatorHelper::validateId($args['id'] ?? null);
        if ($idErrors !== []) {
            return $this->json($response, ['errors' => $idErrors], 422);
        }

        $id = rawurlencode((string) $args['id']);
        return $this->proxyCall($response, static fn(DataService $ds) => $ds->patch('clases/reservas/' . $id . '/cancelar'));
    }
}
