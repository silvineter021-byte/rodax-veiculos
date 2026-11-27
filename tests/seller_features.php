<?php
declare(strict_types=1);
require_once __DIR__.'/isolation.php';
require dirname(__DIR__).'/src/helpers.php';
require dirname(__DIR__).'/src/Database.php';
spl_autoload_register(static function(string $name):void {if(str_starts_with($name,'Rodax\\')){ $file=dirname(__DIR__).'/src/'.str_replace('\\','/',substr($name,6)).'.php';if(is_file($file))require $file; }});
use Rodax\Database;
use Rodax\Services\VehicleQuality;
use Rodax\Services\MarketPosition;
use Rodax\Services\SellerReport;
use Rodax\Controllers\SellerToolsController;
function check(bool $ok,string $label):void {if(!$ok)throw new RuntimeException($label);echo "OK: $label\n";}
$_SESSION=[];$userMethod=new ReflectionMethod(SellerToolsController::class,'user');$guest=$userMethod->invoke(new SellerToolsController());check($guest===null,'usuário sem login não acessa exportação nem folha');
$empty=VehicleQuality::calculate([],0,0);check($empty['score']===0&&$empty['label']==='Fraco'&&count($empty['tips'])===5,'anúncio vazio e dicas');
$full=array_fill_keys(VehicleQuality::TECH_FIELDS,'valor');$full['description']=str_repeat('Á',100);$full['fipe_code']='001004-9';$complete=VehicleQuality::calculate($full,10,8);check($complete['score']===100&&$complete['label']==='Excelente'&&!$complete['tips'],'anúncio completo');
$mid=VehicleQuality::calculate(['description'=>str_repeat('a',40)],5,4);check($mid['score']===33&&$mid['tips'][0]==='Complete a ficha técnica do veículo','pontuação intermediária e prioridade de dica');
$csv=SellerReport::csv(['start'=>'2026-01-01','end'=>'2026-01-31','salesSummary'=>['quantity'=>1,'total'=>100,'average'=>100],'counts'=>['active'=>1,'paused'=>0,'sold'=>1],'salesRows'=>[['data_venda'=>'2026-01-02','make'=>'Citröen','model'=>'C3, "Plus"','year_model'=>2024,'price'=>120,'valor_venda'=>100]],'vehicles'=>[['make'=>'=SUM(A1)','model'=>'Teste','year_model'=>2024,'status'=>'active','price'=>100,'views'=>0,'favorites'=>0,'conversations'=>0,'quality'=>['score'=>40,'label'=>'Bom']]]]);
check(str_starts_with($csv,"\xEF\xBB\xBF")&&str_contains($csv,'Citröen')&&str_contains($csv,'""Plus""')&&str_contains($csv,"'=SUM(A1)"),'CSV com BOM, acentos, aspas e fórmula protegida');
$db=Database::connection();$db->beginTransaction();
try {
  $suffix=bin2hex(random_bytes(6));$users=[];
  foreach(['a','b'] as $name){$q=$db->prepare("INSERT INTO users(email,password_hash,account_type,full_name) VALUES(?,?,'cpf',?)");$q->execute([$name.$suffix.'@example.invalid','test',$name]);$users[]=(int)$db->lastInsertId();}
  $make='RodaxTeste'.$suffix;
  $add=static function(int $seller,int $year,float $price,string $model='Teste')use($db,$make):int {
    $q=$db->prepare("INSERT INTO vehicles(seller_id,category,make,model,year_make,year_model,mileage,price,color,status) VALUES(?,'carros',?,?,?,?,?,?,'Preta','active')");
    $q->execute([$seller,$make,$model,$year,$year,0,$price]);return (int)$db->lastInsertId();
  };
  $target=$add($users[0],2024,100000);$add($users[0],2024,1);
  $add($users[1],2024,95000);$add($users[1],2025,105000);$add($users[1],2027,1);$add($users[1],2024,1,'Outro');
  $vehicle=['id'=>$target,'seller_id'=>$users[0],'make'=>$make,'model'=>'Teste','year_model'=>2024,'price'=>100000,'fipe_code'=>null];$market=new MarketPosition($db);
  check($market->forVehicle($vehicle)===null,'menos de três semelhantes; próprio vendedor, ano e modelo excluídos');
  $add($users[1],2026,100000);$position=$market->forVehicle($vehicle);
  check($position!==null&&$position['count']===3&&abs($position['average']-100000)<0.01&&str_starts_with($position['label'],'Na média'),'três semelhantes e faixa de 3%');
  $vehicle['price']=96000;$position=$market->forVehicle($vehicle);check($position!==null&&str_contains($position['label'],'4% abaixo'),'diferença abaixo da média');
  $report=(new SellerReport($db))->data($users[0],['period'=>'month']);
  check(count($report['vehicles'])===2&&$report['counts']['active']===2,'relatório contém apenas anúncios do próprio vendedor');
  $q=$db->prepare("SELECT COUNT(*) FROM vehicles WHERE id=? AND seller_id=? AND status='active'");$q->execute([$target,$users[1]]);check((int)$q->fetchColumn()===0,'folha QR bloqueia ID de outro vendedor');
  $db->prepare("UPDATE vehicles SET status='paused' WHERE id=?")->execute([$target]);$q->execute([$target,$users[0]]);check((int)$q->fetchColumn()===0,'anúncio pausado não gera folha QR');
  echo "OK: fixtures revertidas após o teste.\n";
} finally {if($db->inTransaction())$db->rollBack();}
