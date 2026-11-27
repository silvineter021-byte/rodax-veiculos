<?php
declare(strict_types=1);
namespace Rodax\Services;

use PDO;

final class ChatRateLimit {
    public const MAX_MESSAGES_PER_MINUTE=10;
    public function __construct(private PDO $db) {}
    public function reached(int $userId): bool {
        return (new ActionRateLimit($this->db))->reached('chat',$userId);
    }
}
