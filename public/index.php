<?php
use Slim\Factory\AppFactory;
require __DIR__ . '/../vendor/autoload.php';
Dotenv\Dotenv::createImmutable(__DIR__ . '/..')->safeLoad();
$app = AppFactory::create();
$app->add(new App\Middleware\SecurityHeaders()); // ← added FIRST so it runs LAST
$app->addRoutingMiddleware();
$app->add(new App\Middleware\Cors());
$app->add(new App\Middleware\JsonBodyParser()); // ← Step 13
$app->addErrorMiddleware(true, true, true);
(require __DIR__ . '/../src/routes.php')($app);
$app->run();