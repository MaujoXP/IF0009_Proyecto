<?php

declare(strict_types=1);

namespace App\controllers;

use App\Services\DataService;
use App\Traits\ApiControllerTrait;
use App\Validators\PlanValidator;
use App\Validators\ValidatorHelper;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class Planes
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
            $path = 'planes/' . rawurlencode((string) $args['id']);
        } else {
            $path = 'planes';
        }

        return $this->proxyCall($response, static fn(DataService $ds) => $ds->get($path));
    }

    public function filter(Request $request, Response $response, array $args): Response
    {
        $path = 'planes/filter/' . rawurlencode((string) $args['offset']) . '/' . rawurlencode((string) $args['limit']);
        $query = $request->getQueryParams();

        return $this->proxyCall($response, static fn(DataService $ds) => $ds->get($path, $query));
    }

    public function create(Request $request, Response $response): Response
    {
        $data = $this->readJsonBody($request);
        if ($data === null) {
            return $this->json($response, ['errors' => ['body' => 'Debe enviar un objeto JSON válido.']], 422);
        }

        $errors = (new PlanValidator())->validateCreate($data);
        if ($errors !== []) {
            return $this->json($response, ['errors' => $errors], 422);
        }

        return $this->proxyCall(
            $response,
            static fn(DataService $ds) => $ds->post('planes', json_encode($data, JSON_THROW_ON_ERROR))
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

        $errors = (new PlanValidator())->validateUpdate($data);
        if ($errors !== []) {
            return $this->json($response, ['errors' => $errors], 422);
        }

        $id = rawurlencode((string) $args['id']);
        return $this->proxyCall(
            $response,
            static fn(DataService $ds) => $ds->put('planes/' . $id, json_encode($data, JSON_THROW_ON_ERROR))
        );
    }

    public function delete(Request $request, Response $response, array $args): Response
    {
        $idErrors = ValidatorHelper::validateId($args['id'] ?? null);
        if ($idErrors !== []) {
            return $this->json($response, ['errors' => $idErrors], 422);
        }

        $id = rawurlencode((string) $args['id']);
        return $this->proxyCall($response, static fn(DataService $ds) => $ds->delete('planes/' . $id));
    }
}
