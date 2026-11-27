<?php
declare(strict_types=1);
namespace Rodax\Services;

use Closure;
use InvalidArgumentException;
use Throwable;

final class FipeSelection {
    private ?Closure $fetch;
    private FipeService $service;
    public function __construct(?callable $fetch=null,?FipeService $service=null) {
        $this->fetch=$fetch?Closure::fromCallable($fetch):null;$this->service=$service??new FipeService();
    }

    public function resolve(string $type,string $brandCode,string $modelCode,string $yearCode): array {
        if($type==='onibus')$type='caminhoes';
        if(!in_array($type,FipeRequestValidator::TYPES,true)||!ctype_digit($brandCode)||!ctype_digit($modelCode))throw new InvalidArgumentException('Selecione tipo, marca e modelo válidos na FIPE.');
        FipeRequestValidator::yearCode($yearCode);
        $stale=false;$warning=null;
        $brandResult=$this->request('/marcas/v1/'.$type);$stale=$stale||$brandResult['stale'];$warning=$brandResult['warning']??null;
        $brand=$this->find($brandResult['data'],$brandCode);
        if(!$brand)throw new InvalidArgumentException('A marca selecionada não pertence à lista FIPE atual.');

        $modelResult=$this->request('/veiculos/v1/'.$type.'/'.$brandCode);$stale=$stale||$modelResult['stale'];$warning=$modelResult['warning']??$warning;
        $model=$this->find($modelResult['data'],$modelCode);
        if(!$model)throw new InvalidArgumentException('O modelo selecionado não pertence à marca escolhida.');

        $yearResult=$this->request('/anos/v1/'.$type.'/'.$brandCode.'/'.$modelCode);$stale=$stale||$yearResult['stale'];$warning=$yearResult['warning']??$warning;
        $year=$this->find($yearResult['data'],$yearCode);
        if(!$year)throw new InvalidArgumentException('Ano e combustível não disponíveis para o modelo escolhido.');

        $details=null;
        try {
            $detailResult=$this->fetch?['data'=>($this->fetch)('/detalhes/v1/'.$type.'/'.$brandCode.'/'.$modelCode.'/'.$yearCode),'stale'=>false,'warning'=>null]:$this->service->vehicleDetails($type,$brandCode,$modelCode,$yearCode);
            $details=$this->object($detailResult['data']);$stale=$stale||$detailResult['stale'];$warning=$detailResult['warning']??$warning;
        } catch(Throwable $e) {$warning='Preço FIPE indisponível agora; será mostrado novamente quando a consulta puder ser concluída.';}

        $yearModel=(int)explode('-', $yearCode,2)[0];if($yearModel===32000)$yearModel=(int)date('Y');
        $fuel=$this->fuel((string)($details['combustivel']??$this->withoutYear(self::label($year))));
        $fipeCode=is_array($details)&&preg_match('/^\d{6}-\d$/D',(string)($details['codigoFipe']??''))?(string)$details['codigoFipe']:null;
        $fipePrice=is_array($details)?$this->price($details['valor']??null):null;
        $month=is_array($details)?trim((string)($details['mesReferencia']??'')):'';
        if($stale)$warning='Fipe API indisponível; a seleção foi validada com dados FIPE antigos do cache.';
        elseif($details===null||$fipePrice===null)$warning=$warning??'Preço FIPE indisponível; o anúncio poderá ser salvo sem o valor de referência.';

        return ['make'=>self::label($brand),'model'=>self::label($model),'year_model'=>$yearModel,'fuel_type'=>$fuel,
            'fipe_code'=>$fipeCode,'fipe_price'=>$fipePrice,'fipe_reference_month'=>$month!==''?$month:null,
            'fipe_stale'=>$stale,'fipe_warning'=>$warning];
    }

    private function request(string $path): array {
        if($this->fetch)return ['data'=>($this->fetch)($path),'stale'=>false,'warning'=>null];
        return $this->service->getWithMeta($path);
    }
    private function find(array $rows,string $code): ?array {foreach($rows as $row)if(is_array($row)&&self::code($row)===$code)return $row;return null;}
    private static function code(array $row): string {return (string)($row['valor']??$row['codigo']??$row['code']??$row['value']??'');}
    private static function label(array $row): string {return trim((string)($row['nome']??$row['modelo']??$row['name']??''));}
    private function object(array $data): array {if(array_is_list($data))foreach($data as $row)if(is_array($row))return $row;return $data;}
    private function withoutYear(string $value): string {return trim((string)preg_replace('/^(?:\d{4}|32000)\s*/','',$value));}
    private function fuel(string $value): string {$normalized=mb_strtolower(trim($value),'UTF-8');return match($normalized){'álcool','alcool','etanol'=>'Etanol','gás natural','gas natural','gnv'=>'GNV',default=>trim($value)};}
    private function price(mixed $value): ?float {if(!is_string($value)||!preg_match('/^R\$\s*([0-9]+(?:\.[0-9]{3})*),([0-9]{2})$/u',trim($value),$m))return null;$price=(float)(str_replace('.','',$m[1]).'.'.$m[2]);return $price>0?$price:null;}
}
