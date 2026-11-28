<?php

declare(strict_types=1);

namespace App\controllers;

use App\Traits\JsonResponseTrait;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class Reportes
{
    use JsonResponseTrait;

    public function __construct(private ContainerInterface $container)
    {
    }

    public function dashboard(Request $request, Response $response): Response
    {
        $eloquent = $this->container->get('eloquent');
        $resumen = $eloquent->connection()->selectOne('CALL sp_resumen_dashboard()');

        return $this->json($response, [
            'data' => $resumen !== null ? (array) $resumen : [],
        ], 200);
    }

    public function membresiasActivas(Request $request, Response $response): Response
    {
        $eloquent = $this->container->get('eloquent');
        $rows = $eloquent->connection()->select('CALL sp_reporte_membresias_activas()');

        return $this->json($response, [
            'data' => array_map(static fn($r) => (array) $r, $rows),
            'total' => count($rows),
        ], 200);
    }

    public function ingresosPeriodo(Request $request, Response $response): Response
    {
        $params = $request->getQueryParams();
        $fechaInicio = trim((string) ($params['fecha_inicio'] ?? date('Y-m-01')));
        $fechaFin = trim((string) ($params['fecha_fin'] ?? date('Y-m-d')));

        $eloquent = $this->container->get('eloquent');
        $rows = $eloquent->connection()->select(
            'CALL sp_reporte_ingresos_periodo(?, ?)',
            [$fechaInicio, $fechaFin]
        );
        $totalRow = $eloquent->connection()->selectOne(
            'SELECT fn_ingresos_periodo(?, ?) AS total_ingresos',
            [$fechaInicio, $fechaFin]
        );

        return $this->json($response, [
            'data' => array_map(static fn($r) => (array) $r, $rows),
            'resumen' => [
                'fecha_inicio' => $fechaInicio,
                'fecha_fin' => $fechaFin,
                'cantidad_pagos' => count($rows),
                'total_ingresos' => (float) ($totalRow->total_ingresos ?? 0),
            ],
        ], 200);
    }

    public function clientesNuevosMes(Request $request, Response $response): Response
    {
        $params = $request->getQueryParams();
        $anio = (int) ($params['anio'] ?? date('Y'));

        $eloquent = $this->container->get('eloquent');
        $rows = $eloquent->connection()->select('CALL sp_reporte_clientes_nuevos_mes(?)', [$anio]);

        return $this->json($response, [
            'data' => array_map(static fn($r) => (array) $r, $rows),
            'anio' => $anio,
        ], 200);
    }

    public function clientesMembresiaVencida(Request $request, Response $response): Response
    {
        $eloquent = $this->container->get('eloquent');
        $rows = $eloquent->connection()->select('CALL sp_reporte_clientes_membresia_vencida()');

        return $this->json($response, [
            'data' => array_map(static fn($r) => (array) $r, $rows),
            'total' => count($rows),
        ], 200);
    }
}
