<?php
declare(strict_types=1);
require_once __DIR__.'/isolation.php';
require dirname(__DIR__).'/src/helpers.php';require dirname(__DIR__).'/src/Database.php';require dirname(__DIR__).'/src/Services/FipeUnavailable.php';require dirname(__DIR__).'/src/Services/FipeService.php';
use Rodax\Database;
use Rodax\Services\FipeService;
use Rodax\Services\FipeUnavailable;
function cacheCheck(bool $ok,string $label): void {if(!$ok)throw new RuntimeException($label);echo "OK: $label\n";}
$db=Database::connection();$db->beginTransaction();
try{
    // Keep fixtures isolated from valid catalog entries already present in the real local cache.
    $fixtureTag=bin2hex(random_bytes(8));$brandId=(string)random_int(900000,999999);$modelId=(string)random_int(900000,999999);$fipeCode=sprintf('%06d-%d',random_int(0,999999),random_int(0,9));$catalogPath='/marcas/v1/carros';$catalogQuery=['reference'=>random_int(1,999999)];
    $calls=0;$transport=static function(string $url,int $timeout)use(&$calls):array{$calls++;if($timeout>6)throw new RuntimeException('Timeout excessivo');return ['status'=>200,'body'=>'[{"nome":"Acura","valor":"1"}]'];};
    $service=new FipeService($transport,$db);$one=$service->getWithMeta($catalogPath,$catalogQuery);$two=$service->getWithMeta($catalogPath,$catalogQuery);
    cacheCheck($calls===1&&$one['data']===$two['data']&&!$two['stale'],'segunda consulta de marcas usa cache sem chamar API');

    $detail=['codigoFipe'=>$fipeCode,'valor'=>'R$ 9.843,00','mesReferencia'=>'novembro de 2026','marca'=>'Acura','modelo'=>'Integra GS 1.8','anoModelo'=>1991,'combustivel'=>'Gasolina'];
    $detailTransport=static fn(string $url,int $timeout):array=>['status'=>200,'body'=>json_encode($detail,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE)];
    (new FipeService($detailTransport,$db))->vehicleDetails('carros',$brandId,$modelId,'1991-1');
    $detailUrl='https://fipe.parallelum.com.br/api/v2/cars/brands/'.$brandId.'/models/'.$modelId.'/years/1991-1';$detailKey=hash('sha256',$detailUrl);$identityOnly=['codigoFipe'=>$fipeCode,'mesReferencia'=>'novembro de 2026','marca'=>'Acura','modelo'=>'Integra GS 1.8','anoModelo'=>1991,'combustivel'=>'Gasolina'];
    $db->prepare('UPDATE fipe_cache SET response_json=?,expires_at=DATE_SUB(NOW(),INTERVAL 1 DAY) WHERE cache_key=?')->execute([json_encode($identityOnly,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),$detailKey]);
    $unexpected=0;$cachedService=new FipeService(static function()use(&$unexpected):array{$unexpected++;throw new RuntimeException('simulação offline');},$db);
    $cached=$cachedService->vehicleDetails('carros',$brandId,$modelId,'1991-1');
    cacheCheck($unexpected===1&&$cached['stale']&&$cached['data']['valor']==='R$ 9.843,00'&&$cached['data']['mesReferencia']==='novembro de 2026','preço FIPE fica em cache semântico por código e mês mesmo sem valor no cache da seleção');
    $priceOffline=(new FipeService(static fn()=>['status'=>503,'body'=>''],$db))->priceByCode('carros',$fipeCode,'1991-1');
    cacheCheck($priceOffline['stale']&&$priceOffline['data']['valor']==='R$ 9.843,00','falha do endpoint /preco usa último snapshot do código FIPE');

    $url='https://fipe.parallelum.com.br/api/v2/cars/brands/'.$brandId.'/models';$key=hash('sha256',$url);$old='[{"modelo":"Integra GS 1.8","valor":"1"}]';
    $db->prepare('INSERT INTO fipe_cache(cache_key,source_url,response_json,expires_at) VALUES(?,?,?,DATE_SUB(NOW(),INTERVAL 1 DAY)) ON DUPLICATE KEY UPDATE response_json=VALUES(response_json),expires_at=VALUES(expires_at)')->execute([$key,$url,$old]);
    $offline=new FipeService(static fn()=>['status'=>503,'body'=>''], $db);$stale=$offline->getWithMeta('/veiculos/v1/carros/'.$brandId);
    cacheCheck($stale['stale']&&str_contains((string)$stale['warning'],'anteriores')&&$stale['data'][0]['modelo']==='Integra GS 1.8','API indisponível serve cache vencido com aviso');

    try{(new FipeService(static fn()=>['status'=>200,'body'=>'<html>erro</html>'],$db))->getWithMeta('/marcas/v1/carros',['reference'=>random_int(1,999999)]);throw new RuntimeException('HTML tratado como resposta FIPE válida');}
    catch(FipeUnavailable){cacheCheck(true,'resposta inválida sem cache é rejeitada');}
}finally{$db->rollBack();}
