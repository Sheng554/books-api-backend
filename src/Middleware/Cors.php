<?php
namespace App\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class Cors implements MiddlewareInterface {
    private array $allowed;

    public function __construct() {
        $list = (string) ($_ENV['CORS_ALLOWED_ORIGINS'] ?? '');
        $this->allowed = array_filter(array_map('trim', explode(',', $list)));
    }

    public function process(ServerRequestInterface $req, RequestHandlerInterface $h): ResponseInterface {
        if ($req->getMethod() === 'OPTIONS') {
            $res = new \Slim\Psr7\Response();
            return $this->withCors($req, $res)->withStatus(204);
        }

        $res = $h->handle($req);
        return $this->withCors($req, $res);
    }

    private function withCors($req, $res) {
        $origin = $req->getHeaderLine('Origin');
        $allow  = '*';
        $creds  = false;

        if ($this->allowed && in_array($origin, $this->allowed, true)) {
            $allow = $origin;
            $creds = true;
        }

        $res = $res
            ->withHeader('Access-Control-Allow-Origin',  $allow)
            ->withHeader('Access-Control-Allow-Headers',
    'Content-Type, Authorization, Cache-Control, X-Requested-With, Pragma')
            ->withHeader('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS')
            ->withHeader('Access-Control-Max-Age',       '86400')
            ->withHeader('Vary', 'Origin');

        if ($creds) {
            $res = $res->withHeader('Access-Control-Allow-Credentials', 'true');
        }

        return $res;
    }
}