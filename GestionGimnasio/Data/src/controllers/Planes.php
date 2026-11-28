<?php

declare(strict_types=1);

namespace App\controllers;

use App\Models\PlanMembresia;
use App\Traits\JsonResponseTrait;
use Illuminate\Database\QueryException;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class Planes
{
    use JsonResponseTrait;

    public function __construct(private ContainerInterface $container)
    {
    }

    public function read(Request $request, Response $response, array $args): Response
    {
        $this->container->get('eloquent');

        if (isset($args['id'])) {
            $plan = PlanMembresia::find($args['id']);
            if ($plan === null) {
                return $this->json($response, ['error' => 'Plan de membresía no encontrado.'], 404);
            }
            return $this->json($response, ['data' => $plan->toArray()], 200);
        }

        $planes = PlanMembresia::query()->orderBy('precio')->get()->toArray();
        return $this->json($response, ['data' => $planes], 200);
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
        $nombre = trim((string) ($params['nombre'] ?? ''));
        $activo = $params['activo'] ?? null;

        $query = PlanMembresia::query();
        if ($nombre !== '') {
            $query->where('nombre', 'like', "%{$nombre}%");
        }
        if ($activo !== null && $activo !== '') {
            $query->where('activo', filter_var($activo, FILTER_VALIDATE_BOOLEAN));
        }

        $total = (clone $query)->count('id');
        $planes = $query->orderBy('precio')->offset($offset)->limit($limit)->get()->toArray();

        return $this->json($response, [
            'data' => $planes,
            'pagination' => [
                'offset' => $offset,
                'limit' => $limit,
                'total' => $total,
            ],
        ], 200);
    }

    public function create(Request $request, Response $response): Response
    {
        $data = $request->getParsedBody();
        $data = is_array($data) ? $data : [];

        $this->container->get('eloquent');

        try {
            $plan = PlanMembresia::create([
                'nombre' => trim((string) ($data['nombre'] ?? '')),
                'descripcion' => isset($data['descripcion']) ? trim((string) $data['descripcion']) : null,
                'duracion_dias' => (int) ($data['duracion_dias'] ?? 0),
                'precio' => (float) ($data['precio'] ?? 0),
                'activo' => array_key_exists('activo', $data) ? (bool) $data['activo'] : true,
            ]);
        } catch (QueryException $exception) {
            if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {
                return $this->json($response, ['error' => 'Ya existe un plan de membresía con ese nombre.'], 409);
            }
            return $this->json($response, ['error' => 'No se pudo crear el plan de membresía.'], 422);
        }

        return $this->json($response, ['data' => $plan->toArray()], 201);
    }

    public function update(Request $request, Response $response, array $args): Response
    {
        $this->container->get('eloquent');
        $plan = PlanMembresia::find($args['id'] ?? null);
        if ($plan === null) {
            return $this->json($response, ['error' => 'Plan de membresía no encontrado.'], 404);
        }

        $data = $request->getParsedBody();
        $data = is_array($data) ? $data : [];

        $plan->fill(array_intersect_key($data, array_flip(['nombre', 'descripcion', 'duracion_dias', 'precio', 'activo'])));

        try {
            $plan->save();
        } catch (QueryException $exception) {
            if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {
                return $this->json($response, ['error' => 'Ya existe otro plan con ese nombre.'], 409);
            }
            return $this->json($response, ['error' => 'No se pudo actualizar el plan de membresía.'], 422);
        }

        return $this->json($response, ['data' => $plan->toArray()], 200);
    }

    public function delete(Request $request, Response $response, array $args): Response
    {
        $eloquent = $this->container->get('eloquent');
        $plan = PlanMembresia::find($args['id'] ?? null);
        if ($plan === null) {
            return $this->json($response, ['error' => 'Plan de membresía no encontrado.'], 404);
        }

        if ($eloquent->table('membresias')->where('plan_id', $plan->id)->exists()) {
            return $this->json($response, [
                'error' => 'No se puede eliminar el plan porque existen membresías asociadas.',
            ], 409);
        }

        $plan->delete();
        return $this->json($response, ['message' => 'Plan eliminado exitosamente.'], 200);
    }
}
