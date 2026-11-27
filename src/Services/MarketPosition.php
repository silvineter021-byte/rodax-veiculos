<?php
declare(strict_types=1);
namespace Rodax\Services;

use PDO;

final class MarketPosition {
    public const MIN_SIMILAR=3, YEAR_WINDOW=2, AVERAGE_BAND=0.03;
    public function __construct(private PDO $db) {}
    public function forVehicle(array $vehicle): ?array {
        if(empty($vehicle['id'])||empty($vehicle['seller_id'])||empty($vehicle['year_model'])||(float)($vehicle['price']??0)<=0)return null;
        $byCode=!empty($vehicle['fipe_code']);
        $filter=$byCode?'fipe_code=?':'make=? AND model=?';
        $params=$byCode?[$vehicle['fipe_code']]:[$vehicle['make'],$vehicle['model']];
        $q=$this->db->prepare("SELECT COUNT(*) quantity,AVG(price) average_price FROM vehicles WHERE status='active' AND $filter AND year_model BETWEEN ? AND ? AND id<>? AND seller_id<>? AND price>0");
        $q->execute([...$params,max(0,(int)$vehicle['year_model']-self::YEAR_WINDOW),(int)$vehicle['year_model']+self::YEAR_WINDOW,(int)$vehicle['id'],(int)$vehicle['seller_id']]);
        $row=$q->fetch();$count=(int)($row['quantity']??0);$average=(float)($row['average_price']??0);
        if($count<self::MIN_SIMILAR||$average<=0)return null;
        $difference=((float)$vehicle['price']/$average)-1;
        $label=abs($difference)<=self::AVERAGE_BAND?'Na média de anúncios semelhantes':number_format(abs($difference)*100,0,',','.').'% '.($difference<0?'abaixo':'acima').' da média de '.$count.' anúncios semelhantes no RODAX ('.\money($average).')';
        return ['count'=>$count,'average'=>$average,'difference'=>$difference,'label'=>$label];
    }
}
