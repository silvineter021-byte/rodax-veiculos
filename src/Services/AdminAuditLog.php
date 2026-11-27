<?php
declare(strict_types=1);
namespace Rodax\Services;

use PDO;

final class AdminAuditLog {
    public static function record(PDO $db,int $actorId,?int $targetUserId,?int $vehicleId,?int $reportId,string $action,string $reason): void {
        $values=[$actorId,$targetUserId,$vehicleId,$reportId,$action,$reason];
        $db->prepare('INSERT INTO moderation_actions(actor_id,target_user_id,vehicle_id,report_id,action,reason) VALUES(?,?,?,?,?,?)')->execute($values);
        $db->prepare('INSERT INTO admin_logs(actor_id,target_user_id,vehicle_id,report_id,action,reason) VALUES(?,?,?,?,?,?)')->execute($values);
    }
}
