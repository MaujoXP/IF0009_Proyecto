<?php

declare(strict_types=1);

namespace App\controllers;

use App\Models\Clase;
use App\Models\ReservaClase;
use App\Traits\JsonResponseTrait;
use Illuminate\Database\QueryException;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class Clases
{
    use JsonResponseTrait;

    public function __construct(private ContainerInterface $container)
    {
    }

    public function read(Request $request, Response $response, array $args): Response
    {
        $this->container->get('eloquent');

        if (isset($args['id'])) {
            $clase = Clase::find($args['id']);
            if ($clase === null) {
                return $this->json($response, ['error' => 'Clase no encontrada.'], 404);
            }
            return $this->json($response, ['data' => $clase->toArray()], 200);
        }

        $clases = Clase::query()->orderBy('dia_semana')->orderBy('hora_inicio')->get()->toArray();
        return $this->json($response, ['data' => $clases], 200);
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
        $dia = trim((string) ($params['dia_semana'] ?? ''));
        $activa = $params['activa'] ?? null;

        $query = Clase::query();
        if ($nombre !== '') {
            $query->where('nombre', 'like', "%{$nombre}%");
        }
        if ($dia !== '') {
            $query->where('dia_semana', $dia);
        }
        if ($activa !== null && $activa !== '') {
            $query->where('activa', filter_var($activa, FILTER_VALIDATE_BOOLEAN));
        }

                $total = (clone $query)->count('id');

        $fecha = trim((string) ($params['fecha'] ?? ''));
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha) !== 1) {
            $fecha = date('Y-m-d');
        }

        $clases = $query
            ->selectRaw(
                'clases.*, (SELECT COUNT(*) FROM reservas_clases rc WHERE rc.clase_id = clases.id AND rc.fecha_clase = ? AND rc.estado <> ?) AS ocupados',
                [$fecha, 'Cancelada']
            )
            ->orderBy('dia_semana')
            ->orderBy('hora_inicio')
            ->offset($offset)
            ->limit($limit)
            ->get()
            ->toArray();

        return $this->json($response, [
            'data' => $clases,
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
            $clase = Clase::create([
                'nombre' => trim((string) ($data['nombre'] ?? '')),
                'descripcion' => isset($data['descripcion']) ? trim((string) $data['descripcion']) : null,
                'instructor' => trim((string) ($data['instructor'] ?? '')),
                'dia_semana' => trim((string) ($data['dia_semana'] ?? '')),
                'hora_inicio' => trim((string) ($data['hora_inicio'] ?? '')),
                'hora_fin' => trim((string) ($data['hora_fin'] ?? '')),
                'cupo_maximo' => (int) ($data['cupo_maximo'] ?? 20),
                'activa' => array_key_exists('activa', $data) ? (bool) $data['activa'] : true,
            ]);
        } catch (QueryException) {
            return $this->json($response, ['error' => 'No se pudo crear la clase. Verifique horario y cupo.'], 422);
        }

        return $this->json($response, ['data' => $clase->toArray()], 201);
    }

    public function update(Request $request, Response $response, array $args): Response
    {
        $this->container->get('eloquent');
        $clase = Clase::find($args['id'] ?? null);
        if ($clase === null) {
            return $this->json($response, ['error' => 'Clase no encontrada.'], 404);
        }

        $data = $request->getParsedBody();
        $data = is_array($data) ? $data : [];
        $clase->fill(array_intersect_key(
            $data,
            array_flip(['nombre', 'descripcion', 'instructor', 'dia_semana', 'hora_inicio', 'hora_fin', 'cupo_maximo', 'activa'])
        ));

        try {
            $clase->save();
        } catch (QueryException) {
            return $this->json($response, ['error' => 'No se pudo actualizar la clase.'], 422);
        }

        return $this->json($response, ['data' => $clase->toArray()], 200);
    }

    public function delete(Request $request, Response $response, array $args): Response
    {
        $this->container->get('eloquent');
        $clase = Clase::find($args['id'] ?? null);
        if ($clase === null) {
            return $this->json($response, ['error' => 'Clase no encontrada.'], 404);
        }

        $clase->delete();
        return $this->json($response, ['message' => 'Clase eliminada exitosamente.'], 200);
    }

    public function reservar(Request $request, Response $response): Response
    {
        $data = $request->getParsedBody();
        $data = is_array($data) ? $data : [];

        $claseId = (int) ($data['clase_id'] ?? 0);
        $clienteId = (int) ($data['cliente_id'] ?? 0);
        $fechaClase = trim((string) ($data['fecha_clase'] ?? date('Y-m-d')));

        $eloquent = $this->container->get('eloquent');

        try {
            $eloquent->connection()->statement(
                'CALL sp_reservar_clase(?, ?, ?, @resultado)',
                [$claseId, $clienteId, $fechaClase]
            );
            $result = $eloquent->connection()->selectOne('SELECT @resultado AS resultado');
        } catch (QueryException) {
            return $this->json($response, ['error' => 'No se pudo realizar la reserva de la clase.'], 422);
        }

        $message = (string) ($result->resultado ?? '');
        if (str_starts_with($message, 'Error:')) {
            return $this->json($response, ['error' => $message], 409);
        }

        return $this->json($response, ['message' => $message], 201);
    }

    public function reservasPorCliente(Request $request, Response $response, array $args): Response
    {
        $this->container->get('eloquent');
        $clienteId = filter_var($args['id'] ?? null, FILTER_VALIDATE_INT);
        if ($clienteId === false || $clienteId < 1) {
            return $this->json($response, ['error' => 'Identificador de cliente inválido.'], 422);
        }

        $reservas = ReservaClase::query()
            ->select([
                'reservas_clases.id',
                'reservas_clases.clase_id',
                'clases.nombre as clase_nombre',
                'clases.instructor',
                'clases.dia_semana',
                'clases.hora_inicio',
                'clases.hora_fin',
                'reservas_clases.fecha_clase',
                'reservas_clases.estado',
            ])
            ->join('clases', 'clases.id', '=', 'reservas_clases.clase_id')
            ->where('reservas_clases.cliente_id', $clienteId)
            ->orderBy('reservas_clases.fecha_clase', 'desc')
            ->get()
            ->toArray();

        return $this->json($response, ['data' => $reservas], 200);
    }

    public function cancelarReserva(Request $request, Response $response, array $args): Response
    {
        $this->container->get('eloquent');
        $reserva = ReservaClase::find($args['id'] ?? null);
        if ($reserva === null) {
            return $this->json($response, ['error' => 'Reserva no encontrada.'], 404);
        }

        $reserva->estado = 'Cancelada';
        $reserva->save();

        return $this->json($response, [
            'message' => 'Reserva cancelada exitosamente.',
            'data' => $reserva->toArray(),
        ], 200);
    }
}
