<?php

declare(strict_types=1);

namespace Zipline;

/**
 * The smallest router that could possibly work: matches the request against
 * a handful of routes and hands control to LinkController.
 */
final class Router
{
    public function __construct(private readonly LinkController $controller)
    {
    }

    public function dispatch(string $method, string $uri): void
    {
        $path = '/' . trim(parse_url($uri, PHP_URL_PATH) ?: '/', '/');

        match (true) {
            $method === 'GET'  && $path === '/'             => $this->controller->home(),
            $method === 'GET'  && $path === '/api/links'    => $this->controller->index(),
            $method === 'POST' && $path === '/api/shorten'  => $this->controller->shorten(),
            $method === 'GET'  && $path !== '/'             => $this->controller->redirect(ltrim($path, '/')),
            default                                          => $this->controller->notFound(),
        };
    }
}
