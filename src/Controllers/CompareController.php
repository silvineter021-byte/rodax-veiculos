<?php
declare(strict_types=1);
namespace Rodax\Controllers;
use Rodax\Database;

final class CompareController {
    public function index(): void {
        $ids=$this->ids();$vehicles=[];
        if($ids){$marks=implode(',',array_fill(0,count($ids),'?'));$q=Database::connection()->prepare("SELECT * FROM vehicles WHERE id IN ($marks) AND status='active'");$q->execute($ids);$byId=[];foreach($q->fetchAll() as $v)$byId[(int)$v['id']]=$v;foreach($ids as $id)if(isset($byId[$id]))$vehicles[]=$byId[$id];}
        $equipment=[];foreach($vehicles as $v){$q=Database::connection()->prepare('SELECT e.name FROM equipment e JOIN vehicle_equipments ve ON ve.equipment_id=e.id WHERE ve.vehicle_id=? ORDER BY e.name');$q->execute([$v['id']]);$equipment[$v['id']]=$q->fetchAll(\PDO::FETCH_COLUMN);}view('compare/index',['vehicles'=>$vehicles,'equipment'=>$equipment]);
    }
    public function add(int $id): void {if(!$this->validCsrf()){http_response_code(419);view('errors/500');return;}$q=Database::connection()->prepare("SELECT id FROM vehicles WHERE id=? AND status='active'");$q->execute([$id]);if(!$q->fetchColumn()){http_response_code(404);view('errors/404');return;}$ids=$this->ids();if(!in_array($id,$ids,true)&&count($ids)<3)$ids[]=$id;$_SESSION['compare']=$ids;header('Location: /comparar');}
    public function remove(int $id): void {if(!$this->validCsrf()){http_response_code(419);view('errors/500');return;}$_SESSION['compare']=array_values(array_filter($this->ids(),fn($item)=>$item!==$id));header('Location: /comparar');}
    private function ids(): array {return array_values(array_unique(array_filter(array_map('intval',$_SESSION['compare']??[]),fn($id)=>$id>0)));}
    private function validCsrf(): bool{return isset($_POST['_token'],$_SESSION['csrf'])&&hash_equals($_SESSION['csrf'],(string)$_POST['_token']);}
}
