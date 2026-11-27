<?php
declare(strict_types=1);
namespace Rodax\Services;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use PDO;

final class SellerReport {
    public const MAX_ROWS=500;
    public function __construct(private PDO $db) {}
    public function data(int $sellerId,array $query): array {
        $base=(new SellerDashboard($this->db))->data($sellerId,(string)($query['period']??'month'),(int)($query['shift']??0),'',1);
        $start=$base['start'];$end=$base['end'];
        if(isset($query['start'])||isset($query['end'])) {
            $start=(string)($query['start']??'');$end=(string)($query['end']??'');
            $a=DateTimeImmutable::createFromFormat('!Y-m-d',$start,new DateTimeZone('America/Sao_Paulo'));
            $b=DateTimeImmutable::createFromFormat('!Y-m-d',$end,new DateTimeZone('America/Sao_Paulo'));
            if(!$a||!$b||$a->format('Y-m-d')!==$start||$b->format('Y-m-d')!==$end||$a>$b||$a->modify('+5 years')<$b)throw new InvalidArgumentException('Escolha um período válido de até 5 anos.');
        }
        $counts=$base['counts'];
        $q=$this->db->prepare("SELECT COUNT(*) qty,COALESCE(SUM(valor_venda),0) total,COALESCE(AVG(valor_venda),0) average FROM vehicles WHERE seller_id=? AND (status='sold' OR (status='deleted' AND previous_status='sold')) AND data_venda BETWEEN ? AND ? AND valor_venda IS NOT NULL");$q->execute([$sellerId,$start,$end]);$s=$q->fetch();
        $q=$this->db->prepare("SELECT data_venda,make,model,year_model,price,valor_venda FROM vehicles WHERE seller_id=? AND (status='sold' OR (status='deleted' AND previous_status='sold')) AND data_venda BETWEEN ? AND ? ORDER BY data_venda DESC,id DESC LIMIT ?");$q->bindValue(1,$sellerId,PDO::PARAM_INT);$q->bindValue(2,$start);$q->bindValue(3,$end);$q->bindValue(4,self::MAX_ROWS,PDO::PARAM_INT);$q->execute();$sales=$q->fetchAll();
        $q=$this->db->prepare("SELECT v.*,(SELECT COALESCE(SUM(hit_count),0) FROM vehicle_views WHERE vehicle_id=v.id) views,(SELECT COUNT(*) FROM favorites WHERE vehicle_id=v.id) favorites,(SELECT COUNT(*) FROM conversations WHERE vehicle_id=v.id) conversations,(SELECT COUNT(*) FROM vehicle_photos WHERE vehicle_id=v.id) photos,(SELECT COUNT(*) FROM vehicle_equipments WHERE vehicle_id=v.id) options_count FROM vehicles v WHERE v.seller_id=? AND v.status<>'deleted' ORDER BY v.created_at DESC LIMIT ?");$q->bindValue(1,$sellerId,PDO::PARAM_INT);$q->bindValue(2,self::MAX_ROWS,PDO::PARAM_INT);$q->execute();$vehicles=$q->fetchAll();
        foreach($vehicles as &$v)$v['quality']=VehicleQuality::calculate($v,(int)$v['photos'],(int)$v['options_count']);unset($v);
        return ['start'=>$start,'end'=>$end,'counts'=>$counts,'salesSummary'=>['quantity'=>(int)$s['qty'],'total'=>(float)$s['total'],'average'=>(float)$s['average']],'salesRows'=>$sales,'vehicles'=>$vehicles,'salesLimited'=>(int)$s['qty']>self::MAX_ROWS,'vehiclesLimited'=>array_sum($counts)>self::MAX_ROWS];
    }
    public static function csvCell(mixed $value): string {
        $text=(string)$value;
        return preg_match('/^[=+\-@]/u',$text)?"'".$text:$text;
    }
    public static function csv(array $data): string {
        $stream=fopen('php://temp','w+');fwrite($stream,"\xEF\xBB\xBF");
        $row=static function(array $cells)use($stream):void {fputcsv($stream,array_map([self::class,'csvCell'],$cells),';','"','');};
        $row(['RODAX · Relatório do vendedor']);$row(['Período',self::date($data['start']).' a '.self::date($data['end'])]);
        $row(['Vendas',$data['salesSummary']['quantity']]);$row(['Total vendido',\money($data['salesSummary']['total'])]);$row(['Ticket médio',\money($data['salesSummary']['average'])]);
        foreach(['active'=>'Ativos','paused'=>'Pausados','sold'=>'Vendidos'] as $key=>$label)$row([$label,$data['counts'][$key]]);
        $row([]);$row(['Vendas do período']);$row(['Data','Veículo','Preço anunciado','Valor de venda','Diferença']);
        foreach($data['salesRows'] as $v)$row([self::date($v['data_venda']),$v['make'].' '.$v['model'].' '.$v['year_model'],\money($v['price']),\money($v['valor_venda']),\money((float)$v['valor_venda']-(float)$v['price'])]);
        $row([]);$row(['Anúncios']);$row(['Veículo','Status','Preço','Visualizações','Favoritos','Conversas','Qualidade']);
        foreach($data['vehicles'] as $v)$row([$v['make'].' '.$v['model'].' '.$v['year_model'],self::status($v['status']),\money($v['price']),$v['views'],$v['favorites'],$v['conversations'],$v['quality']['score'].'/100 · '.$v['quality']['label']]);
        if($data['salesLimited']??false)$row(['Vendas limitadas às primeiras '.self::MAX_ROWS.' linhas.']);
        if($data['vehiclesLimited']??false)$row(['Anúncios limitados às primeiras '.self::MAX_ROWS.' linhas.']);
        rewind($stream);$out=stream_get_contents($stream);fclose($stream);return $out;
    }
    public static function date(string $date): string {return (new DateTimeImmutable($date,new DateTimeZone('America/Sao_Paulo')))->format('d/m/Y');}
    public static function status(string $status): string {return ['active'=>'Ativo','paused'=>'Pausado','sold'=>'Vendido'][$status]??$status;}
}
