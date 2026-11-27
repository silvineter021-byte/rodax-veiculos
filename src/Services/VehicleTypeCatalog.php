<?php
declare(strict_types=1);
namespace Rodax\Services;

use PDO;
use InvalidArgumentException;

final class VehicleTypeCatalog {
    public const TYPES=['carros'=>'Carro','motos'=>'Moto','caminhoes'=>'Caminhão','onibus'=>'Ônibus'];
    public const AXLES=['4x2 (Toco)','6x2 (Truck)','6x4 (Traçado)','8x2 (Bitruck)','Outra'];
    public function __construct(private PDO $db) {}
    public function bodies(string $type): array {
        $q=$this->db->prepare('SELECT name FROM body_styles WHERE vehicle_type=? ORDER BY sort_order,id');$q->execute([$type]);return $q->fetchAll(PDO::FETCH_COLUMN);
    }
    public function equipment(string $type): array {
        $q=$this->db->prepare("SELECT e.id,e.name,e.slug,COALESCE(e.display_group,e.category) category FROM equipment e WHERE e.is_active=1 AND (NOT EXISTS(SELECT 1 FROM equipment_vehicle_types t WHERE t.equipment_id=e.id) OR EXISTS(SELECT 1 FROM equipment_vehicle_types t WHERE t.equipment_id=e.id AND t.vehicle_type=?)) AND (?<>'motos' OR e.slug<>'blindado') ORDER BY category,e.name");$q->execute([$type,$type]);return $q->fetchAll();
    }
    public function validate(array $data,array $ids,?string $originalType=null): void {
        $type=$data['category']??'';
        if(!isset(self::TYPES[$type]))throw new InvalidArgumentException('Selecione um tipo válido.');
        if($originalType!==null&&$originalType!==$type)throw new InvalidArgumentException('O tipo do anúncio não pode ser alterado. Crie outro anúncio.');
        if(($data['body_type']??'')!==''&&!in_array($data['body_type'],$this->bodies($type),true))throw new InvalidArgumentException('A carroceria não pertence ao tipo escolhido.');
        $axles=$data['traction_axles']??'';
        if($axles!==''&&(!in_array($type,['caminhoes','onibus'],true)||!in_array($axles,self::AXLES,true)))throw new InvalidArgumentException('Configuração de tração/eixos incompatível.');
        if($type!=='carros'&&!empty($data['doors']))throw new InvalidArgumentException('Portas não se aplica a este tipo.');
        $allowed=array_map('intval',array_column($this->equipment($type),'id'));
        foreach($ids as $id)if(!is_scalar($id)||!ctype_digit((string)$id)||!in_array((int)$id,$allowed,true))throw new InvalidArgumentException('Opcional incompatível com o tipo escolhido.');
    }
}
