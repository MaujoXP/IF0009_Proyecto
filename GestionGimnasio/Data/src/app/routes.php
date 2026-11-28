<?php

declare(strict_types=1);

namespace App\controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

$app->get('/', function (Request $request, Response $response): Response {
    $response->getBody()->write(json_encode([
        'service' => 'GestionGimnasio Data API',
        'status' => 'ok',
    ], JSON_UNESCAPED_UNICODE));
    return $response->withHeader('Content-Type', 'application/json; charset=utf-8');
});

$app->group('/api', function (RouteCollectorProxy $api): void {
    $api->group('/auth', function (RouteCollectorProxy $endpoint): void {
        $endpoint->post('/credentials', Auth::class . ':credentials');
        $endpoint->put('/tkref/{id}', Auth::class . ':updateTokenRef');
        $endpoint->post('/verify_token/{id}', Auth::class . ':verifyToken');
    });

    $api->group('/usuarios', function (RouteCollectorProxy $endpoint): void {
        $endpoint->get('/roles', Usuarios::class . ':roles');
        $endpoint->get('/filter/{offset}/{limit}', Usuarios::class . ':filter');
        $endpoint->get('[/{id}]', Usuarios::class . ':read');
        $endpoint->post('', Usuarios::class . ':create');
        $endpoint->put('/{id}', Usuarios::class . ':update');
        $endpoint->delete('/{id}', Usuarios::class . ':delete');
    });

    $api->group('/clientes', function (RouteCollectorProxy $endpoint): void {
        $endpoint->get('/filter/{offset}/{limit}', Clientes::class . ':filter');
        $endpoint->get('/qr/{codigo}', Clientes::class . ':byQr');
        $endpoint->get('/usuario/{usuario_id}', Clientes::class . ':byUsuario');
        $endpoint->get('/estado/{id}', Clientes::class . ':estadoMembresia');
        $endpoint->get('[/{id}]', Clientes::class . ':read');
        $endpoint->post('', Clientes::class . ':create');
        $endpoint->put('/{id}', Clientes::class . ':update');
        $endpoint->delete('/{id}', Clientes::class . ':delete');
    });

    $api->group('/planes', function (RouteCollectorProxy $endpoint): void {
        $endpoint->get('/filter/{offset}/{limit}', Planes::class . ':filter');
        $endpoint->get('[/{id}]', Planes::class . ':read');
        $endpoint->post('', Planes::class . ':create');
        $endpoint->put('/{id}', Planes::class . ':update');
        $endpoint->delete('/{id}', Planes::class . ':delete');
    });

    $api->group('/membresias', function (RouteCollectorProxy $endpoint): void {
        $endpoint->get('/filter/{offset}/{limit}', Membresias::class . ':filter');
        $endpoint->get('/cliente/{id}', Membresias::class . ':porCliente');
        $endpoint->post('/asignar', Membresias::class . ':asignarConPago');
        $endpoint->post('/vencidas/actualizar', Membresias::class . ':actualizarVencidas');
        $endpoint->get('[/{id}]', Membresias::class . ':read');
        $endpoint->post('', Membresias::class . ':create');
        $endpoint->put('/{id}', Membresias::class . ':update');
        $endpoint->delete('/{id}', Membresias::class . ':delete');
    });

    $api->group('/pagos', function (RouteCollectorProxy $endpoint): void {
        $endpoint->get('/filter/{offset}/{limit}', Pagos::class . ':filter');
        $endpoint->get('/cliente/{id}', Pagos::class . ':porCliente');
        $endpoint->patch('/anular/{id}', Pagos::class . ':anular');
        $endpoint->get('[/{id}]', Pagos::class . ':read');
        $endpoint->post('', Pagos::class . ':create');
        $endpoint->put('/{id}', Pagos::class . ':update');
        $endpoint->delete('/{id}', Pagos::class . ':delete');
    });

    $api->group('/clases', function (RouteCollectorProxy $endpoint): void {
        $endpoint->get('/filter/{offset}/{limit}', Clases::class . ':filter');
        $endpoint->post('/reservar', Clases::class . ':reservar');
        $endpoint->get('/reservas/cliente/{id}', Clases::class . ':reservasPorCliente');
        $endpoint->patch('/reservas/{id}/cancelar', Clases::class . ':cancelarReserva');
        $endpoint->get('[/{id}]', Clases::class . ':read');
        $endpoint->post('', Clases::class . ':create');
        $endpoint->put('/{id}', Clases::class . ':update');
        $endpoint->delete('/{id}', Clases::class . ':delete');
    });

    $api->group('/asistencias', function (RouteCollectorProxy $endpoint): void {
        $endpoint->get('/filter/{offset}/{limit}', Asistencias::class . ':filter');
        $endpoint->get('/cliente/{id}', Asistencias::class . ':porCliente');
        $endpoint->post('/escanear-qr', Asistencias::class . ':escanearQr');
        $endpoint->get('', Asistencias::class . ':read');
    });

    $api->group('/reportes', function (RouteCollectorProxy $endpoint): void {
        $endpoint->get('/dashboard', Reportes::class . ':dashboard');
        $endpoint->get('/membresias-activas', Reportes::class . ':membresiasActivas');
        $endpoint->get('/ingresos-periodo', Reportes::class . ':ingresosPeriodo');
        $endpoint->get('/clientes-nuevos-mes', Reportes::class . ':clientesNuevosMes');
        $endpoint->get('/clientes-membresia-vencida', Reportes::class . ':clientesMembresiaVencida');
    });
});
