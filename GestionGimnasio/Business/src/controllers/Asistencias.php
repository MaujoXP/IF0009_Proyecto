<?php

declare(strict_types=1);

namespace App\controllers;

use App\Services\DataService;
use App\Traits\ApiControllerTrait;
use App\Validators\ValidatorHelper;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class Asistencias
{
    use ApiControllerTrait;

    public function __construct(private ContainerInterface $container)
    {
    }

    public function read(Request $request, Response $response): Response
    {
        return $this->proxyCall($response, static fn(DataService $ds) => $ds->get('asistencias'));
    }

    public function filter(Request $request, Response $response, array $args): Response
    {
        $path = 'asistencias/filter/' . rawurlencode((string) $args['offset']) . '/' . rawurlencode((string) $args['limit']);
        $query = $request->getQueryParams();

        return $this->proxyCall($response, static fn(DataService $ds) => $ds->get($path, $query));
    }

    public function porCliente(Request $request, Response $response, array $args): Response
    {
        $idErrors = ValidatorHelper::validateId($args['id'] ?? null, 'cliente_id');
        if ($idErrors !== []) {
            return $this->json($response, ['errors' => $idErrors], 422);
        }

        $id = rawurlencode((string) $args['id']);
        return $this->proxyCall($response, static fn(DataService $ds) => $ds->get('asistencias/cliente/' . $id));
    }

    public function escanearQr(Request $request, Response $response): Response
    {
        $data = $this->readJsonBody($request);
        if ($data === null || trim((string) ($data['codigo_qr'] ?? '')) === '') {
            return $this->json($response, [
                'errors' => ['codigo_qr' => 'El código QR escaneado es obligatorio.'],
            ], 422);
        }

        return $this->proxyCall(
            $response,
            static fn(DataService $ds) => $ds->post('asistencias/escanear-qr', json_encode([
                'codigo_qr' => trim((string) $data['codigo_qr']),
            ], JSON_THROW_ON_ERROR))
        );
    }
}
