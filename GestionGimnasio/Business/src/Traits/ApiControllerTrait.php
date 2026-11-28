<?php

declare(strict_types=1);

namespace App\Traits;

use App\Services\DataService;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

trait ApiControllerTrait
{
    /**
     * Decodifica el body JSON de la petición.
     * Retorna null si el body no es JSON válido o está vacío.
     */
    protected function readJsonBody(Request $request): ?array
    {
        $raw = (string) $request->getBody();
        if ($raw === '') {
            return null;
        }

        try {
            $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
            return is_array($decoded) ? $decoded : null;
        } catch (\JsonException) {
            return null;
        }
    }

    /**
     * Escribe una respuesta JSON con el status indicado.
     */
    protected function json(Response $response, mixed $data, int $status = 200): Response
    {
        $response->getBody()->write(
            json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)
        );

        return $response
            ->withHeader('Content-Type', 'application/json')
            ->withStatus($status);
    }

    /**
     * Llama a un servicio del DataLayer y reenvía la respuesta tal cual.
     * @param callable(DataService): \Psr\Http\Message\ResponseInterface $call
     */
    protected function proxyCall(Response $response, callable $call): Response
    {
        try {
            $service  = $this->container->get(DataService::class);
            $upstream = $call($service);
            return $this->proxyResponse($response, $upstream);
        } catch (ConnectException) {
            return $this->json($response, ['error' => 'El servicio de datos no está disponible.'], 502);
        } catch (RequestException $e) {
            $upstream = $e->getResponse();
            if ($upstream !== null) {
                return $this->proxyResponse($response, $upstream);
            }
            return $this->json($response, ['error' => 'No se pudo consultar el servicio de datos.'], 502);
        }
    }

    /**
     * Reenvía status + body de una respuesta upstream de Guzzle.
     */
    protected function proxyResponse(
        Response $response,
        \Psr\Http\Message\ResponseInterface $upstream
    ): Response {
        $body   = (string) $upstream->getBody();
        $status = $upstream->getStatusCode();

        $response->getBody()->write($body);

        return $response
            ->withHeader('Content-Type', 'application/json')
            ->withStatus($status);
    }

    /**
     * Extrae un claim del JWT que el middleware ya validó y guardó en los atributos.
     */
    protected function getTokenClaim(Request $request, string $claim): mixed
    {
        $token = $request->getAttribute('token');
        if ($token === null) {
            return null;
        }

        // $token puede ser stdClass (Firebase JWT) o array
        if (is_object($token)) {
            return $token->{$claim} ?? null;
        }

        return $token[$claim] ?? null;
    }
}
