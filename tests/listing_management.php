<?php
declare(strict_types=1);
require_once __DIR__.'/isolation.php';
require dirname(__DIR__).'/src/bootstrap.php';
use Rodax\Services\ListingManagement;
use Rodax\Services\SellerDashboard;
$db=Rodax\Database::connection();
if($db->query('SELECT DATABASE()')->fetchColumn()!=='rodax_test')throw new RuntimeException('Banco inválido');
function checkManagement(bool $ok,string $msg):void{if(!$ok)throw new RuntimeException($msg);echo "OK $msg\n";}
$svc=new ListingManagement($db);$users=[];$vehicle=0;$file=null;
try{
 $q=$db->prepare('INSERT INTO users(email,password_hash,full_name) VALUES(?,?,?)');
 foreach(['A','B'] as $name){$q->execute([uniqid().'@example.invalid','unused',$name]);$users[]=(int)$db->lastInsertId();}
 [$a,$b]=$users;$db->prepare("INSERT INTO vehicles(seller_id,make,model,year_make,year_model,mileage,price,color,status,data_venda,valor_venda) VALUES(?,'Marca','Modelo',2020,2020,0,50000,'Preta','sold',CURDATE(),48000)")->execute([$a]);$vehicle=(int)$db->lastInsertId();
 $dir=dirname(__DIR__).'/public/uploads/vehicles/'.$vehicle;
 // Do not create a test file in a directory belonging to a real listing.
 $fixturePath='/uploads/vehicles/'.$vehicle.'/'.bin2hex(random_bytes(16)).'.jpg';
 if(!is_dir($dir))mkdir($dir,0755,true);
 $file=dirname(__DIR__).'/public'.$fixturePath;file_put_contents($file,'fixture');
 $ids=[];$q=$db->prepare('INSERT INTO vehicle_photos(vehicle_id,path,position,is_primary) VALUES(?,?,?,?)');
 foreach([0,1,2] as $i){$q->execute([$vehicle,$i===1?$fixturePath:'/unused', $i,(int)($i===0)]);$ids[]=(int)$db->lastInsertId();}
 $stats=new SellerDashboard($db);$before=$stats->data($a,'month',0,'',1);
 checkManagement(!$svc->archive($vehicle,$b,false),'B não exclui anúncio de A');
 checkManagement($svc->archive($vehicle,$a,false)&&!$svc->archive($vehicle,$b,true),'exclusão pelo dono e restauração bloqueada para B');
 $after=$stats->data($a,'month',0,'',1);checkManagement($after['sales']===$before['sales']&&$after['counts']['sold']===1&&$after['total']===0&&$stats->data($a,'month',0,'deleted',1)['total']===1,'venda preservada e lixeira separada');
 $db->prepare('UPDATE vehicles SET deleted_at=NOW()-INTERVAL 31 DAY WHERE id=?')->execute([$vehicle]);checkManagement(!$svc->archive($vehicle,$a,true),'prazo expirado');$db->prepare('UPDATE vehicles SET deleted_at=NOW() WHERE id=?')->execute([$vehicle]);
 checkManagement($svc->archive($vehicle,$a,true)&&$stats->data($a,'month',0,'sold',1)['total']===1,'restauração mantém vendido');
 foreach(['capa','remover','mover'] as $act){try{$svc->changePhoto($vehicle,$b,$ids[1],$act,$ids[0]);throw new RuntimeException('Permissão incorreta');}catch(DomainException $e){checkManagement($e->getCode()===404,'B bloqueado: '.$act);}}
 $svc->changePhoto($vehicle,$a,$ids[2],'capa');$svc->changePhoto($vehicle,$a,$ids[2],'mover',$ids[0]);$photos=$svc->photos($vehicle,$a);checkManagement((int)$photos[0]['id']===$ids[2]&&(int)$photos[0]['is_primary']===1,'ordem e capa persistidas');
 $svc->changePhoto($vehicle,$a,$ids[1],'remover');checkManagement(!is_file($file),'arquivo removido');$svc->changePhoto($vehicle,$a,$ids[2],'remover');
 try{$svc->changePhoto($vehicle,$a,$ids[0],'remover');throw new RuntimeException('Última foto removida');}catch(DomainException $e){checkManagement($e->getCode()===422,'foto mínima');}
 $validate=new ReflectionMethod(Rodax\Controllers\VehicleController::class,'validatePhotos');checkManagement($validate->invoke(new Rodax\Controllers\VehicleController(),['name'=>array_fill(0,21,'a.jpg')])!==null,'21 fotos rejeitadas');
}finally{
 if($vehicle)$db->prepare('DELETE FROM vehicles WHERE id=?')->execute([$vehicle]);
 foreach($users as $user)$db->prepare('DELETE FROM users WHERE id=?')->execute([$user]);
 if($file&&is_file($file))unlink($file);
}
