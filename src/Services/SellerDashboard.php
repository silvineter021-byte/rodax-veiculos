<?php
declare(strict_types=1);
namespace Rodax\Services;

use DateTimeImmutable;
use DateTimeZone;
use PDO;

final class SellerDashboard {
    public function __construct(private PDO $db) {}

    public function data(int $sellerId, string $period, int $shift, string $status, int $page): array {
        $tz = new DateTimeZone('America/Sao_Paulo');
        $today = new DateTimeImmutable('today', $tz);
        $period = in_array($period, ['week','month','year'], true) ? $period : 'month';
        $shift = max(-120, min(120, $shift));
        $anchor = match ($period) {
            'week' => $today->modify('monday this week')->modify(($shift >= 0 ? '+' : '').$shift.' weeks'),
            'year' => $today->modify('first day of january')->modify(($shift >= 0 ? '+' : '').$shift.' years'),
            default => $today->modify('first day of this month')->modify(($shift >= 0 ? '+' : '').$shift.' months'),
        };
        [$start,$end] = match ($period) {
            'week' => [$anchor, $anchor->modify('+6 days')],
            'year' => [$anchor, $anchor->modify('+1 year -1 day')],
            default => [$anchor, $anchor->modify('last day of this month')],
        };
        $countsQ=$this->db->prepare("SELECT CASE WHEN moderation_pending=1 THEN 'pending_review' WHEN status='deleted' THEN previous_status ELSE status END AS effective_status,COUNT(*) qty FROM vehicles WHERE seller_id=? AND (status IN ('active','paused','sold') OR (status='deleted' AND previous_status='sold')) GROUP BY effective_status");
        $countsQ->execute([$sellerId]); $counts=['active'=>0,'paused'=>0,'sold'=>0,'pending_review'=>0];
        foreach ($countsQ->fetchAll() as $row) $counts[$row['effective_status']] = (int)$row['qty'];
        $salesQ=$this->db->prepare("SELECT COUNT(*) qty,COALESCE(SUM(valor_venda),0) total,COALESCE(AVG(valor_venda),0) average FROM vehicles WHERE seller_id=? AND (status='sold' OR (status='deleted' AND previous_status='sold')) AND data_venda BETWEEN ? AND ? AND valor_venda IS NOT NULL");
        $salesQ->execute([$sellerId,$start->format('Y-m-d'),$end->format('Y-m-d')]); $sales=$salesQ->fetch();
        $bins=[]; $labels=[];
        if ($period==='year') {
            for($d=$start;$d<=$end;$d=$d->modify('+1 month')) { $key=$d->format('Y-m');$bins[$key]=['count'=>0,'value'=>0.0];$labels[$key]=$d->format('m/Y'); }
            $group='DATE_FORMAT(data_venda,\'%Y-%m\')';
        } else {
            $step=$period==='week'?1:1;
            for($d=$start;$d<=$end;$d=$d->modify('+'.$step.' day')) { $key=$d->format('Y-m-d');$bins[$key]=['count'=>0,'value'=>0.0];$labels[$key]=$period==='week'?$d->format('d/m'):$d->format('d'); }
            $group='data_venda';
        }
        $chartQ=$this->db->prepare("SELECT $group bucket,COUNT(*) qty,COALESCE(SUM(valor_venda),0) amount FROM vehicles WHERE seller_id=? AND (status='sold' OR (status='deleted' AND previous_status='sold')) AND data_venda BETWEEN ? AND ? AND valor_venda IS NOT NULL GROUP BY bucket ORDER BY bucket");
        $chartQ->execute([$sellerId,$start->format('Y-m-d'),$end->format('Y-m-d')]);
        foreach($chartQ->fetchAll() as $row) if(isset($bins[$row['bucket']])) $bins[$row['bucket']]=['count'=>(int)$row['qty'],'value'=>(float)$row['amount']];
        $allowed=['active','paused','sold','deleted','pending_review']; $status=in_array($status,$allowed,true)?$status:''; $page=max(1,$page);$limit=10;
        $where=$status==='deleted'?"v.seller_id=? AND v.previous_status IS NOT NULL AND v.deleted_at>=DATE_SUB(NOW(),INTERVAL 30 DAY)":($status==='pending_review'?"v.seller_id=? AND v.status<>'deleted' AND v.moderation_pending=1":"v.seller_id=? AND v.status<>'deleted'");$params=[$sellerId];
        if($status!==''&&$status!=='pending_review'){ $where.=' AND v.status=?';$params[]=$status; }
        $totalQ=$this->db->prepare("SELECT COUNT(*) FROM vehicles v WHERE $where");$totalQ->execute($params);$total=(int)$totalQ->fetchColumn();$pages=max(1,(int)ceil($total/$limit));$page=min($page,$pages);$offset=($page-1)*$limit;
        $sql="SELECT v.*,
          (SELECT COALESCE(p.thumbnail_path,p.path) FROM vehicle_photos p WHERE p.vehicle_id=v.id ORDER BY p.is_primary DESC,p.position LIMIT 1) photo,
          (SELECT COUNT(*) FROM vehicle_photos p WHERE p.vehicle_id=v.id) photo_count,
          (SELECT COUNT(*) FROM vehicle_equipments ve WHERE ve.vehicle_id=v.id) option_count,
          (SELECT COALESCE(SUM(vv.hit_count),0) FROM vehicle_views vv WHERE vv.vehicle_id=v.id) views,
          (SELECT COALESCE(SUM(vv.qr_hit_count),0) FROM vehicle_views vv WHERE vv.vehicle_id=v.id) qr_views,
          (SELECT COUNT(*) FROM favorites f WHERE f.vehicle_id=v.id) favorites,
          (SELECT COUNT(*) FROM conversations c WHERE c.vehicle_id=v.id) conversations
          FROM vehicles v WHERE $where ORDER BY v.created_at DESC LIMIT ? OFFSET ?";
        $listQ=$this->db->prepare($sql);$listQ->bindValue(1,$sellerId,PDO::PARAM_INT);
        $bind=2; if($status!=='')$listQ->bindValue($bind++,$status,PDO::PARAM_STR);
        $listQ->bindValue($bind++,$limit,PDO::PARAM_INT);$listQ->bindValue($bind,$offset,PDO::PARAM_INT);$listQ->execute();
        $vehicles=$listQ->fetchAll();$market=new MarketPosition($this->db);
        foreach($vehicles as &$v){$v['quality']=VehicleQuality::calculate($v,(int)$v['photo_count'],(int)$v['option_count']);$v['market']=$market->forVehicle($v);}unset($v);
        return ['vehicles'=>$vehicles,'counts'=>$counts,'sales'=>['quantity'=>(int)$sales['qty'],'total'=>(float)$sales['total'],'average'=>(float)$sales['average']],
          'chart'=>['labels'=>array_values($labels),'counts'=>array_map(fn($x)=>$x['count'],array_values($bins)),'values'=>array_map(fn($x)=>$x['value'],array_values($bins))],
          'period'=>$period,'shift'=>$shift,'start'=>$start->format('Y-m-d'),'end'=>$end->format('Y-m-d'),'periodLabel'=>$this->periodLabel($period,$start,$end),'status'=>$status,'page'=>$page,'pages'=>$pages,'total'=>$total];
    }

    private function periodLabel(string $period, DateTimeImmutable $start, DateTimeImmutable $end): string {
        return match($period) {'week'=>$start->format('d/m/Y').' a '.$end->format('d/m/Y'),'year'=>$start->format('Y'),default=>$start->format('m/Y')};
    }
}
