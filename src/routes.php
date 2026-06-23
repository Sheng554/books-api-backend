<?php
declare(strict_types=1);

use App\Auth\JwtService;
use App\Controllers\AuthController;
use App\Controllers\BookController;
use App\Database;
use App\Middleware\AuthMiddleware;
use App\Middleware\RateLimit;
use App\Repositories\AuditRepository;
use App\Repositories\BookRepository;
use App\Repositories\UserRepository;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\App;

return function (App $app): void {

    $pdo       = Database::get();
    $jwt       = new JwtService();
    $auditRepo = new AuditRepository($pdo);

    // ⚠️ 移除重复的 SecurityHeaders 和 Cors（index.php 已经注册了）

    $bookCtrl = new BookController(new BookRepository($pdo), $auditRepo);
    $authCtrl = new AuthController(new UserRepository($pdo), $jwt, $auditRepo);
    $auth     = new AuthMiddleware($jwt);

    // Health check
    $app->get('/', function (Request $r, Response $s) {
        $s->getBody()->write(json_encode([
            'name'    => 'Books REST API',
            'version' => '3.0.0 (JWT auth)',
        ]));
        return $s->withHeader('Content-Type', 'application/json');
    });

    // Auth routes
    $app->post('/auth/register', [$authCtrl, 'register']);

    $loginMw = new RateLimit(
        (int)($_ENV['LOGIN_RATE_LIMIT']      ?? 5),
        (int)($_ENV['LOGIN_WINDOW_SECONDS']  ?? 60),
        'login'
    );
    $app->post('/auth/login', [$authCtrl, 'login'])->add($loginMw);
    $app->get('/auth/me',    [$authCtrl, 'me'])->add($auth);

    // Public book routes
    $app->get('/api/books',      [$bookCtrl, 'index']);
    $app->get('/api/books/{id}', [$bookCtrl, 'show']);

    // Protected book routes
    $app->group('/api/books', function ($g) use ($bookCtrl) {
        $g->post  ('',      [$bookCtrl, 'create']);
        $g->put   ('/{id}', [$bookCtrl, 'update']);
        $g->delete('/{id}', [$bookCtrl, 'delete']);
    })->add($auth);

    // Bonus 8 — Admin audit log
    $app->get('/admin/audit', [$bookCtrl, 'auditLog'])->add($auth);

    // OPTIONS catch-all — must exist so Cors middleware handles preflight
    // without hitting AuthMiddleware
    $app->options('/{routes:.+}', function (Request $r, Response $s) {
        return $s;
    });
};