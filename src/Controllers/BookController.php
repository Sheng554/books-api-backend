<?php
namespace App\Controllers;

use App\Validation\Validator;
use App\Repositories\BookRepository;
use App\Repositories\AuditRepository;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class BookController {
    public function __construct(
        private BookRepository $books,
        private AuditRepository $audit
    ) {}

    // 核心技巧：把白名单规则抽离成独立方法，供新建和修改复用
    private function getValidator(): Validator {
        return (new Validator())
            ->required('title', 'author', 'year')
            ->field('title', Validator::nonEmptyString(200), 'title must be 1-200 chars')
            ->field('author', Validator::nonEmptyString(150), 'author must be 1-150 chars')
            ->field('year', Validator::intRange(1000, (int)date('Y')), 'year must be 1000..now')
            ->field('genre', Validator::nonEmptyString(80), 'genre must be <= 80 chars');
    }

    public function index(Request $r, Response $s): Response {
        $p = $r->getQueryParams();
        $rows = $this->books->all((string)($p['q'] ?? ''), (int)($p['limit'] ?? 0));
        return $this->json($s, ['count' => count($rows), 'data' => $rows]);
    }

    public function show(Request $r, Response $s, array $a): Response {
        $book = $this->books->find((int)$a['id']);
        return $book ? $this->json($s, $book) : $this->json($s, ['error' => 'not found'], 404);
    }

    public function create(Request $r, Response $s): Response {
        $body = (array) $r->getParsedBody();
        
        // 1. 白名单校验 (全量校验 partial = false)
        $errors = $this->getValidator()->validate($body, false);
        if ($errors) return $this->json($s, ['errors' => $errors], 400);

        // 2. 获取当前登录用户的 ID
        $auth = (array) $r->getAttribute('auth', []);
        $userId = (int)($auth['sub'] ?? 0);

        // 3. 存入数据库（带上创建者ID）
        $id = $this->books->create($body, $userId);

        // 4. 落地审计日志
        $ip = (string)($r->getServerParams()['REMOTE_ADDR'] ?? 'unknown');
        $this->audit->log($userId, 'book.create', "Book #$id (" . ($body['title'] ?? '') . ")", $ip);

        return $this->json($s, ['message' => 'Book created', 'data' => $this->books->find($id)], 201)
            ->withHeader('Location', '/api/books/' . $id);
    }

    public function update(Request $r, Response $s, array $a): Response {
        $id = (int)$a['id'];
        
        // 修复致命报错：先去数据库把这本 $book 查出来！
        $book = $this->books->find($id);
        if (!$book) return $this->json($s, ['error' => 'Not found'], 404);

        // 1. IDOR 防水平越权判定
        $auth = (array)$r->getAttribute('auth', []);
        $isOwner = (int)$book['created_by'] === (int)($auth['sub'] ?? 0);
        $isAdmin = ($auth['role'] ?? 'member') === 'admin';
        if (!$isOwner && !$isAdmin) return $this->json($s, ['error' => 'Forbidden'], 403);

        $body = (array) $r->getParsedBody();
        
        // 2. 白名单校验 (PUT允许部分更新，传入 partial = true)
        $errors = $this->getValidator()->validate($body, true);
        if ($errors) return $this->json($s, ['errors' => $errors], 400);

        $this->books->update($id, $body);

        // 3. 落地审计日志
        $ip = (string)($r->getServerParams()['REMOTE_ADDR'] ?? 'unknown');
        $this->audit->log((int)($auth['sub'] ?? 0), 'book.update', "Book #$id", $ip, json_encode($body));
        
        return $this->json($s, ['message' => 'Book updated', 'data' => $this->books->find($id)]);
    }

    public function delete(Request $r, Response $s, array $a): Response {
        $auth = (array) $r->getAttribute('auth', []);
        if (($auth['role'] ?? 'member') !== 'admin') {
            return $this->json($s, ['error' => 'Admins only'], 403);
        }

        $id = (int)$a['id'];
        $book = $this->books->find($id);
        if (!$book) return $this->json($s, ['error' => 'not found'], 404);

        $this->books->delete($id);

        $ip = (string)($r->getServerParams()['REMOTE_ADDR'] ?? 'unknown');
        $this->audit->log((int)($auth['sub'] ?? 0), 'book.delete', "Book #$id (" . $book['title'] . ")", $ip);
        
        return $this->json($s, ['message' => 'Book deleted']);
    }

    // 【Bonus 8 新增】获取审计日志
    public function auditLog(Request $r, Response $s): Response {
        // 鉴权守卫：只有 admin 才能看日志
        $auth = (array) $r->getAttribute('auth', []);
        if (($auth['role'] ?? 'member') !== 'admin') {
            return $this->json($s, ['error' => 'Admins only'], 403);
        }

        $logs = $this->audit->all();
        return $this->json($s, ['count' => count($logs), 'data' => $logs]);
    }

    private function json(Response $r, $data, int $status = 200): Response {
        $r->getBody()->write(json_encode(
            $data,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
            | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
        ));
        return $r->withHeader('Content-Type', 'application/json; charset=utf-8')
                 ->withStatus($status);
    }
}