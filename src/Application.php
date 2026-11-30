<?php

declare(strict_types=1);

namespace App;

use App\Http\Response;
use App\Http\Router;

final class Application
{
    public function __construct(
        private readonly Services $services,
        private readonly Router $router,
    ) {
    }

    public function handle(string $method, string $uri): void
    {
        $path = parse_url($uri, PHP_URL_PATH);
        if (!is_string($path) || $path === '') {
            $path = '/';
        }

        $match = $this->router->match($method, $path);

        $response = match ($match['status']) {
            Router::NOT_FOUND          => Response::json(['status' => 'nao_encontrado'], 404),
            Router::METHOD_NOT_ALLOWED => Response::json(['status' => 'metodo_nao_permitido'], 405)
                ->withHeader('Allow', implode(', ', $match['allowed'])),
            default => (function () use ($match): Response {
                [$class, $action] = $match['handler'];
                return (new $class($this->services))->$action(...$match['params']);
            })(),
        };

        $response->send();
    }
}
