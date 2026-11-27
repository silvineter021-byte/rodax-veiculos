<?php
declare(strict_types=1);
require_once __DIR__.'/isolation.php';
session_save_path(sys_get_temp_dir());require dirname(__DIR__).'/src/bootstrap.php';
use Rodax\Repositories\VehicleSearch;
function checkOffer(bool $ok,string $label):void{if(!$ok)throw new RuntimeException($label);echo "OK $label\n";}
$db=\Rodax\Database::connection();$repo=new VehicleSearch($db);$tag='offer-test-'.bin2hex(random_bytes(6));
$db->beginTransaction();
try{
 $add=$db->prepare("INSERT INTO vehicles(make,model,category,year_make,year_model,mileage,price,fipe_price,fipe_code,status,color) VALUES(?,?,'carros',2020,2020,100,?,100000,'001004-9',?,'Preta')");$ids=[];
 for($i=0;$i<15;$i++){$add->execute([$tag,'Modelo', $i===0?94999:95000,$i===14?'paused':'active']);$ids[]=(int)$db->lastInsertId();}
 $find=fn($tab,$more=[])=>$repo->search(VehicleSearch::filters(['q'=>$tag,...$more]),$tab);
 checkOffer($find('below_fipe')['total']===1,'FIPE: limite estrito de 5%, apenas ativos');
 checkOffer($find('recent')['total']===14&&count($find('recent')['vehicles'])===12&&count($find('recent',['page'=>'2'])['vehicles'])===2,'paginação 12 + 2');
 checkOffer((int)$find('recent')['vehicles'][0]['id']===$ids[13],'recentes com desempate estável');
 $db->prepare('INSERT INTO vehicle_views(vehicle_id,viewer_key,viewed_at,hit_count) VALUES(?,?,NOW(),?)')->execute([$ids[0],hash('sha256',$tag),10]);
 $db->prepare('INSERT INTO vehicle_views(vehicle_id,viewer_key,viewed_at,hit_count) VALUES(?,?,NOW(),?)')->execute([$ids[1],hash('sha256',$tag.'a'),2]);
 checkOffer((int)$find('views')['vehicles'][0]['id']===$ids[0],'mais visualizados usa hit_count');
 $db->prepare('INSERT INTO users(email,password_hash,full_name) VALUES(?,?,?)')->execute([$tag.'@example.invalid','unused','Teste']);$uid=(int)$db->lastInsertId();
 $db->prepare('INSERT INTO price_history(vehicle_id,old_price,new_price,changed_by,created_at) VALUES(?,?,?,?,NOW())')->execute([$ids[0],100000,94999,$uid]);
 $db->prepare('INSERT INTO price_history(vehicle_id,old_price,new_price,changed_by,created_at) VALUES(?,?,?,?,DATE_SUB(NOW(),INTERVAL 31 DAY))')->execute([$ids[1],100000,95000,$uid]);
 checkOffer($find('reduced')['total']===1,'reduções antigas excluídas');
 checkOffer($find('recent',['category'=>'motos'])['total']===0,'filtro por tipo');
 checkOffer($find('recent',['fipe_code'=>'001004-9'])['total']===14&&$find('recent',['fipe_code'=>'001005-7'])['total']===0,'filtro exato por código FIPE');
 foreach(['bad',[]] as $bad){try{VehicleSearch::filters(['fipe_code'=>$bad]);throw new RuntimeException('Filtro inválido aceito');}catch(InvalidArgumentException $e){echo "OK código inválido rejeitado\n";}}
}finally{$db->rollBack();}
echo "Dados temporários revertidos.\n";
