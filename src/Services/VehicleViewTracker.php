<?php
declare(strict_types=1);
namespace Rodax\Services;

use PDO;

final class VehicleViewTracker {
    public function __construct(private PDO $db) {}

    public function record(int $vehicleId, int $sellerId, ?string $origin=null): void {
        if ($vehicleId <= 0 || (!empty($_SESSION['user_id']) && (int)$_SESSION['user_id'] === $sellerId)) return;
        $identity = !empty($_SESSION['user_id']) ? 'user:'.(int)$_SESSION['user_id'] : 'session:'.session_id();
        $key = hash_hmac('sha256', $identity, (string)config('APP_KEY', 'rodax-view-key'));
        $now = (new \DateTimeImmutable('now', new \DateTimeZone('America/Sao_Paulo')))->format('Y-m-d H:i:s');
        $this->db->beginTransaction();
        try {
            $origin=$origin==='qr'?'qr':null;
            $insert = $this->db->prepare('INSERT IGNORE INTO vehicle_views(vehicle_id,viewer_key,viewed_at,origin,qr_hit_count) VALUES(?,?,?,?,?)');
            $insert->execute([$vehicleId, $key, $now,$origin,$origin==='qr'?1:0]);
            if ($insert->rowCount() === 0) {
                $find = $this->db->prepare('SELECT viewed_at FROM vehicle_views WHERE vehicle_id=? AND viewer_key=? FOR UPDATE');
                $find->execute([$vehicleId, $key]);
                $last = $find->fetchColumn();
                if ($last !== false && strtotime((string)$last) <= time() - 1800) {
                    $update = $this->db->prepare('UPDATE vehicle_views SET viewed_at=?,origin=?,hit_count=hit_count+1,qr_hit_count=qr_hit_count+? WHERE vehicle_id=? AND viewer_key=?');
                    $update->execute([$now,$origin,$origin==='qr'?1:0,$vehicleId,$key]);
                }
            }
            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }
}
