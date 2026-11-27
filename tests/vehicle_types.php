<?php
declare(strict_types=1);
require_once __DIR__.'/isolation.php';
require dirname(__DIR__).'/src/bootstrap.php';
use Rodax\Database;
use Rodax\Services\VehicleTypeCatalog;
use Rodax\Services\VehicleEditor;
use Rodax\Repositories\VehicleSearch;
function verifyType(bool $ok,string $label):void{if(!$ok)throw new RuntimeException($label);echo "OK: $label\n";}
function rejected(callable $fn,string $label):void{try{$fn();}catch(InvalidArgumentException|RuntimeException $e){verifyType(true,$label);return;}throw new RuntimeException('Não rejeitado: '.$label);}
$db=Database::connection();$catalog=new VehicleTypeCatalog($db);
$counts=$db->query('SELECT (SELECT COUNT(*) FROM vehicles) vehicles,(SELECT COUNT(*) FROM favorites) favorites,(SELECT COUNT(*) FROM conversations) conversations')->fetch();
foreach(['carros'=>16,'motos'=>18,'caminhoes'=>20,'onibus'=>11] as $type=>$count){verifyType(count($catalog->bodies($type))===$count,'catálogo de carrocerias '.$type);$catalog->validate(['category'=>$type,'body_type'=>'Outro'],[]);}
rejected(fn()=>$catalog->validate(['category'=>'motos','body_type'=>'Hatch'],[]),'carroceria de outro tipo');
rejected(fn()=>$catalog->validate(['category'=>'motos','traction_axles'=>'4x2 (Toco)'],[]),'tração em moto');
rejected(fn()=>$catalog->validate(['category'=>'onibus','doors'=>4],[]),'portas em ônibus');
rejected(fn()=>$catalog->validate(['category'=>'motos'],[],'carros'),'troca de tipo');
$bike=$db->query("SELECT id FROM equipment WHERE slug='moto-quickshifter'")->fetchColumn();$armored=$db->query("SELECT id FROM equipment WHERE slug='blindado'")->fetchColumn();
rejected(fn()=>$catalog->validate(['category'=>'carros'],[$bike]),'opcional de moto em carro');
rejected(fn()=>$catalog->validate(['category'=>'motos'],[$armored]),'blindado em moto');
$general=$db->query("SELECT id FROM equipment WHERE slug='ar-condicionado'")->fetchColumn();foreach(array_keys(VehicleTypeCatalog::TYPES) as $type)$catalog->validate(['category'=>$type],[$general]);verifyType(true,'opcional geral permitido para todos');
$search=new VehicleSearch($db);$result=$search->search(VehicleSearch::filters(['category'=>'motos','body_type'=>'Hatch','traction_axles'=>'4x2 (Toco)','equipment'=>[$armored]]));verifyType(!isset($result['filters']['body_type'],$result['filters']['traction_axles'])&&!$result['filters']['equipment'],'limpeza de filtros incompatíveis');
$plain=VehicleSearch::filters(['body_type'=>'Hatch','equipment'=>[$bike]]);verifyType(!isset($plain['body_type'])&&!$plain['equipment'],'sem tipo: somente filtros gerais');
$controller=new Rodax\Controllers\VehicleController();$resolve=new ReflectionMethod($controller,'resolveFipeSelection');
$manual=['category'=>'onibus','bus_manual'=>'1','manual_make'=>'Mercedes-Benz','manual_model'=>'Ônibus teste','manual_year'=>'2024','manual_fuel'=>'Diesel'];$resolved=$resolve->invoke($controller,$manual);verifyType($resolved['fipe_code']===null&&$resolved['fipe_price']===null&&$resolved['make']==='Mercedes-Benz','ônibus manual sem FIPE');
rejected(fn()=>$resolve->invoke($controller,array_replace($manual,['manual_make'=>'<script>'])),'marca manual malformada');
rejected(fn()=>$resolve->invoke($controller,array_replace($manual,['category'=>'carros'])),'modo manual restrito a ônibus');
$_GET=['tipo'=>'onibus'];$fipeController=new Rodax\Controllers\FipeController();$map=new ReflectionMethod($fipeController,'type');verifyType($map->invoke($fipeController)==='caminhoes','rota FIPE de ônibus usa caminhões');$_GET=[];
$parse=new ReflectionMethod($controller,'vehicleData');$validate=new ReflectionMethod($controller,'validate');$input=array_replace($manual,['year_make'=>'2024','mileage'=>'0','price'=>'100000','transmission'=>'Automatizado','body_type'=>'Urbano','traction_axles'=>'4x2 (Toco)','color'=>'Branca','city'=>'São Paulo','state_code'=>'SP']);$data=array_replace($parse->invoke($controller,$input),$resolve->invoke($controller,$input));verifyType($validate->invoke($controller,$data)===null,'validação completa de ônibus manual');
foreach(array_keys(VehicleTypeCatalog::TYPES) as $type){$old=['category'=>$type,'body_type'=>'Outro','price'=>100000];$editId=1;$error=null;ob_start();require dirname(__DIR__).'/views/seller/create.php';$html=ob_get_clean();verifyType(str_contains($html,'name="category" data-fipe-type required disabled')&&str_contains($html,'name="category" value="'.$type.'"'),'HTML de edição com tipo bloqueado: '.$type);}
$db->beginTransaction();try{
 $db->prepare("INSERT INTO users(email,password_hash,full_name) VALUES(?,?,?)")->execute([uniqid().'@example.invalid','unused','Vendedor teste']);
 $db->prepare("INSERT INTO vehicles(seller_id,category,make,model,year_make,year_model,mileage,price,color,status) VALUES(?,'carros','Teste','Teste',2024,2024,0,100000,'Branca','active')")->execute([$db->lastInsertId()]);
 $original=$db->query("SELECT * FROM vehicles WHERE seller_id IS NOT NULL LIMIT 1")->fetch();
 if(!$original)throw new RuntimeException('Anúncio existente necessário para testar edição.');
 $editor=new VehicleEditor($db);rejected(fn()=>$editor->save((int)$original['id'],(int)$original['seller_id'],array_replace($original,['category'=>'onibus']),[],null),'edição bloqueia alteração do tipo no serviço');
 rejected(fn()=>$editor->save((int)$original['id'],0,$original,[],null),'vendedor sem propriedade não edita');
 $insert=$db->prepare("INSERT INTO vehicles(seller_id,category,make,model,year_make,year_model,mileage,price,color,status) VALUES(?,'onibus','Teste','Teste',2024,2024,0,100000,'Branca','active')");$insert->execute([$original['seller_id']]);$id=(int)$db->lastInsertId();$q=$db->prepare('SELECT * FROM vehicles WHERE id=?');$q->execute([$id]);$bus=$q->fetch();$bus['traction_axles']='6x2 (Truck)';$editor->save($id,(int)$bus['seller_id'],$bus,[],null);$q->execute([$id]);verifyType($q->fetch()['traction_axles']==='6x2 (Truck)','tração persistida na edição');
}finally{$db->rollBack();}
$after=$db->query('SELECT (SELECT COUNT(*) FROM vehicles) vehicles,(SELECT COUNT(*) FROM favorites) favorites,(SELECT COUNT(*) FROM conversations) conversations')->fetch();verifyType($counts===$after,'contagens preservadas após fixtures');echo json_encode($after,JSON_UNESCAPED_UNICODE)."\n";
