<?php
declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class AuditRepository
{
    public function __construct(private PDO $pdo) {}

    public function log(?int $actorId, string $action, ?string $target = null, ?string $ipAddress = null, ?string $detail = null): void
    {
        $sql = 'INSERT INTO audit_log (actor_id, action, target, ip_address, detail) 
                VALUES (:actor_id, :action, :target, :ip_address, :detail)';
        
        $this->pdo->prepare($sql)->execute([
            ':actor_id'   => $actorId,
            ':action'     => $action,
            ':target'     => $target,
            ':ip_address' => $ipAddress,
            ':detail'     => $detail,
        ]);
    }

    // 【Bonus 8 新增】供管理员读取所有审计日志
    public function all(): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM audit_log ORDER BY occurred_at DESC');
        $stmt->execute();
        return $stmt->fetchAll();
    }
}