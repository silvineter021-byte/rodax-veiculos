<?php
declare(strict_types=1);
namespace Rodax\Repositories;
use PDO;
use InvalidArgumentException;

final class VehicleSearch {
    public const SORTS=['recent'=>'Mais recentes','price_asc'=>'Menor preço','price_desc'=>'Maior preço','mileage'=>'Menor quilometragem','year'=>'Maior ano'];
    public const STATES=['AC','AL','AP','AM','BA','CE','DF','ES','GO','MA','MT','MS','MG','PA','PB','PR','PE','PI','RJ','RN','RS','RO','RR','SC','SP','SE','TO'];
    public function __construct(private PDO $db) {}
    public static function filters(array $input): array {
        $f=[];
        foreach(['fipe_code','q','state','fuel','transmission','category','color','body_type','traction_axles','single_owner','ipva_paid','licensed','revisions_current','owner_manual','spare_key','accepts_trade','accepts_financing','include_sold','price_min','price_max','year_min','year_max','mileage_max','sort','page'] as $key) {
            if(!isset($input[$key]) || $input[$key]==='')continue;
            if(!is_string($input[$key]))throw new InvalidArgumentException('Filtro inválido: '.$key);
            $value=trim($input[$key]); if($value==='')continue;
            if(strlen($value)>150)throw new InvalidArgumentException('O filtro informado é muito longo.');
            $f[$key]=$value;
        }
        foreach(['price_min','price_max','year_min','year_max','mileage_max','page'] as $key) {
            if(!isset($f[$key]))continue;
            $decimal=str_starts_with($key,'price');
            $v=str_replace(',','.',$f[$key]);
            if(!preg_match($decimal?'/^[0-9]+(?:\.[0-9]{1,2})?$/D':'/^[0-9]+$/D',$v))throw new InvalidArgumentException('Informe valores numéricos válidos, sem separador de milhares.');
            $n=$decimal?(float)$v:(int)$v;
            $max=$decimal?9999999999.99:($key==='page'?1000000:($key==='mileage_max'?4294967295:(int)date('Y')+2));
            $min=$key==='page'?1:(str_starts_with($key,'year')?1900:0);
            if($n<$min || $n>$max)throw new InvalidArgumentException('Valor fora do intervalo permitido: '.$key);
            $f[$key]=$decimal?number_format($n,2,'.',''):$n;
        }
        if(isset($f['fipe_code']))\Rodax\Services\FipeRequestValidator::fipeCode($f['fipe_code']);
        foreach(['price','year'] as $range)if(isset($f[$range.'_min'],$f[$range.'_max']) && $f[$range.'_min']>$f[$range.'_max'])throw new InvalidArgumentException('O mínimo não pode ser maior que o máximo.');
        $choices=['state'=>self::STATES,'category'=>['carros','motos','caminhoes','onibus'],'color'=>\Rodax\Services\VehicleOptions::COLORS,'fuel'=>['Flex','Gasolina','Diesel','Etanol','Híbrido','Elétrico','GNV'],'transmission'=>['Manual','Automático','Automatizado','CVT','Não se aplica']];
        foreach($choices as $key=>$options)if(isset($f[$key])&&!in_array($f[$key],$options,true))throw new InvalidArgumentException('Selecione uma opção válida para '.$key.'.');
        foreach(['single_owner','ipva_paid','licensed','revisions_current','owner_manual','spare_key','accepts_trade','accepts_financing','include_sold'] as $key)if(isset($f[$key])&&$f[$key]!=='1')throw new InvalidArgumentException('Filtro inválido: '.$key.'.');
        $f['sort']=$f['sort']??'recent'; if(!isset(self::SORTS[$f['sort']]))$f['sort']='recent';
        $f['page']=$f['page']??1; $f['equipment']=[];
        if(isset($input['equipment'])) {
            if(!is_array($input['equipment'])||count($input['equipment'])>100)throw new InvalidArgumentException('Seleção de equipamentos inválida.');
            foreach($input['equipment'] as $id) {if(!is_scalar($id)||!ctype_digit((string)$id)||(int)$id<1)throw new InvalidArgumentException('Equipamento inválido.');$f['equipment'][]=(int)$id;}
            $f['equipment']=array_values(array_unique($f['equipment']));
        }
        if(empty($f['category'])){unset($f['body_type'],$f['traction_axles']);$f['equipment']=[];}
        return $f;
    }
    private function query(string $sql,array $params): \PDOStatement {
        $q=$this->db->prepare($sql);foreach($params as $i=>$value)$q->bindValue($i+1,$value,is_int($value)?PDO::PARAM_INT:PDO::PARAM_STR);$q->execute();return $q;
    }
    public function search(array $f, ?string $offer=null): array {
        if($offer!==null&&!in_array($offer,['below_fipe','reduced','recent','views'],true))throw new InvalidArgumentException('Oferta inválida.');
        $catalog=new \Rodax\Services\VehicleTypeCatalog($this->db);$type=$f['category']??'';
        $bodies=$type!==''?$catalog->bodies($type):[];
        $available=$type!==''?$catalog->equipment($type):[];
        if(isset($f['body_type'])&&!in_array($f['body_type'],$bodies,true))unset($f['body_type']);
        if(isset($f['traction_axles'])&&(!in_array($type,['caminhoes','onibus'],true)||!in_array($f['traction_axles'],\Rodax\Services\VehicleTypeCatalog::AXLES,true)))unset($f['traction_axles']);
        $selected=$f['equipment'];$known=[];
        if($selected)$known=array_map('intval',$this->query('SELECT id FROM equipment WHERE id IN ('.implode(',',array_fill(0,count($selected),'?')).')',$selected)->fetchAll(PDO::FETCH_COLUMN));
        $f['equipment']=array_values(array_unique([...array_intersect($selected,array_map('intval',array_column($available,'id'))),...array_diff($selected,$known)]));
        $where=[!empty($f['include_sold'])?"v.status IN ('active','sold')":"v.status='active'"]; $params=[];
        if(isset($f['q'])){$where[]='(v.make LIKE ? OR v.model LIKE ? OR v.version LIKE ?)';$params=array_fill(0,3,'%'.strtr($f['q'],['!'=>'!!','%'=>'!%','_'=>'!_']).'%');$where[1]="(v.make LIKE ? ESCAPE '!' OR v.model LIKE ? ESCAPE '!' OR v.version LIKE ? ESCAPE '!')";}
        if(isset($f['fipe_code'])){$where[]='v.fipe_code=?';$params[]=$f['fipe_code'];}
        if($offer==='below_fipe'){$where[]='v.fipe_price>0 AND v.price<v.fipe_price*?';$params[]=1-\Rodax\Services\VehicleOptions::FIPE_MARGIN;}
        if($offer==='reduced')$where[]='EXISTS (SELECT 1 FROM price_history ph WHERE ph.vehicle_id=v.id AND ph.new_price<ph.old_price AND ph.created_at>=DATE_SUB(NOW(),INTERVAL 30 DAY))';
        foreach(['state'=>'state_code','fuel'=>'fuel_type','transmission'=>'transmission','category'=>'category','color'=>'color','body_type'=>'body_type','traction_axles'=>'traction_axles'] as $key=>$column)if(isset($f[$key])){$where[]="v.$column=?";$params[]=$f[$key];}
        foreach(['single_owner','ipva_paid','licensed','revisions_current','owner_manual','spare_key','accepts_trade','accepts_financing'] as $key)if(isset($f[$key])){$where[]="v.$key=1";}
        foreach(['price_min'=>['price','>='],'price_max'=>['price','<='],'year_min'=>['year_model','>='],'year_max'=>['year_model','<='],'mileage_max'=>['mileage','<=']] as $key=>[$column,$op])if(isset($f[$key])){$where[]="v.$column $op ?";$params[]=$f[$key];}
        foreach($f['equipment'] as $id){$where[]='EXISTS (SELECT 1 FROM vehicle_equipments ve JOIN equipment e ON e.id=ve.equipment_id WHERE ve.vehicle_id=v.id AND ve.equipment_id=? AND e.is_active=1)';$params[]=$id;}
        $condition=implode(' AND ',$where);
        $total=(int)$this->query("SELECT COUNT(*) FROM vehicles v WHERE $condition",$params)->fetchColumn();
        $pages=max(1,(int)ceil($total/12));$page=min($f['page'],$pages);$f['page']=$page;
        $orders=['recent'=>'v.created_at DESC','price_asc'=>'v.price ASC','price_desc'=>'v.price DESC','mileage'=>'v.mileage ASC','year'=>'v.year_model DESC'];
        $order=$offer==='views'?'(SELECT COALESCE(SUM(vw.hit_count),0) FROM vehicle_views vw WHERE vw.vehicle_id=v.id) DESC,v.created_at DESC':$orders[$f['sort']];
        $vehicles=$this->query("SELECT v.*,(SELECT COALESCE(p.thumbnail_path,p.path) FROM vehicle_photos p WHERE p.vehicle_id=v.id ORDER BY p.is_primary DESC,p.position,p.id LIMIT 1) photo,(SELECT p.width FROM vehicle_photos p WHERE p.vehicle_id=v.id ORDER BY p.is_primary DESC,p.position,p.id LIMIT 1) photo_width,(SELECT p.height FROM vehicle_photos p WHERE p.vehicle_id=v.id ORDER BY p.is_primary DESC,p.position,p.id LIMIT 1) photo_height,EXISTS(SELECT 1 FROM price_history ph WHERE ph.vehicle_id=v.id AND ph.new_price<ph.old_price AND ph.created_at>=DATE_SUB(NOW(),INTERVAL 30 DAY)) price_reduced FROM vehicles v WHERE $condition ORDER BY $order,v.id DESC LIMIT ? OFFSET ?",[...$params,12,($page-1)*12])->fetchAll();
        $counts=$this->query("SELECT ve.equipment_id,COUNT(*) total FROM vehicle_equipments ve JOIN vehicles v ON v.id=ve.vehicle_id WHERE $condition GROUP BY ve.equipment_id",$params)->fetchAll(PDO::FETCH_KEY_PAIR);
        $equipment=[];
        foreach($available as $item){$item['count']=(int)($counts[$item['id']]??0);$equipment[$item['category']][]=$item;}
        return ['vehicles'=>$vehicles,'filters'=>$f,'total'=>$total,'page'=>$page,'pages'=>$pages,'equipment'=>$equipment,'error'=>null,'bodies'=>$bodies];
    }
}
