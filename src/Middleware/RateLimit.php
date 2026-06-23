<?php
namespace App\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Psr7\Response as SlimResponse;

final class RateLimit implements MiddlewareInterface {
    public function __construct(
        private int $limit,
        private int $window,
        private string $bucket = 'default'
    ){}

    public function process(ServerRequestInterface $req, RequestHandlerInterface $h): ResponseInterface {
        $ip = (string) ($req->getServerParams()['REMOTE_ADDR'] ?? 'unknown');
        
        // 【Bonus 7 核心修改】尝试获取用户输入的 email
        $body = (array) $req->getParsedBody();
        $email = $body['email'] ?? null;
        
        // 如果有 email，则将账号也混入限流 Key 中，防止黑客更换 IP 爆破同一个账号
        $rateKey = $email ? 'email_' . preg_replace('/\W+/', '_', $email) : 'ip_' . preg_replace('/\W+/', '_', $ip);
        
        $file = sys_get_temp_dir() . '/books-api-rate-' . preg_replace('/\W+/', '_', $this->bucket) . '.json';
        $now = time();
        $data = json_decode((string)@file_get_contents($file), true) ?: [];
        
        $b = $data[$rateKey] ?? ['count' => 0, 'reset' => $now + $this->window];
        
        if ($b['reset'] <= $now) {
            $b = ['count' => 0, 'reset' => $now + $this->window];
        }
        
        $b['count']++;
        $data[$rateKey] = $b;
        @file_put_contents($file, json_encode($data), LOCK_EX);
        
        if ($b['count'] > $this->limit) {
            $r = new SlimResponse(429);
            $r->getBody()->write(json_encode(['error' => 'Too many requests']));
            return $r->withHeader('Content-Type', 'application/json')
                     ->withHeader('Retry-After', (string)max(1, $b['reset'] - $now));
        }
        
        return $h->handle($req);
    }
}