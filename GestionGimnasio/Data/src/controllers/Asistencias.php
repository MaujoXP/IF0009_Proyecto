<?php

declare(strict_types=1);

namespace App\controllers;

use App\Models\Asistencia;
use App\Traits\JsonResponseTrait;
use PDO;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class Asistencias
{
    use JsonResponseTrait;

    public function __construct(private ContainerInterface $container)
    {
    }

    public function read(Request $request, Response $response): Response
    {
        $this->container->get('eloquent');
        $asistencias = Asistencia::query()
            ->select([
                'asistencias.id',
                'asistencias.cliente_id',
                'clientes.cedula',
                'clientes.nombre_completo as cliente_nombre',
                'clientes.codigo_qr',
                'asistencias.membresia_id',
                'asistencias.fecha_hora',
                'asistencias.acceso_permitido',
                'asistencias.observacion',
            ])
            ->join('clientes', 'clientes.id', '=', 'asistencias.cliente_id')
            ->orderBy('asistencias.fecha_hora', 'desc')
            ->limit(100)
            ->get()
            ->toArray();

        return $this->json($response, ['data' => $asistencias], 200);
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
        $clienteId = $params['cliente_id'] ?? null;
        $acceso = $params['acceso_permitido'] ?? null;

        $query = Asistencia::query()
            ->select([
                'asistencias.id',
                'asistencias.cliente_id',
                'clientes.cedula',
                'clientes.nombre_completo as cliente_nombre',
                'asistencias.fecha_hora',
                'asistencias.acceso_permitido',
                'asistencias.observacion',
            ])
            ->join('clientes', 'clientes.id', '=', 'asistencias.cliente_id');

        if ($clienteId !== null && $clienteId !== '') {
            $query->where('asistencias.cliente_id', (int) $clienteId);
        }
        if ($acceso !== null && $acceso !== '') {
            $query->where('asistencias.acceso_permitido', filter_var($acceso, FILTER_VALIDATE_BOOLEAN));
        }

        $total = (clone $query)->count('asistencias.id');
        $rows = $query->orderBy('asistencias.fecha_hora', 'desc')->offset($offset)->limit($limit)->get()->toArray();

        return $this->json($response, [
            'data' => $rows,
            'pagination' => [
                'offset' => $offset,
                'limit' => $limit,
                'total' => $total,
            ],
        ], 200);
    }

    public function porCliente(Request $request, Response $response, array $args): Response
    {
        $this->container->get('eloquent');
        $clienteId = filter_var($args['id'] ?? null, FILTER_VALIDATE_INT);
        if ($clienteId === false || $clienteId < 1) {
            return $this->json($response, ['error' => 'Identificador de cliente inválido.'], 422);
        }

        $asistencias = Asistencia::query()
            ->where('cliente_id', $clienteId)
            ->orderBy('fecha_hora', 'desc')
            ->limit(50)
            ->get()
            ->toArray();

        return $this->json($response, ['data' => $asistencias], 200);
    }

    public function escanearQr(Request $request, Response $response): Response
    {
        $data = $request->getParsedBody();
        $data = is_array($data) ? $data : [];
        $codigoQr = trim((string) ($data['codigo_qr'] ?? ''));

        if ($codigoQr === '') {
            return $this->json($response, ['error' => 'El código QR es obligatorio.'], 422);
        }

        /** @var PDO $pdo */
        $pdo = $this->container->get('base_datos');
        $stmt = $pdo->prepare('CALL sp_validar_acceso_qr(?, @acceso, @mensaje)');
        $stmt->execute([$codigoQr]);
        $clienteInfo = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        $stmt->closeCursor();

        $out = $pdo->query('SELECT @acceso AS acceso_permitido, @mensaje AS mensaje')->fetch(PDO::FETCH_ASSOC);
        $accesoPermitido = (bool) ($out['acceso_permitido'] ?? false);
        $mensaje = (string) ($out['mensaje'] ?? 'No se pudo validar el código QR.');

        if ($clienteInfo === null) {
            return $this->json($response, [
                'acceso_permitido' => false,
                'message' => $mensaje,
            ], 404);
        }

        return $this->json($response, [
            'acceso_permitido' => $accesoPermitido,
            'message' => $mensaje,
            'cliente' => $clienteInfo,
        ], 200);
    }
}
