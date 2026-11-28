<?php

declare(strict_types=1);

namespace App\controllers;

use App\app\Roles;
use App\Middleware\RoleMiddleware;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

$adminOnly = new RoleMiddleware([Roles::ADMIN]);
$staffOnly = new RoleMiddleware([Roles::ADMIN, Roles::ENTRENADOR]);
$allAuthenticated = new RoleMiddleware([Roles::ADMIN, Roles::ENTRENADOR, Roles::CLIENTE]);

$app->get('/', function (Request $request, Response $response): Response {
    $response->getBody()->write(json_encode([
        'service' => 'GestionGimnasio Business API',
        'status' => 'ok',
        'docs' => '/api/docs',
    ], JSON_UNESCAPED_UNICODE));
    return $response->withHeader('Content-Type', 'application/json; charset=utf-8');
});

$app->group('/api', function (RouteCollectorProxy $api) use ($adminOnly, $staffOnly, $allAuthenticated): void {
    // Documentación OpenAPI / Swagger
    $api->get('/docs', Docs::class . ':ui');
    $api->get('/docs/openapi.json', Docs::class . ':spec');

    // Autenticación
    $api->group('/auth', function (RouteCollectorProxy $endpoint) use ($allAuthenticated): void {
        $endpoint->post('/login', Auth::class . ':login');
        $endpoint->post('/register', Auth::class . ':register');
        $endpoint->patch('/refresh-session/{id}', Auth::class . ':refreshSession');
        $endpoint->delete('/loggout/{id}', Auth::class . ':loggout')->add($allAuthenticated);
        $endpoint->get('/me', Auth::class . ':me')->add($allAuthenticated);
    });

    // Gestión de Usuarios y Roles (solo Administrador)
    $api->group('/usuarios', function (RouteCollectorProxy $endpoint): void {
        $endpoint->get('/roles', Usuarios::class . ':roles');
        $endpoint->get('/filter/{offset}/{limit}', Usuarios::class . ':filter');
        $endpoint->get('[/{id}]', Usuarios::class . ':read');
        $endpoint->post('', Usuarios::class . ':create');
        $endpoint->put('/{id}', Usuarios::class . ':update');
        $endpoint->delete('/{id}', Usuarios::class . ':delete');
    })->add($adminOnly);

    // Clientes (rutas de autogestión móvil + gestión administrativa)
    $api->group('/clientes', function (RouteCollectorProxy $endpoint) use ($adminOnly, $staffOnly, $allAuthenticated): void {
        $endpoint->get('/mi-perfil', Clientes::class . ':miPerfil')->add($allAuthenticated);
        $endpoint->get('/mi-membresia', Clientes::class . ':miMembresia')->add($allAuthenticated);
        $endpoint->get('/qr/{codigo}', Clientes::class . ':byQr')->add($staffOnly);
        $endpoint->get('/estado/{id}', Clientes::class . ':estadoMembresia')->add($staffOnly);
        $endpoint->get('/filter/{offset}/{limit}', Clientes::class . ':filter')->add($staffOnly);
        $endpoint->get('[/{id}]', Clientes::class . ':read')->add($staffOnly);
        $endpoint->post('', Clientes::class . ':create')->add($adminOnly);
        $endpoint->put('/{id}', Clientes::class . ':update')->add($adminOnly);
        $endpoint->delete('/{id}', Clientes::class . ':delete')->add($adminOnly);
    });

    // Planes de Membresía
    $api->group('/planes', function (RouteCollectorProxy $endpoint) use ($adminOnly, $allAuthenticated): void {
        $endpoint->get('/filter/{offset}/{limit}', Planes::class . ':filter')->add($allAuthenticated);
        $endpoint->get('[/{id}]', Planes::class . ':read')->add($allAuthenticated);
        $endpoint->post('', Planes::class . ':create')->add($adminOnly);
        $endpoint->put('/{id}', Planes::class . ':update')->add($adminOnly);
        $endpoint->delete('/{id}', Planes::class . ':delete')->add($adminOnly);
    });

    // Membresías
    $api->group('/membresias', function (RouteCollectorProxy $endpoint) use ($adminOnly, $staffOnly): void {
        $endpoint->get('/filter/{offset}/{limit}', Membresias::class . ':filter')->add($staffOnly);
        $endpoint->get('/cliente/{id}', Membresias::class . ':porCliente')->add($staffOnly);
        $endpoint->get('[/{id}]', Membresias::class . ':read')->add($staffOnly);
        $endpoint->post('/asignar', Membresias::class . ':asignarConPago')->add($adminOnly);
        $endpoint->post('/vencidas/actualizar', Membresias::class . ':actualizarVencidas')->add($adminOnly);
        $endpoint->post('', Membresias::class . ':create')->add($adminOnly);
        $endpoint->put('/{id}', Membresias::class . ':update')->add($adminOnly);
        $endpoint->delete('/{id}', Membresias::class . ':delete')->add($adminOnly);
    });

    // Pagos
    $api->group('/pagos', function (RouteCollectorProxy $endpoint) use ($adminOnly, $allAuthenticated): void {
        $endpoint->get('/mis-pagos', Pagos::class . ':misPagos')->add($allAuthenticated);
        $endpoint->get('/filter/{offset}/{limit}', Pagos::class . ':filter')->add($adminOnly);
        $endpoint->get('/cliente/{id}', Pagos::class . ':porCliente')->add($adminOnly);
        $endpoint->get('[/{id}]', Pagos::class . ':read')->add($adminOnly);
        $endpoint->post('', Pagos::class . ':create')->add($adminOnly);
        $endpoint->put('/{id}', Pagos::class . ':update')->add($adminOnly);
        $endpoint->patch('/anular/{id}', Pagos::class . ':anular')->add($adminOnly);
        $endpoint->delete('/{id}', Pagos::class . ':delete')->add($adminOnly);
    });

    // Clases Grupales y Reservas
    $api->group('/clases', function (RouteCollectorProxy $endpoint) use ($staffOnly, $allAuthenticated): void {
        $endpoint->get('/filter/{offset}/{limit}', Clases::class . ':filter')->add($allAuthenticated);
        $endpoint->get('/reservas/cliente/{id}', Clases::class . ':reservasPorCliente')->add($allAuthenticated);
        $endpoint->post('/reservar', Clases::class . ':reservar')->add($allAuthenticated);
        $endpoint->patch('/reservas/{id}/cancelar', Clases::class . ':cancelarReserva')->add($allAuthenticated);
        $endpoint->get('[/{id}]', Clases::class . ':read')->add($allAuthenticated);
        $endpoint->post('', Clases::class . ':create')->add($staffOnly);
        $endpoint->put('/{id}', Clases::class . ':update')->add($staffOnly);
        $endpoint->delete('/{id}', Clases::class . ':delete')->add($staffOnly);
    });

    // Asistencias y Escaneo QR (Hardware Cámara Móvil)
    $api->group('/asistencias', function (RouteCollectorProxy $endpoint) use ($staffOnly): void {
        $endpoint->get('/filter/{offset}/{limit}', Asistencias::class . ':filter');
        $endpoint->get('/cliente/{id}', Asistencias::class . ':porCliente');
        $endpoint->post('/escanear-qr', Asistencias::class . ':escanearQr');
        $endpoint->get('', Asistencias::class . ':read');
    })->add($staffOnly);

    // Reportes e Indicadores (Dashboard + 4 Reportes + exportación CSV)
    $api->group('/reportes', function (RouteCollectorProxy $endpoint) use ($adminOnly, $staffOnly): void {
        $endpoint->get('/dashboard', Reportes::class . ':dashboard')->add($staffOnly);
        $endpoint->get('/membresias-activas', Reportes::class . ':membresiasActivas')->add($staffOnly);
        $endpoint->get('/ingresos-periodo', Reportes::class . ':ingresosPeriodo')->add($adminOnly);
        $endpoint->get('/clientes-nuevos-mes', Reportes::class . ':clientesNuevosMes')->add($adminOnly);
        $endpoint->get('/clientes-membresia-vencida', Reportes::class . ':clientesMembresiaVencida')->add($staffOnly);
    });
});
