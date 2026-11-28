<?php

declare(strict_types=1);

namespace App\controllers;

use App\Models\Membresia;
use App\Traits\JsonResponseTrait;
use Illuminate\Database\QueryException;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class Membresias
{
    use JsonResponseTrait;

    public function __construct(private ContainerInterface $container)
    {
    }

    public function read(Request $request, Response $response, array $args): Response
    {
        $this->container->get('eloquent');

        $baseQuery = Membresia::query()
            ->select([
                'membresias.id',
                'membresias.cliente_id',
                'clientes.cedula',
                'clientes.nombre_completo as cliente_nombre',
                'membresias.plan_id',
                'planes_membresia.nombre as plan_nombre',
                'planes_membresia.precio as plan_precio',
                'membresias.fecha_inicio',
                'membresias.fecha_fin',
                'membresias.estado',
                'membresias.creado_en',
            ])
            ->join('clientes', 'clientes.id', '=', 'membresias.cliente_id')
            ->join('planes_membresia', 'planes_membresia.id', '=', 'membresias.plan_id');

        if (isset($args['id'])) {
            $membresia = $baseQuery->where('membresias.id', $args['id'])->first();
            if ($membresia === null) {
                return $this->json($response, ['error' => 'Membresía no encontrada.'], 404);
            }
            return $this->json($response, ['data' => $membresia->toArray()], 200);
        }

        $membresias = $baseQuery->orderBy('membresias.id', 'desc')->get()->toArray();
        return $this->json($response, ['data' => $membresias], 200);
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
        $estado = trim((string) ($params['estado'] ?? ''));
        $clienteId = $params['cliente_id'] ?? null;
        $planId = $params['plan_id'] ?? null;
        $busqueda = trim((string) ($params['q'] ?? $params['nombre'] ?? ''));

        $query = Membresia::query()
            ->select([
                'membresias.id',
                'membresias.cliente_id',
                'clientes.cedula',
                'clientes.nombre_completo as cliente_nombre',
                'membresias.plan_id',
                'planes_membresia.nombre as plan_nombre',
                'planes_membresia.precio as plan_precio',
                'membresias.fecha_inicio',
                'membresias.fecha_fin',
                'membresias.estado',
            ])
            ->join('clientes', 'clientes.id', '=', 'membresias.cliente_id')
            ->join('planes_membresia', 'planes_membresia.id', '=', 'membresias.plan_id');

        if ($estado !== '') {
            $query->where('membresias.estado', $estado);
        }
        if ($clienteId !== null && $clienteId !== '') {
            $query->where('membresias.cliente_id', (int) $clienteId);
        }
        if ($planId !== null && $planId !== '') {
            $query->where('membresias.plan_id', (int) $planId);
        }
        if ($busqueda !== '') {
            $query->where(function ($sub) use ($busqueda): void {
                $sub->where('clientes.nombre_completo', 'like', "%{$busqueda}%")
                    ->orWhere('clientes.cedula', 'like', "%{$busqueda}%");
            });
        }

        $total = (clone $query)->count('membresias.id');
        $membresias = $query
            ->orderBy('membresias.id', 'desc')
            ->offset($offset)
            ->limit($limit)
            ->get()
            ->toArray();

        return $this->json($response, [
            'data' => $membresias,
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

        $membresias = Membresia::query()
            ->select([
                'membresias.id',
                'membresias.cliente_id',
                'membresias.plan_id',
                'planes_membresia.nombre as plan_nombre',
                'planes_membresia.duracion_dias',
                'planes_membresia.precio',
                'membresias.fecha_inicio',
                'membresias.fecha_fin',
                'membresias.estado',
            ])
            ->join('planes_membresia', 'planes_membresia.id', '=', 'membresias.plan_id')
            ->where('membresias.cliente_id', $clienteId)
            ->orderBy('membresias.fecha_fin', 'desc')
            ->get()
            ->toArray();

        return $this->json($response, ['data' => $membresias], 200);
    }

    public function asignarConPago(Request $request, Response $response): Response
    {
        $data = $request->getParsedBody();
        $data = is_array($data) ? $data : [];

        $clienteId = (int) ($data['cliente_id'] ?? 0);
        $planId = (int) ($data['plan_id'] ?? 0);
        $fechaInicio = trim((string) ($data['fecha_inicio'] ?? date('Y-m-d')));
        $metodoPago = trim((string) ($data['metodo_pago'] ?? 'Efectivo'));
        $referencia = isset($data['referencia']) && trim((string) $data['referencia']) !== ''
            ? trim((string) $data['referencia'])
            : null;
        $registradoPor = isset($data['registrado_por']) ? (int) $data['registrado_por'] : null;

        $eloquent = $this->container->get('eloquent');

        try {
            $eloquent->connection()->statement(
                'CALL sp_asignar_membresia_y_pago(?, ?, ?, ?, ?, ?, @membresia_id, @resultado)',
                [$clienteId, $planId, $fechaInicio, $metodoPago, $referencia, $registradoPor]
            );
            $result = $eloquent->connection()->selectOne('SELECT @membresia_id AS membresia_id, @resultado AS resultado');
        } catch (QueryException) {
            return $this->json($response, [
                'error' => 'No fue posible asignar la membresía. Verifique cliente, plan y método de pago.',
            ], 422);
        }

        $message = (string) ($result->resultado ?? '');
        if (str_starts_with($message, 'Error:')) {
            $status = str_contains($message, 'no existe') ? 404 : 409;
            return $this->json($response, ['error' => $message], $status);
        }

        return $this->json($response, [
            'message' => $message,
            'membresia_id' => $result->membresia_id !== null ? (int) $result->membresia_id : null,
        ], 201);
    }

    public function actualizarVencidas(Request $request, Response $response): Response
    {
        $eloquent = $this->container->get('eloquent');
        $rows = $eloquent->connection()->select('CALL sp_actualizar_membresias_vencidas()');
        $actualizadas = (int) ($rows[0]->actualizadas ?? 0);

        return $this->json($response, [
            'message' => 'Estado de membresías actualizado.',
            'actualizadas' => $actualizadas,
        ], 200);
    }

    public function create(Request $request, Response $response): Response
    {
        $data = $request->getParsedBody();
        $data = is_array($data) ? $data : [];

        $this->container->get('eloquent');

        try {
            $membresia = Membresia::create([
                'cliente_id' => (int) ($data['cliente_id'] ?? 0),
                'plan_id' => (int) ($data['plan_id'] ?? 0),
                'fecha_inicio' => trim((string) ($data['fecha_inicio'] ?? date('Y-m-d'))),
                'fecha_fin' => trim((string) ($data['fecha_fin'] ?? date('Y-m-d'))),
                'estado' => trim((string) ($data['estado'] ?? 'Pendiente')),
            ]);
        } catch (QueryException) {
            return $this->json($response, [
                'error' => 'No se pudo crear la membresía. Verifique cliente, plan y rango de fechas.',
            ], 422);
        }

        return $this->json($response, ['data' => $membresia->toArray()], 201);
    }

    public function update(Request $request, Response $response, array $args): Response
    {
        $this->container->get('eloquent');
        $membresia = Membresia::find($args['id'] ?? null);
        if ($membresia === null) {
            return $this->json($response, ['error' => 'Membresía no encontrada.'], 404);
        }

        $data = $request->getParsedBody();
        $data = is_array($data) ? $data : [];
        $membresia->fill(array_intersect_key($data, array_flip(['plan_id', 'fecha_inicio', 'fecha_fin', 'estado'])));

        try {
            $membresia->save();
        } catch (QueryException) {
            return $this->json($response, ['error' => 'No se pudo actualizar la membresía.'], 422);
        }

        return $this->json($response, ['data' => $membresia->toArray()], 200);
    }

    public function delete(Request $request, Response $response, array $args): Response
    {
        $eloquent = $this->container->get('eloquent');
        $membresia = Membresia::find($args['id'] ?? null);
        if ($membresia === null) {
            return $this->json($response, ['error' => 'Membresía no encontrada.'], 404);
        }

        if ($eloquent->table('pagos')->where('membresia_id', $membresia->id)->exists()) {
            return $this->json($response, [
                'error' => 'No se puede eliminar la membresía porque tiene pagos asociados.',
            ], 409);
        }

        $membresia->delete();
        return $this->json($response, ['message' => 'Membresía eliminada exitosamente.'], 200);
    }
}
