<?php
declare(strict_types=1);
namespace Rodax\Controllers;
use Rodax\Database;

final class FavoriteController {
    public function index(): void {
        $userId=$this->requireUser();if($userId===null)return;
        $q=Database::connection()->prepare("SELECT v.*,f.created_at AS favorited_at,(SELECT COALESCE(p.thumbnail_path,p.path) FROM vehicle_photos p WHERE p.vehicle_id=v.id ORDER BY p.is_primary DESC,p.position LIMIT 1) photo,(SELECT p.width FROM vehicle_photos p WHERE p.vehicle_id=v.id ORDER BY p.is_primary DESC,p.position LIMIT 1) photo_width,(SELECT p.height FROM vehicle_photos p WHERE p.vehicle_id=v.id ORDER BY p.is_primary DESC,p.position LIMIT 1) photo_height,EXISTS(SELECT 1 FROM price_history ph WHERE ph.vehicle_id=v.id AND ph.new_price<ph.old_price AND ph.created_at>=DATE_SUB(NOW(),INTERVAL 30 DAY)) price_reduced FROM favorites f JOIN vehicles v ON v.id=f.vehicle_id WHERE f.user_id=? ORDER BY f.created_at DESC");$q->execute([$userId]);
        $n=Database::connection()->prepare('SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 20');$n->execute([$userId]);$read=Database::connection()->prepare('UPDATE notifications SET read_at=NOW() WHERE user_id=? AND read_at IS NULL');$read->execute([$userId]);view('favorites/index',['vehicles'=>$q->fetchAll(),'notifications'=>$n->fetchAll()]);
    }
    public function toggle(int $vehicleId): void {
        $userId=$this->requireUser(); if($userId===null)return;
        if(!$this->validCsrf()){http_response_code(419);view('errors/500');return;}
        $db=Database::connection();
        $v=$db->prepare("SELECT seller_id,status FROM vehicles WHERE id=?");
        $v->execute([$vehicleId]); $vehicle=$v->fetch();
        if(!$vehicle || (int)$vehicle['seller_id']===$userId){header('Location: /favoritos');return;}
        $exists=$db->prepare('SELECT 1 FROM favorites WHERE user_id=? AND vehicle_id=?');
        $exists->execute([$userId,$vehicleId]); $saved=(bool)$exists->fetchColumn();
        $desired=isset($_POST['saved']) ? $_POST['saved']==='1' : !$saved;
        if($desired && $vehicle['status']!=='active'){header('Location: /favoritos');return;}
        if($desired) {
            $db->prepare('INSERT INTO favorites(user_id,vehicle_id) VALUES(?,?) ON DUPLICATE KEY UPDATE vehicle_id=VALUES(vehicle_id)')->execute([$userId,$vehicleId]);
        } else {
            $db->prepare('DELETE FROM favorites WHERE user_id=? AND vehicle_id=?')->execute([$userId,$vehicleId]);
        }
        header('Location: '.$this->safeBack());
    }
    private function safeBack(): string {
        $target=$_POST['return_to']??'/favoritos';
        if(!is_string($target) || !str_starts_with($target,'/') || str_starts_with($target,'//'))return '/favoritos';
        if(!is_string($target) || preg_match('/[\x00-\x20\\\\]/',$target))return '/favoritos';
        $path=parse_url($target,PHP_URL_PATH);
        if(!is_string($path) || !preg_match('#^/(?:veiculos|favoritos|veiculo/[0-9]+)?$#D',$path))return '/favoritos';
        return $target;
    }
    private function requireUser(): ?int {if(!empty($_SESSION['user_id']))return(int)$_SESSION['user_id'];header('Location: /entrar');return null;}
    private function validCsrf(): bool{return isset($_POST['_token'],$_SESSION['csrf'])&&hash_equals($_SESSION['csrf'],(string)$_POST['_token']);}
}
