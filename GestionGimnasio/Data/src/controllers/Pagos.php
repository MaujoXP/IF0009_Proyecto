<?php

declare(strict_types=1);

namespace App\controllers;

use App\Models\Pago;
use App\Traits\JsonResponseTrait;
use Illuminate\Database\QueryException;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class Pagos
{
    use JsonResponseTrait;

    public function __construct(private ContainerInterface $container)
    {
    }

    public function read(Request $request, Response $response, array $args): Response
    {
        $this->container->get('eloquent');

        $baseQuery = Pago::query()
            ->select([
                'pagos.id',
                'pagos.membresia_id',
                'pagos.cliente_id',
                'clientes.cedula',
                'clientes.nombre_completo as cliente_nombre',
                'planes_membresia.nombre as plan_nombre',
                'pagos.registrado_por',
                'pagos.monto',
                'pagos.metodo_pago',
                'pagos.referencia',
                'pagos.fecha_pago',
                'pagos.estado',
                'pagos.notas',
            ])
            ->join('clientes', 'clientes.id', '=', 'pagos.cliente_id')
            ->join('membresias', 'membresias.id', '=', 'pagos.membresia_id')
            ->join('planes_membresia', 'planes_membresia.id', '=', 'membresias.plan_id');

        if (isset($args['id'])) {
            $pago = $baseQuery->where('pagos.id', $args['id'])->first();
            if ($pago === null) {
                return $this->json($response, ['error' => 'Pago no encontrado.'], 404);
            }
            return $this->json($response, ['data' => $pago->toArray()], 200);
        }

        $pagos = $baseQuery->orderBy('pagos.fecha_pago', 'desc')->get()->toArray();
        return $this->json($response, ['data' => $pagos], 200);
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
        $metodoPago = trim((string) ($params['metodo_pago'] ?? ''));
        $estado = trim((string) ($params['estado'] ?? ''));
        $fechaInicio = trim((string) ($params['fecha_inicio'] ?? ''));
        $fechaFin = trim((string) ($params['fecha_fin'] ?? ''));

        $query = Pago::query()
            ->select([
                'pagos.id',
                'pagos.membresia_id',
                'pagos.cliente_id',
                'clientes.cedula',
                'clientes.nombre_completo as cliente_nombre',
                'planes_membresia.nombre as plan_nombre',
                'pagos.monto',
                'pagos.metodo_pago',
                'pagos.referencia',
                'pagos.fecha_pago',
                'pagos.estado',
                'pagos.notas',
            ])
            ->join('clientes', 'clientes.id', '=', 'pagos.cliente_id')
            ->join('membresias', 'membresias.id', '=', 'pagos.membresia_id')
            ->join('planes_membresia', 'planes_membresia.id', '=', 'membresias.plan_id');

        if ($clienteId !== null && $clienteId !== '') {
            $query->where('pagos.cliente_id', (int) $clienteId);
        }
        if ($metodoPago !== '') {
            $query->where('pagos.metodo_pago', $metodoPago);
        }
        if ($estado !== '') {
            $query->where('pagos.estado', $estado);
        }
        if ($fechaInicio !== '') {
            $query->whereDate('pagos.fecha_pago', '>=', $fechaInicio);
        }
        if ($fechaFin !== '') {
            $query->whereDate('pagos.fecha_pago', '<=', $fechaFin);
        }

        $total = (clone $query)->count('pagos.id');
        $pagos = $query
            ->orderBy('pagos.fecha_pago', 'desc')
            ->offset($offset)
            ->limit($limit)
            ->get()
            ->toArray();

        return $this->json($response, [
            'data' => $pagos,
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

        $pagos = Pago::query()
            ->select([
                'pagos.id',
                'pagos.membresia_id',
                'planes_membresia.nombre as plan_nombre',
                'pagos.monto',
                'pagos.metodo_pago',
                'pagos.referencia',
                'pagos.fecha_pago',
                'pagos.estado',
                'pagos.notas',
            ])
            ->join('membresias', 'membresias.id', '=', 'pagos.membresia_id')
            ->join('planes_membresia', 'planes_membresia.id', '=', 'membresias.plan_id')
            ->where('pagos.cliente_id', $clienteId)
            ->orderBy('pagos.fecha_pago', 'desc')
            ->get()
            ->toArray();

        return $this->json($response, ['data' => $pagos], 200);
    }

    public function create(Request $request, Response $response): Response
    {
        $data = $request->getParsedBody();
        $data = is_array($data) ? $data : [];

        $membresiaId = (int) ($data['membresia_id'] ?? 0);
        $monto = (float) ($data['monto'] ?? 0);
        $metodoPago = trim((string) ($data['metodo_pago'] ?? 'Efectivo'));
        $referencia = isset($data['referencia']) && trim((string) $data['referencia']) !== ''
            ? trim((string) $data['referencia'])
            : null;
        $registradoPor = isset($data['registrado_por']) ? (int) $data['registrado_por'] : null;
        $notas = isset($data['notas']) && trim((string) $data['notas']) !== ''
            ? trim((string) $data['notas'])
            : null;

        $eloquent = $this->container->get('eloquent');

        try {
            $eloquent->connection()->statement(
                'CALL sp_registrar_pago(?, ?, ?, ?, ?, ?, @pago_id, @resultado)',
                [$membresiaId, $monto, $metodoPago, $referencia, $registradoPor, $notas]
            );
            $result = $eloquent->connection()->selectOne('SELECT @pago_id AS pago_id, @resultado AS resultado');
        } catch (QueryException) {
            return $this->json($response, [
                'error' => 'No fue posible registrar el pago. Verifique la membresía y el método de pago.',
            ], 422);
        }

        $message = (string) ($result->resultado ?? '');
        if (str_starts_with($message, 'Error:')) {
            $status = str_contains($message, 'no existe') ? 404 : 409;
            return $this->json($response, ['error' => $message], $status);
        }

        return $this->json($response, [
            'message' => $message,
            'pago_id' => $result->pago_id !== null ? (int) $result->pago_id : null,
        ], 201);
    }

    public function update(Request $request, Response $response, array $args): Response
    {
        $this->container->get('eloquent');
        $pago = Pago::find($args['id'] ?? null);
        if ($pago === null) {
            return $this->json($response, ['error' => 'Pago no encontrado.'], 404);
        }

        $data = $request->getParsedBody();
        $data = is_array($data) ? $data : [];
        $pago->fill(array_intersect_key($data, array_flip(['monto', 'metodo_pago', 'referencia', 'estado', 'notas'])));

        try {
            $pago->save();
        } catch (QueryException) {
            return $this->json($response, ['error' => 'No se pudo actualizar el pago.'], 422);
        }

        return $this->json($response, ['data' => $pago->toArray()], 200);
    }

    public function anular(Request $request, Response $response, array $args): Response
    {
        $this->container->get('eloquent');
        $pago = Pago::find($args['id'] ?? null);
        if ($pago === null) {
            return $this->json($response, ['error' => 'Pago no encontrado.'], 404);
        }

        if ($pago->estado === 'Anulado') {
            return $this->json($response, ['error' => 'El pago ya se encuentra anulado.'], 409);
        }

        $pago->estado = 'Anulado';
        $pago->save();

        return $this->json($response, [
            'message' => 'Pago anulado exitosamente.',
            'data' => $pago->toArray(),
        ], 200);
    }

    public function delete(Request $request, Response $response, array $args): Response
    {
        $this->container->get('eloquent');
        $pago = Pago::find($args['id'] ?? null);
        if ($pago === null) {
            return $this->json($response, ['error' => 'Pago no encontrado.'], 404);
        }

        $pago->delete();
        return $this->json($response, ['message' => 'Pago eliminado exitosamente.'], 200);
    }
}
