<?php
declare(strict_types=1);
namespace Rodax\Controllers;

use Rodax\Services\FipeRequestValidator;
use Rodax\Services\FipeService;
use Rodax\Services\FipeUnavailable;

final class FipeController {
    private function run(callable $fn): never {
        header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');
        try{$result=$fn();echo json_encode($result,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);}
        catch(\InvalidArgumentException $e){http_response_code(422);echo json_encode(['error'=>$e->getMessage()],JSON_UNESCAPED_UNICODE);}
        catch(FipeUnavailable $e){http_response_code(503);echo json_encode(['error'=>$e->getMessage(),'stale'=>false],JSON_UNESCAPED_UNICODE);}
        catch(\Throwable $e){error_log((string)$e);http_response_code(502);echo json_encode(['error'=>'Não foi possível consultar a FIPE agora.'],JSON_UNESCAPED_UNICODE);}
        exit;
    }
    private function type(): string {$type=$_GET['tipo']??null;return FipeRequestValidator::type($type==='onibus'?'caminhoes':$type);}
    private function svc(): FipeService {return new FipeService();}

    public function tables(): never {$this->run(fn()=> $this->svc()->tables());}
    public function brands(): never {$this->run(fn()=> $this->svc()->getWithMeta('/marcas/v1/'.$this->type(),$this->referenceQuery()));}
    public function models(): never {$this->run(function(){$brand=FipeRequestValidator::code($_GET['marca']??null,'Código da marca');if(!ctype_digit($brand))throw new \InvalidArgumentException('Código da marca inválido.');return $this->svc()->getWithMeta('/veiculos/v1/'.$this->type().'/'.$brand,$this->referenceQuery());});}
    public function years(): never {$this->run(function(){$brand=FipeRequestValidator::code($_GET['marca']??null,'Código da marca');$model=FipeRequestValidator::code($_GET['modelo']??null,'Código do modelo');if(!ctype_digit($brand)||!ctype_digit($model))throw new \InvalidArgumentException('Código de marca ou modelo inválido.');return $this->svc()->getWithMeta('/anos/v1/'.$this->type().'/'.$brand.'/'.$model,$this->referenceQuery());});}
    public function price(): never {$this->run(function(){$type=$this->type();$code=FipeRequestValidator::fipeCode($_GET['codigo']??null);$year=FipeRequestValidator::yearCode($_GET['ano']??null);return $this->svc()->priceByCode($type,$code,$year,$this->reference());});}
    public function details(): never {$this->run(function(){$brand=FipeRequestValidator::code($_GET['marca']??null,'Código da marca');$model=FipeRequestValidator::code($_GET['modelo']??null,'Código do modelo');if(!ctype_digit($brand)||!ctype_digit($model))throw new \InvalidArgumentException('Código de marca ou modelo inválido.');$year=FipeRequestValidator::yearCode($_GET['ano']??null);return $this->svc()->vehicleDetails($this->type(),$brand,$model,$year,$this->reference());});}

    private function reference(): ?int {return FipeRequestValidator::reference($_GET['reference']??$_GET['tabela_referencia']??null);}
    private function referenceQuery(): array {$reference=$this->reference();return $reference!==null?['reference'=>$reference]:[];}
}
