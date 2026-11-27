<?php
declare(strict_types=1);
namespace Rodax\Services;
use PDO;
use DomainException;
final class ListingManagement {
    public function __construct(private PDO $db){}
    public function archive(int $vehicle,int $user,bool $restore):bool{
        $sql=$restore
            ? "UPDATE vehicles SET status=previous_status,previous_status=NULL,deleted_at=NULL WHERE id=? AND seller_id=? AND status='deleted' AND previous_status IS NOT NULL AND deleted_at>=DATE_SUB(NOW(),INTERVAL 30 DAY)"
            : "UPDATE vehicles SET previous_status=status,deleted_at=NOW(),status='deleted' WHERE id=? AND seller_id=? AND status IN ('active','paused','sold')";
        $q=$this->db->prepare($sql);$q->execute([$vehicle,$user]);return $q->rowCount()===1;
    }
    public function photos(int $vehicle,int $user):array{
        $q=$this->db->prepare("SELECT p.* FROM vehicle_photos p JOIN vehicles v ON v.id=p.vehicle_id WHERE v.id=? AND v.seller_id=? AND v.status<>'deleted' ORDER BY p.position,p.id");
        $q->execute([$vehicle,$user]);return $q->fetchAll();
    }
    public function changePhoto(int $vehicle,int $user,int $photo,string $action,int $target=0):void{
        $this->db->beginTransaction();$files=[];
        try{
            $q=$this->db->prepare("SELECT id FROM vehicles WHERE id=? AND seller_id=? AND status<>'deleted' FOR UPDATE");
            $q->execute([$vehicle,$user]);if(!$q->fetchColumn())throw new DomainException('Anúncio indisponível.',404);
            $rows=$this->photos($vehicle,$user);$ids=array_map('intval',array_column($rows,'id'));
            $index=array_search($photo,$ids,true);if($index===false)throw new DomainException('Foto indisponível.',404);
            $cover=0;foreach($rows as $row)if($row['is_primary'])$cover=(int)$row['id'];
            if($action==='remover'){
                if(count($ids)<2)throw new DomainException('Mantenha pelo menos uma foto.',422);
                $q=$this->db->prepare('DELETE FROM vehicle_photos WHERE vehicle_id=? AND id=?');$q->execute([$vehicle,$photo]);
                array_splice($ids,$index,1);
                $root=realpath(dirname(__DIR__,2).'/public/uploads/vehicles/'.$vehicle);
                foreach(['path','large_path','thumbnail_path'] as $key){
                    $path=$rows[$index][$key]??'';
                    if(!$root||!str_starts_with($path,"/uploads/vehicles/$vehicle/"))continue;
                    $file=realpath(dirname(__DIR__,2).'/public'.$path);
                    if($file&&dirname($file)===$root)$files[$file]=true;
                }
            }elseif($action==='capa')$cover=$photo;
            else{
                $dest=match($action){'esquerda'=>max(0,$index-1),'direita'=>min(count($ids)-1,$index+1),'mover'=>array_search($target,$ids,true),default=>false};
                if($dest===false)throw new DomainException('Destino inválido.',422);
                array_splice($ids,$index,1);array_splice($ids,$dest,0,[$photo]);
            }
            if(!in_array($cover,$ids,true))$cover=$ids[0];
            $q=$this->db->prepare('UPDATE vehicle_photos SET position=?,is_primary=? WHERE vehicle_id=? AND id=?');
            foreach($ids as $position=>$id)$q->execute([$position,(int)($id===$cover),$vehicle,$id]);
            $this->db->commit();
        }catch(\Throwable $e){if($this->db->inTransaction())$this->db->rollBack();throw $e;}
        foreach(array_keys($files) as $file)if(!unlink($file))throw new DomainException('Foto retirada da galeria, mas a limpeza do arquivo falhou.',500);
    }
}
