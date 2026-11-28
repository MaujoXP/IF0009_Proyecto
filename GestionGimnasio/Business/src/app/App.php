<?php

declare(strict_types=1);

use DI\Container;
use JimTools\JwtAuth\Decoder\FirebaseDecoder;
use JimTools\JwtAuth\Exceptions\AuthorizationException;
use JimTools\JwtAuth\Middleware\JwtAuthentication;
use JimTools\JwtAuth\Options;
use JimTools\JwtAuth\Rules\RequestPathRule;
use JimTools\JwtAuth\Secret;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\RequestHandlerInterface;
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
require_once __DIR__ . '/routes.php';

$app->add(new JwtAuthentication(
    new Options(isSecure: false),
    new FirebaseDecoder(new Secret($_ENV['KEY'] ?? '', 'HS256')),
    [new RequestPathRule(
        ['/api'],
        ['/api/auth/login', '/api/auth/register', '/api/auth/refresh-session', '/api/docs']
    )]
));

$errorMiddleware = $app->addErrorMiddleware(true, true, true);
$errorMiddleware->setErrorHandler(
    AuthorizationException::class,
    function ($request, AuthorizationException $exception, bool $displayErrorDetails) use ($app): Response {
        $response = $app->getResponseFactory()->createResponse(401);
        $response->getBody()->write(json_encode([
            'error' => 'Token inválido o ausente.',
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
        return $response->withHeader('Content-Type', 'application/json; charset=utf-8');
    }
);

$errorMiddleware->setDefaultErrorHandler(
    function (Request $request, Throwable $exception, bool $displayErrorDetails) use ($app): Response {
        $status = ($exception instanceof \Slim\Exception\HttpException) ? $exception->getCode() : 500;
        if ($status < 400 || $status > 599) {
            $status = 500;
        }
        $payload = [
            'error' => $status === 500 ? 'Error interno del servidor.' : $exception->getMessage(),
        ];
        if ($displayErrorDetails && $status === 500) {
            $payload['detail'] = $exception->getMessage();
        }
        $response = $app->getResponseFactory()->createResponse($status);
        $response->getBody()->write(json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
        return $response->withHeader('Content-Type', 'application/json; charset=utf-8');
    }
);

$app->add(function (Request $request, RequestHandlerInterface $handler) use ($app): Response {
    $origin = $request->getHeaderLine('Origin');
    $allowedOrigins = array_map('trim', explode(
        ',',
        $_ENV['CORS_ALLOWED_ORIGINS']
            ?? $_ENV['CORS_ALLOWED_ORIGIN']
            ?? 'http://localhost:4200,http://localhost:4300,http://localhost:8100,http://localhost,https://localhost,capacitor://localhost'
    ));
    $isAllowed = $origin !== '' && in_array($origin, $allowedOrigins, true);

    if ($request->getMethod() === 'OPTIONS' && $isAllowed) {
        $response = $app->getResponseFactory()->createResponse(204);
    } else {
        $response = $handler->handle($request);
    }

    if (!$isAllowed) {
        return $response;
    }

    return $response
        ->withHeader('Access-Control-Allow-Origin', $origin)
        ->withHeader('Access-Control-Allow-Methods', 'GET, POST, PUT, PATCH, DELETE, OPTIONS')
        ->withHeader('Access-Control-Allow-Headers', 'Accept, Authorization, Content-Type, Origin, X-Requested-With')
        ->withHeader('Vary', 'Origin');
});

$app->run();
