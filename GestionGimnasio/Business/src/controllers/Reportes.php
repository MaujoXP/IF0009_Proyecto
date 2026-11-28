<?php

declare(strict_types=1);

namespace App\controllers;

use App\Services\DataService;
use App\Traits\ApiControllerTrait;
use App\Validators\ReporteValidator;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class Reportes
{
    use ApiControllerTrait;

    public function __construct(private ContainerInterface $container)
    {
    }

    public function dashboard(Request $request, Response $response): Response
    {
        return $this->proxyCall($response, static fn(DataService $ds) => $ds->get('reportes/dashboard'));
    }

    public function membresiasActivas(Request $request, Response $response): Response
    {
        return $this->handleReport($request, $response, 'reportes/membresias-activas', 'membresias_activas.csv');
    }

    public function ingresosPeriodo(Request $request, Response $response): Response
    {
        $params = $request->getQueryParams();
        $errors = (new ReporteValidator())->validatePeriodo($params);
        if ($errors !== []) {
            return $this->json($response, ['errors' => $errors], 422);
        }

        return $this->handleReport($request, $response, 'reportes/ingresos-periodo', 'ingresos_periodo.csv', $params);
    }

    public function clientesNuevosMes(Request $request, Response $response): Response
    {
        $params = $request->getQueryParams();
        $errors = (new ReporteValidator())->validateAnio($params['anio'] ?? null);
        if ($errors !== []) {
            return $this->json($response, ['errors' => $errors], 422);
        }

        return $this->handleReport($request, $response, 'reportes/clientes-nuevos-mes', 'clientes_nuevos_mes.csv', $params);
    }

    public function clientesMembresiaVencida(Request $request, Response $response): Response
    {
        return $this->handleReport($request, $response, 'reportes/clientes-membresia-vencida', 'clientes_membresia_vencida.csv');
    }

    private function handleReport(
        Request $request,
        Response $response,
        string $path,
        string $csvFilename,
        array $query = []
    ): Response {
        $export = strtolower((string) ($request->getQueryParams()['export'] ?? ''));

        try {
            $upstream = $this->container->get(DataService::class)->get($path, $query);
            if ($export !== 'csv' || $upstream->getStatusCode() !== 200) {
                return $this->proxyResponse($response, $upstream);
            }

            $payload = json_decode((string) $upstream->getBody(), true);
            $rows = is_array($payload['data'] ?? null) ? $payload['data'] : [];
            $csv = $this->toCsv($rows);

            $response->getBody()->write($csv);
            return $response
                ->withHeader('Content-Type', 'text/csv; charset=utf-8')
                ->withHeader('Content-Disposition', 'attachment; filename="' . $csvFilename . '"')
                ->withStatus(200);
        } catch (ConnectException) {
            return $this->json($response, ['error' => 'El servicio de datos no está disponible.'], 502);
        } catch (RequestException) {
            return $this->json($response, ['error' => 'No se pudo consultar el servicio de datos.'], 502);
        }
    }

    private function toCsv(array $rows): string
    {
        $handle = fopen('php://temp', 'r+b');
        fwrite($handle, "\xEF\xBB\xBF"); // BOM UTF-8 para compatibilidad con Excel
        if ($rows !== []) {
            fputcsv($handle, array_keys($rows[0]), ',', '"', '');
            foreach ($rows as $row) {
                fputcsv($handle, array_values($row), ',', '"', '');
            }
        }
        rewind($handle);
        $csv = stream_get_contents($handle) ?: '';
        fclose($handle);
        return $csv;
    }
}
