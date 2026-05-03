<?php

declare(strict_types=1);

use Zipline\Database;
use Zipline\LinkController;
use Zipline\LinkRepository;
use Zipline\Router;

require dirname(__DIR__) . '/vendor/autoload.php';

$dbPath  = getenv('ZIPLINE_DB')   ?: dirname(__DIR__) . '/zipline.sqlite';
$baseUrl = getenv('ZIPLINE_BASE') ?: 'http://' . ($_SERVER['HTTP_HOST'] ?? '127.0.0.1:8080');

$database   = new Database($dbPath);
$repository = new LinkRepository($database);
$controller = new LinkController($repository, $baseUrl);
$router     = new Router($controller);

$router->dispatch(
    $_SERVER['REQUEST_METHOD'] ?? 'GET',
    $_SERVER['REQUEST_URI'] ?? '/',
);
