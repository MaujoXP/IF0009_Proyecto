<?php

declare(strict_types=1);

$container->set('config', function (): object {
    return (object) [
        'api_data' => rtrim($_ENV['API_DATA'] ?? 'http://webdatos/api', '/'),
        'key' => $_ENV['KEY'] ?? '',
        'timeout' => (float) ($_ENV['API_TIMEOUT'] ?? 5),
        'jwt_ttl' => (int) ($_ENV['JWT_TTL'] ?? 3600),
    ];
});

$container->set(\App\Services\DataService::class, function ($container): \App\Services\DataService {
    return new \App\Services\DataService($container->get('config'));
});
