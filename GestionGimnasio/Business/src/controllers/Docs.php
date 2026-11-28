<?php

declare(strict_types=1);

namespace App\controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class Docs
{
    public function ui(Request $request, Response $response): Response
    {
        $html = <<<'HTML'
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>API Gestión de Gimnasios - Swagger UI</title>
  <link rel="stylesheet" href="https://unpkg.com/swagger-ui-dist@5/swagger-ui.css" />
  <style>
    body { margin: 0; background: #fafafa; }
  </style>
</head>
<body>
  <div id="swagger-ui"></div>
  <script src="https://unpkg.com/swagger-ui-dist@5/swagger-ui-bundle.js"></script>
  <script>
    window.onload = function() {
      SwaggerUIBundle({
        url: '/api/docs/openapi.json',
        dom_id: '#swagger-ui',
        deepLinking: true,
        persistAuthorization: true
      });
    };
  </script>
</body>
</html>
HTML;

        $response->getBody()->write($html);
        return $response->withHeader('Content-Type', 'text/html; charset=utf-8');
    }

    public function spec(Request $request, Response $response): Response
    {
        $scheme = $request->getUri()->getScheme() ?: 'http';
        $host = $request->getHeaderLine('Host') ?: 'localhost:9090';
        $serverUrl = "{$scheme}://{$host}";

        $spec = [
            'openapi' => '3.0.3',
            'info' => [
                'title' => 'API Gestión de Gimnasios (IF0009)',
                'version' => '1.0.0',
                'description' => 'API REST de la capa de Negocio para la Plataforma Web Administrativa y Aplicación Móvil (JWT, RBAC, Membresías, Pagos, Clases, Escaneo QR y Reportes).',
            ],
            'servers' => [
                ['url' => $serverUrl, 'description' => 'Servidor actual'],
            ],
            'components' => [
                'securitySchemes' => [
                    'bearerAuth' => [
                        'type' => 'http',
                        'scheme' => 'bearer',
                        'bearerFormat' => 'JWT',
                    ],
                ],
                'schemas' => [
                    'LoginRequest' => [
                        'type' => 'object',
                        'required' => ['username', 'password'],
                        'properties' => [
                            'username' => ['type' => 'string', 'example' => 'admin'],
                            'password' => ['type' => 'string', 'example' => 'password'],
                        ],
                    ],
                    'ClienteCreate' => [
                        'type' => 'object',
                        'required' => ['cedula', 'nombre_completo', 'fecha_nacimiento', 'username', 'password'],
                        'properties' => [
                            'cedula' => ['type' => 'string', 'example' => '118880999'],
                            'nombre_completo' => ['type' => 'string', 'example' => 'Laura María Mora'],
                            'email' => ['type' => 'string', 'example' => 'laura.mora@correo.cr'],
                            'telefono' => ['type' => 'string', 'example' => '8888-9999'],
                            'fecha_nacimiento' => ['type' => 'string', 'format' => 'date', 'example' => '1997-05-15'],
                            'username' => ['type' => 'string', 'example' => 'lauramora'],
                            'password' => ['type' => 'string', 'example' => 'Clave#1234'],
                        ],
                    ],
                    'AsignarMembresia' => [
                        'type' => 'object',
                        'required' => ['cliente_id', 'plan_id'],
                        'properties' => [
                            'cliente_id' => ['type' => 'integer', 'example' => 3],
                            'plan_id' => ['type' => 'integer', 'example' => 2],
                            'fecha_inicio' => ['type' => 'string', 'format' => 'date', 'example' => '2026-11-27'],
                            'metodo_pago' => ['type' => 'string', 'enum' => ['Efectivo', 'Tarjeta', 'Transferencia', 'SINPE Móvil']],
                            'referencia' => ['type' => 'string', 'example' => 'SINPE-123456'],
                        ],
                    ],
                    'PagoCreate' => [
                        'type' => 'object',
                        'required' => ['membresia_id', 'monto', 'metodo_pago'],
                        'properties' => [
                            'membresia_id' => ['type' => 'integer', 'example' => 1],
                            'monto' => ['type' => 'number', 'format' => 'float', 'example' => 22000],
                            'metodo_pago' => ['type' => 'string', 'enum' => ['Efectivo', 'Tarjeta', 'Transferencia', 'SINPE Móvil']],
                            'referencia' => ['type' => 'string', 'example' => 'POS-4521'],
                            'notas' => ['type' => 'string', 'example' => 'Renovación mensual'],
                        ],
                    ],
                    'EscanearQr' => [
                        'type' => 'object',
                        'required' => ['codigo_qr'],
                        'properties' => [
                            'codigo_qr' => ['type' => 'string', 'example' => 'GYM-CLI-0001'],
                        ],
                    ],
                    'ClaseCreate' => [
                        'type' => 'object',
                        'required' => ['nombre', 'instructor', 'dia_semana', 'hora_inicio', 'hora_fin'],
                        'properties' => [
                            'nombre' => ['type' => 'string', 'example' => 'Pilates Core'],
                            'descripcion' => ['type' => 'string', 'example' => 'Fortalecimiento abdominal'],
                            'instructor' => ['type' => 'string', 'example' => 'Camila Jiménez'],
                            'dia_semana' => ['type' => 'string', 'enum' => ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo']],
                            'hora_inicio' => ['type' => 'string', 'example' => '07:00:00'],
                            'hora_fin' => ['type' => 'string', 'example' => '08:00:00'],
                            'cupo_maximo' => ['type' => 'integer', 'example' => 15],
                        ],
                    ],
                ],
            ],
            'security' => [['bearerAuth' => []]],
            'paths' => [
                '/api/auth/login' => [
                    'post' => [
                        'tags' => ['Autenticación'],
                        'summary' => 'Iniciar sesión y obtener JWT + token de refresco',
                        'security' => [],
                        'requestBody' => ['required' => true, 'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/LoginRequest']]]],
                        'responses' => ['200' => ['description' => 'Tokens generados'], '401' => ['description' => 'Credenciales inválidas']],
                    ],
                ],
                '/api/auth/register' => [
                    'post' => [
                        'tags' => ['Autenticación'],
                        'summary' => 'Registro público de nuevo cliente',
                        'security' => [],
                        'requestBody' => ['required' => true, 'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/ClienteCreate']]]],
                        'responses' => ['201' => ['description' => 'Cliente creado']],
                    ],
                ],
                '/api/auth/me' => [
                    'get' => ['tags' => ['Autenticación'], 'summary' => 'Información del usuario autenticado', 'responses' => ['200' => ['description' => 'Perfil de sesión']]],
                ],
                '/api/auth/refresh-session/{id}' => [
                    'patch' => [
                        'tags' => ['Autenticación'],
                        'summary' => 'Refrescar JWT usando tkRef',
                        'security' => [],
                        'parameters' => [['name' => 'id', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'integer']]],
                        'responses' => ['200' => ['description' => 'Tokens renovados']],
                    ],
                ],
                '/api/auth/loggout/{id}' => [
                    'delete' => [
                        'tags' => ['Autenticación'],
                        'summary' => 'Cerrar sesión e invalidar refresh token',
                        'parameters' => [['name' => 'id', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'integer']]],
                        'responses' => ['200' => ['description' => 'Sesión cerrada']],
                    ],
                ],
                '/api/usuarios' => [
                    'get' => ['tags' => ['Usuarios'], 'summary' => 'Listar usuarios (Admin)', 'responses' => ['200' => ['description' => 'Lista de usuarios']]],
                    'post' => ['tags' => ['Usuarios'], 'summary' => 'Crear usuario (Admin)', 'responses' => ['201' => ['description' => 'Usuario creado']]],
                ],
                '/api/usuarios/filter/{offset}/{limit}' => [
                    'get' => [
                        'tags' => ['Usuarios'],
                        'summary' => 'Listar usuarios paginados y filtrados',
                        'parameters' => [
                            ['name' => 'offset', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'integer']],
                            ['name' => 'limit', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'integer']],
                            ['name' => 'username', 'in' => 'query', 'schema' => ['type' => 'string']],
                            ['name' => 'rol_id', 'in' => 'query', 'schema' => ['type' => 'integer']],
                        ],
                        'responses' => ['200' => ['description' => 'Listado paginado']],
                    ],
                ],
                '/api/clientes/mi-perfil' => [
                    'get' => ['tags' => ['Móvil / Clientes'], 'summary' => 'Obtener perfil, código QR y estado de membresía del cliente autenticado', 'responses' => ['200' => ['description' => 'Perfil + QR del cliente']]],
                ],
                '/api/clientes/mi-membresia' => [
                    'get' => ['tags' => ['Móvil / Clientes'], 'summary' => 'Historial de membresías del cliente autenticado', 'responses' => ['200' => ['description' => 'Membresías del cliente']]],
                ],
                '/api/clientes' => [
                    'get' => ['tags' => ['Clientes'], 'summary' => 'Listar todos los clientes', 'responses' => ['200' => ['description' => 'Lista de clientes']]],
                    'post' => ['tags' => ['Clientes'], 'summary' => 'Registrar cliente y su usuario', 'requestBody' => ['required' => true, 'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/ClienteCreate']]]], 'responses' => ['201' => ['description' => 'Cliente registrado']]],
                ],
                '/api/clientes/filter/{offset}/{limit}' => [
                    'get' => [
                        'tags' => ['Clientes'],
                        'summary' => 'Filtrar clientes con paginación',
                        'parameters' => [
                            ['name' => 'offset', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'integer']],
                            ['name' => 'limit', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'integer']],
                            ['name' => 'nombre', 'in' => 'query', 'schema' => ['type' => 'string']],
                            ['name' => 'cedula', 'in' => 'query', 'schema' => ['type' => 'string']],
                        ],
                        'responses' => ['200' => ['description' => 'Listado paginado']],
                    ],
                ],
                '/api/clientes/qr/{codigo}' => [
                    'get' => [
                        'tags' => ['Móvil / Clientes'],
                        'summary' => 'Consultar información y membresía de un cliente por código QR',
                        'parameters' => [['name' => 'codigo', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'string']]],
                        'responses' => ['200' => ['description' => 'Datos del cliente']],
                    ],
                ],
                '/api/planes' => [
                    'get' => ['tags' => ['Planes de Membresía'], 'summary' => 'Listar planes disponibles', 'responses' => ['200' => ['description' => 'Lista de planes']]],
                    'post' => ['tags' => ['Planes de Membresía'], 'summary' => 'Crear plan (Admin)', 'responses' => ['201' => ['description' => 'Plan creado']]],
                ],
                '/api/membresias/asignar' => [
                    'post' => [
                        'tags' => ['Membresías'],
                        'summary' => 'Asignar membresía y registrar pago inicial (Procedimiento Almacenado)',
                        'requestBody' => ['required' => true, 'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/AsignarMembresia']]]],
                        'responses' => ['201' => ['description' => 'Membresía asignada']],
                    ],
                ],
                '/api/membresias' => [
                    'get' => ['tags' => ['Membresías'], 'summary' => 'Listar membresías', 'responses' => ['200' => ['description' => 'Lista de membresías']]],
                    'post' => ['tags' => ['Membresías'], 'summary' => 'Crear membresía manual', 'responses' => ['201' => ['description' => 'Membresía creada']]],
                ],
                '/api/pagos' => [
                    'get' => ['tags' => ['Pagos'], 'summary' => 'Listar pagos', 'responses' => ['200' => ['description' => 'Lista de pagos']]],
                    'post' => ['tags' => ['Pagos'], 'summary' => 'Registrar pago', 'requestBody' => ['required' => true, 'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/PagoCreate']]]], 'responses' => ['201' => ['description' => 'Pago registrado']]],
                ],
                '/api/asistencias/escanear-qr' => [
                    'post' => [
                        'tags' => ['Móvil / Asistencias QR'],
                        'summary' => 'Validar código QR con cámara móvil y registrar asistencia',
                        'requestBody' => ['required' => true, 'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/EscanearQr']]]],
                        'responses' => ['200' => ['description' => 'Resultado de validación QR']],
                    ],
                ],
                '/api/clases' => [
                    'get' => ['tags' => ['Clases'], 'summary' => 'Listar clases grupales', 'responses' => ['200' => ['description' => 'Lista de clases']]],
                    'post' => ['tags' => ['Clases'], 'summary' => 'Crear clase grupal', 'requestBody' => ['required' => true, 'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/ClaseCreate']]]], 'responses' => ['201' => ['description' => 'Clase creada']]],
                ],
                '/api/clases/reservar' => [
                    'post' => ['tags' => ['Clases'], 'summary' => 'Reservar cupo en una clase', 'responses' => ['201' => ['description' => 'Reserva confirmada']]],
                ],
                '/api/reportes/dashboard' => [
                    'get' => ['tags' => ['Reportes'], 'summary' => 'Métricas generales para el Dashboard', 'responses' => ['200' => ['description' => 'KPIs del gimnasio']]],
                ],
                '/api/reportes/membresias-activas' => [
                    'get' => [
                        'tags' => ['Reportes'],
                        'summary' => 'Reporte 1: Membresías activas (soporta ?export=csv)',
                        'parameters' => [['name' => 'export', 'in' => 'query', 'schema' => ['type' => 'string', 'enum' => ['json', 'csv']]]],
                        'responses' => ['200' => ['description' => 'Listado de membresías activas']],
                    ],
                ],
                '/api/reportes/ingresos-periodo' => [
                    'get' => [
                        'tags' => ['Reportes'],
                        'summary' => 'Reporte 2: Ingresos por período (soporta ?export=csv)',
                        'parameters' => [
                            ['name' => 'fecha_inicio', 'in' => 'query', 'schema' => ['type' => 'string', 'format' => 'date']],
                            ['name' => 'fecha_fin', 'in' => 'query', 'schema' => ['type' => 'string', 'format' => 'date']],
                            ['name' => 'export', 'in' => 'query', 'schema' => ['type' => 'string', 'enum' => ['json', 'csv']]],
                        ],
                        'responses' => ['200' => ['description' => 'Detalle y total de ingresos']],
                    ],
                ],
                '/api/reportes/clientes-nuevos-mes' => [
                    'get' => [
                        'tags' => ['Reportes'],
                        'summary' => 'Reporte 3: Clientes nuevos por mes (soporta ?export=csv)',
                        'parameters' => [
                            ['name' => 'anio', 'in' => 'query', 'schema' => ['type' => 'integer', 'example' => 2026]],
                            ['name' => 'export', 'in' => 'query', 'schema' => ['type' => 'string', 'enum' => ['json', 'csv']]],
                        ],
                        'responses' => ['200' => ['description' => 'Conteo mensual de clientes nuevos']],
                    ],
                ],
                '/api/reportes/clientes-membresia-vencida' => [
                    'get' => [
                        'tags' => ['Reportes'],
                        'summary' => 'Reporte 4: Clientes con membresía vencida (soporta ?export=csv)',
                        'parameters' => [['name' => 'export', 'in' => 'query', 'schema' => ['type' => 'string', 'enum' => ['json', 'csv']]]],
                        'responses' => ['200' => ['description' => 'Clientes con membresía vencida']],
                    ],
                ],
            ],
        ];

        $response->getBody()->write(json_encode($spec, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
        return $response->withHeader('Content-Type', 'application/json; charset=utf-8');
    }
}
