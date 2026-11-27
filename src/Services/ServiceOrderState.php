<?php
declare(strict_types=1);
namespace Rodax\Services;
use DomainException;
final class ServiceOrderState {
    public const COMMISSION_BPS=1000;
    private const MOVES=['awaiting_payment'=>['paid','cancelled'],'paid'=>['in_progress','cancelled','refunded','disputed'],'in_progress'=>['completed','cancelled','disputed'],'completed'=>['refunded','disputed'],'cancelled'=>[],'refunded'=>[],'disputed'=>['refunded','completed','cancelled']];
    public static function move(string $from,string $to):void {if(!in_array($to,self::MOVES[$from]??[],true))throw new DomainException('Transição de pedido inválida.');}
    public static function split(int $total,int $rate=self::COMMISSION_BPS):array {if($total<1||$rate<0||$rate>10000)throw new DomainException('Valor de pedido inválido.');$commission=(int)round($total*$rate/10000);return ['commission_cents'=>$commission,'company_amount_cents'=>$total-$commission];}
}
