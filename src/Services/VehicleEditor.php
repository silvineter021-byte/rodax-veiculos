<?php
declare(strict_types=1);
namespace Rodax\Services;
use PDO;
use RuntimeException;

final class VehicleEditor {
    public function __construct(private PDO $db) {}
    public function save(int $id,int $owner,array $data,array $equipment,?float $fipePrice): void {
        $ownsTransaction=!$this->db->inTransaction();
        if($ownsTransaction)$this->db->beginTransaction();
        try {
            $q=$this->db->prepare("SELECT price,category FROM vehicles WHERE id=? AND seller_id=? AND status<>'deleted' FOR UPDATE");
            $q->execute([$id,$owner]); $current=$q->fetch();
            if(!$current)throw new RuntimeException('Anúncio não encontrado.',404);
            if($current['category']!==$data['category'])throw new RuntimeException('O tipo não pode ser alterado.',422);
            $fields=['category','make','model','version','year_make','year_model','mileage','price','fipe_code','fipe_reference_month','fuel_type','transmission','traction_axles','body_type','color','license_plate','plate_final_digit','single_owner','ipva_paid','licensed','revisions_current','owner_manual','spare_key','accepts_trade','accepts_financing','cep','doors','description','city','state_code'];
            $assign=[];$values=[];
            foreach($fields as $field){$assign[]="$field=?";$values[]=$data[$field]??null;}
            $assign[]='fipe_price=?';$values[]=$fipePrice;$values[]=$id;$values[]=$owner;
            $this->db->prepare('UPDATE vehicles SET '.implode(',',$assign).' WHERE id=? AND seller_id=?')->execute($values);
            $this->db->prepare('DELETE FROM vehicle_equipments WHERE vehicle_id=?')->execute([$id]);
            $insert=$this->db->prepare('INSERT INTO vehicle_equipments(vehicle_id,equipment_id) VALUES(?,?)');
            foreach(array_unique($equipment) as $equipmentId)$insert->execute([$id,$equipmentId]);
            $old=number_format((float)$current['price'],2,'.','');$new=number_format((float)$data['price'],2,'.','');
            if($old!==$new) {
                $this->db->prepare('INSERT INTO price_history(vehicle_id,old_price,new_price,changed_by) VALUES(?,?,?,?)')->execute([$id,$old,$new,$owner]);
                if((float)$new<(float)$old) {
                    $payload=json_encode(['vehicle_id'=>$id,'vehicle'=>$data['make'].' '.$data['model'],'old_price'=>(float)$old,'new_price'=>(float)$new],JSON_THROW_ON_ERROR);
                    $this->db->prepare("INSERT INTO notifications(user_id,type,data_json) SELECT user_id,'price_drop',? FROM favorites WHERE vehicle_id=? AND user_id<>?")->execute([$payload,$id,$owner]);
                }
            }
            if($ownsTransaction)$this->db->commit();
        } catch(\Throwable $e) {if($ownsTransaction && $this->db->inTransaction())$this->db->rollBack();throw $e;}
    }
}
