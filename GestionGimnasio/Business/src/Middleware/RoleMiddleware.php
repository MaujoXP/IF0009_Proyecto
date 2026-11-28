<?php

declare(strict_types=1);

namespace App\Middleware;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface as RequestHandler;
use Slim\Psr7\Response as SlimResponse;

final class RoleMiddleware implements MiddlewareInterface
{
    /** @param int[] $allowedRoles */
    public function __construct(private array $allowedRoles)
    {
    }

    public function process(Request $request, RequestHandler $handler): Response
    {
        $token = $request->getAttribute('token');
        $rolId = null;

        if (is_array($token) && isset($token['rol_id'])) {
            $rolId = (int) $token['rol_id'];
        } elseif (is_object($token) && isset($token->rol_id)) {
            $rolId = (int) $token->rol_id;
        }

        if ($rolId === null || !in_array($rolId, $this->allowedRoles, true)) {
            $response = new SlimResponse(403);
            $response->getBody()->write(json_encode([
                'error' => 'Acceso denegado: no tiene permisos para realizar esta acción.',
            ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

            return $response->withHeader('Content-Type', 'application/json; charset=utf-8');
        }

        return $handler->handle($request);
    }
}
