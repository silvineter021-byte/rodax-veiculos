<?php
declare(strict_types=1);
namespace Rodax\Services;
use PDO;
final class ActionRateLimit {
    public function __construct(private PDO $db) {}
    public function reached(string $action,int $userId): bool {
        [$sql,$limit]=match($action){
            'chat'=>['SELECT COUNT(*) FROM messages WHERE sender_id=? AND created_at>=DATE_SUB(NOW(),INTERVAL 1 MINUTE)',10],
            'report'=>['SELECT COUNT(*) FROM moderation_reports WHERE reporter_id=? AND created_at>=DATE_SUB(NOW(),INTERVAL 1 DAY)',5],
            default=>throw new \InvalidArgumentException('Ação desconhecida.')
        };
        $query=$this->db->prepare($sql);
        $query->execute([$userId]);
        return (int)$query->fetchColumn()>=$limit;
    }
}
