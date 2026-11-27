<?php
declare(strict_types=1);
require_once __DIR__.'/isolation.php';
require dirname(__DIR__).'/src/bootstrap.php';
use Rodax\Controllers\VehicleController;
use Rodax\Controllers\SellerToolsController;
use Rodax\Controllers\ConversationController;
$db=Rodax\Database::connection();
if($db->query('SELECT DATABASE()')->fetchColumn()!=='rodax_test')throw new RuntimeException('Banco não isolado');
$db->beginTransaction();ob_start();
try{
 $user=$db->prepare('INSERT INTO users(email,password_hash,full_name) VALUES(?,?,?)');
 $ids=[];foreach(['A','B','C'] as $name){$user->execute([uniqid().'@example.invalid','unused',$name]);$ids[]=(int)$db->lastInsertId();}
 $db->prepare("INSERT INTO vehicles(seller_id,make,model,year_make,year_model,mileage,price,color,status) VALUES(?,'Marca','Modelo',2020,2020,0,50000,'Preta','active')")->execute([$ids[1]]);
 $vehicle=(int)$db->lastInsertId();
 $db->prepare('INSERT INTO conversations(vehicle_id,buyer_id,seller_id) VALUES(?,?,?)')->execute([$vehicle,$ids[2],$ids[1]]);
 $chat=(int)$db->lastInsertId();$_SESSION['user_id']=$ids[0];$_POST=['_token'=>csrf_token(),'status'=>'paused'];
 $vc=new VehicleController();$cc=new ConversationController();
 foreach([fn()=>$vc->edit($vehicle),fn()=>$vc->update($vehicle),fn()=>$vc->sellForm($vehicle),fn()=>$vc->markSold($vehicle),fn()=>(new SellerToolsController())->sheet($vehicle),fn()=>$cc->show($chat),fn()=>$cc->send($chat)] as $action){
  http_response_code(200);$action();if(http_response_code()!==404)throw new RuntimeException('Acesso alheio não bloqueado.');
 }
 $validate=new ReflectionMethod($vc,'validatePhotos');
 foreach(['foto.php','foto.jpg'] as $name){$files=['name'=>[$name],'tmp_name'=>[__FILE__],'error'=>[UPLOAD_ERR_OK],'size'=>[filesize(__FILE__)]];
 if($validate->invoke($vc,$files)===null)throw new RuntimeException('Upload inválido aceito.');}
}finally{ob_end_clean();$db->rollBack();}
echo "OK autorização, QR, chat e upload inválido\n";
