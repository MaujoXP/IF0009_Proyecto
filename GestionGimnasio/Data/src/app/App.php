<?php

declare(strict_types=1);

use DI\Container;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Factory\AppFactory;

require __DIR__ . '/../../vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable('/var/www/html');
$dotenv->safeLoad();

$container = new Container();
AppFactory::setContainer($container);

$app = AppFactory::create();
$app->addRoutingMiddleware();
$app->addBodyParsingMiddleware();

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/eloquent.php';
require_once __DIR__ . '/routes.php';

$errorMiddleware = $app->addErrorMiddleware(true, true, true);
$errorMiddleware->setDefaultErrorHandler(
    function (Request $request, Throwable $exception, bool $displayErrorDetails) use ($app) {
        $status = ($exception instanceof \Slim\Exception\HttpException) ? $exception->getCode() : 500;
        if ($status < 400 || $status > 599) {
            $status = 500;
        }
        $payload = [
            'error' => $status === 500 ? 'Error interno en el servicio de datos.' : $exception->getMessage(),
        ];
        if ($displayErrorDetails && $status === 500) {
            $payload['detail'] = $exception->getMessage();
        }
        $response = $app->getResponseFactory()->createResponse($status);
        $response->getBody()->write(json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
        return $response->withHeader('Content-Type', 'application/json; charset=utf-8');
    }
);

$app->run();
