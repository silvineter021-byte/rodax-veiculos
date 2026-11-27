<?php
declare(strict_types=1);
namespace Rodax\Controllers;
use Rodax\Database;
use Rodax\Services\VehicleOptions;
final class HomeController {
    public function index(): void {
        $types=['carros'=>'Carros','motos'=>'Motos','caminhoes'=>'Caminhões','onibus'=>'Ônibus'];
        $category=is_string($_GET['category']??null)&&isset($types[$_GET['category']])?$_GET['category']:'carros';
        $vehicles=$belowFipe=$bodyCounts=$brandCounts=$stateCounts=$priceCounts=[];
        $typeCounts=array_fill_keys(array_keys($types),0);$homeUnavailable=false;
        try {
            $db=Database::connection();
            $q=$db->prepare("SELECT category,COUNT(*) total FROM vehicles WHERE status='active' GROUP BY category");$q->execute();
            foreach($q->fetchAll() as $row)if(isset($typeCounts[$row['category']]))$typeCounts[$row['category']]=(int)$row['total'];
            $base="SELECT v.*,(SELECT COALESCE(p.thumbnail_path,p.path) FROM vehicle_photos p WHERE p.vehicle_id=v.id ORDER BY p.is_primary DESC,p.position LIMIT 1) photo,(SELECT COUNT(*) FROM vehicle_photos p WHERE p.vehicle_id=v.id) photo_count,EXISTS(SELECT 1 FROM price_history ph WHERE ph.vehicle_id=v.id AND ph.new_price<ph.old_price AND ph.created_at>=DATE_SUB(NOW(),INTERVAL 30 DAY)) price_reduced FROM vehicles v WHERE v.status='active' AND v.category=?";
            $q=$db->prepare($base.' ORDER BY v.created_at DESC,v.id DESC LIMIT 12');$q->execute([$category]);$vehicles=$q->fetchAll();
            $q=$db->prepare($base.' AND v.fipe_price>0 AND v.price<v.fipe_price*? ORDER BY v.created_at DESC,v.id DESC LIMIT 8');$q->execute([$category,1-VehicleOptions::FIPE_MARGIN]);$belowFipe=$q->fetchAll();
            // Only aggregate public active listings; no changes to search rules or stored data.
            foreach(['body_type'=>'bodyCounts','make'=>'brandCounts','state_code'=>'stateCounts'] as $column=>$target){
                $q=$db->prepare("SELECT $column label,COUNT(*) total FROM vehicles WHERE status='active' AND category=? AND $column IS NOT NULL AND $column<>'' GROUP BY $column ORDER BY total DESC,$column LIMIT 8");$q->execute([$category]);$$target=$q->fetchAll();
            }
            foreach([[0,50000],[50000.01,100000],[100000.01,200000],[200000.01,null]] as [$min,$max]){
                $q=$db->prepare("SELECT COUNT(*) FROM vehicles WHERE status='active' AND category=? AND price>=?".($max!==null?' AND price<=?':''));$q->execute($max!==null?[$category,$min,$max]:[$category,$min]);$total=(int)$q->fetchColumn();
                if($total)$priceCounts[]=['min'=>$min,'max'=>$max,'total'=>$total];
            }
        } catch(\Throwable $e) { $homeUnavailable=true; }
        view('home',compact('vehicles','belowFipe','bodyCounts','brandCounts','stateCounts','priceCounts','typeCounts','types','category','homeUnavailable'));
    }
}
