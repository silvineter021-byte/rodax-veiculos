<?php
declare(strict_types=1);
require_once __DIR__.'/isolation.php';

ob_start();
session_save_path(sys_get_temp_dir());
require dirname(__DIR__).'/src/bootstrap.php';

use Rodax\Controllers\VehicleController;
use Rodax\Database;
use Rodax\Services\SellerDashboard;
use Rodax\Services\VehicleViewTracker;
use Rodax\Services\ChatRateLimit;
use Rodax\Services\VehicleEditor;
use Rodax\Controllers\ConversationController;

function salesCheck(bool $condition, string $label): void {
    if (!$condition) throw new RuntimeException($label);
    echo "OK: $label\n";
}

$db=Database::connection();
$marker='rodax-sales-test-'.bin2hex(random_bytes(8));
$users=[];$vehicles=[];
$originalSession=$_SESSION;
$controller=new VehicleController();
try {
    $insertUser=$db->prepare('INSERT INTO users(email,password_hash,full_name) VALUES(?,?,?)');
    foreach(['owner','viewer'] as $role) {
        $insertUser->execute([$role.'-'.$marker.'@example.invalid',password_hash(bin2hex(random_bytes(8)),PASSWORD_DEFAULT),'Teste '.$role]);
        $users[$role]=(int)$db->lastInsertId();
    }
    $insertVehicle=$db->prepare("INSERT INTO vehicles(seller_id,make,model,year_make,year_model,mileage,price,color,status,data_venda,valor_venda) VALUES(?,?,?,2022,2023,1000,?,'Prata',?,?,?)");
    $makeVehicle=function(int $seller,string $model,float $price,string $status='active',?string $date=null,?float $value=null) use($insertVehicle,&$vehicles): int {
        $insertVehicle->execute([$seller,'TesteRodax',$model,$price,$status,$date,$value]);
        $id=(int)Database::connection()->lastInsertId();$vehicles[]=$id;return $id;
    };
    $saleId=$makeVehicle($users['owner'],$marker.'-Venda',25000.00);
    $foreignId=$makeVehicle($users['viewer'],$marker.'-OutroDono',16000.00);
    $makeVehicle($users['owner'],$marker.'-MesAnterior',20000.00,'sold',(new DateTimeImmutable('first day of last month'))->modify('+10 days')->format('Y-m-d'),30000.00);
    $makeVehicle($users['owner'],$marker.'-AnoAnterior',21000.00,'sold',(new DateTimeImmutable('today'))->modify('-1 year')->format('Y-m-d'),40000.00);
    $legacyId=$makeVehicle($users['owner'],$marker.'-Legado',10000.00,'sold',null,null);
    $chatVehicle=$makeVehicle($users['owner'],$marker.'-Chat',18000.00);

    $_SESSION=['user_id'=>$users['owner'],'csrf'=>'test-csrf'];
    $_POST=['_token'=>'test-csrf','data_venda'=>(new DateTimeImmutable('tomorrow'))->format('Y-m-d'),'valor_venda'=>'27.000,00'];
    http_response_code(200);ob_start();$controller->markSold($saleId);ob_end_clean();
    salesCheck(http_response_code()===422,'data futura recusada pelo servidor');
    $q=$db->prepare('SELECT status,data_venda,valor_venda FROM vehicles WHERE id=?');$q->execute([$saleId]);$sale=$q->fetch();
    salesCheck($sale['status']==='active'&&$sale['data_venda']===null&&$sale['valor_venda']===null,'venda inválida não altera anúncio');

    $_SESSION=['user_id'=>$users['viewer'],'csrf'=>'test-csrf'];
    $_POST=['_token'=>'test-csrf','data_venda'=>(new DateTimeImmutable('today'))->format('Y-m-d'),'valor_venda'=>'27.000,00'];
    http_response_code(200);ob_start();$controller->markSold($saleId);ob_end_clean();
    salesCheck(http_response_code()===404,'outro vendedor não consegue marcar anúncio alheio como vendido');
    $q=$db->prepare('SELECT status FROM vehicles WHERE id=?');$q->execute([$saleId]);
    salesCheck($q->fetchColumn()==='active','tentativa de outro vendedor não alterou o anúncio');

    $_SESSION=['user_id'=>$users['owner'],'csrf'=>'test-csrf'];
    $_POST=['_token'=>'invalid','data_venda'=>(new DateTimeImmutable('today'))->format('Y-m-d'),'valor_venda'=>'27.000,00'];
    http_response_code(200);ob_start();$controller->markSold($saleId);ob_end_clean();
    salesCheck(http_response_code()===419,'CSRF inválido recusado');

    $_POST=['_token'=>'test-csrf','data_venda'=>(new DateTimeImmutable('today'))->format('Y-m-d'),'valor_venda'=>'27.000,00'];
    http_response_code(200);$controller->markSold($saleId);
    $q=$db->prepare('SELECT status,data_venda,valor_venda FROM vehicles WHERE id=?');$q->execute([$saleId]);$sale=$q->fetch();
    salesCheck($sale['status']==='sold'&&$sale['data_venda']===(new DateTimeImmutable('today'))->format('Y-m-d')&&(float)$sale['valor_venda']===27000.00,'venda salva com valor diferente do preço anunciado');

    $_POST=['_token'=>'test-csrf','status'=>'paused'];http_response_code(200);$controller->changeStatus($saleId);
    $q=$db->prepare('SELECT status,data_venda,valor_venda FROM vehicles WHERE id=?');$q->execute([$saleId]);$reverted=$q->fetch();
    salesCheck($reverted['status']==='paused'&&$reverted['data_venda']===null&&$reverted['valor_venda']===null,'reversão pausa anúncio e limpa os dados da venda');
    $_POST=['_token'=>'test-csrf','data_venda'=>(new DateTimeImmutable('today'))->format('Y-m-d'),'valor_venda'=>'27.000,00'];http_response_code(200);$controller->markSold($saleId);

    $_SESSION=['user_id'=>$users['viewer']];
    $tracker=new VehicleViewTracker($db);
    $tracker->record($saleId,$users['owner']);$tracker->record($saleId,$users['owner']);
    $q=$db->prepare('SELECT hit_count FROM vehicle_views WHERE vehicle_id=?');$q->execute([$saleId]);
    salesCheck((int)$q->fetchColumn()===1,'visualizações repetidas na mesma sessão em menos de 30 minutos são deduplicadas');
    $db->prepare('UPDATE vehicle_views SET viewed_at=? WHERE vehicle_id=?')->execute(['2000-01-01 00:00:00',$saleId]);
    $tracker->record($saleId,$users['owner']);
    $q=$db->prepare('SELECT hit_count FROM vehicle_views WHERE vehicle_id=?');$q->execute([$saleId]);
    salesCheck((int)$q->fetchColumn()===2,'visualização após 30 minutos é contada novamente');
    $_SESSION=['user_id'=>$users['owner']];$tracker->record($saleId,$users['owner']);
    $q=$db->prepare('SELECT hit_count FROM vehicle_views WHERE vehicle_id=?');$q->execute([$saleId]);
    salesCheck((int)$q->fetchColumn()===2,'visualização do próprio vendedor não é contada');

    $db->prepare('INSERT INTO favorites(user_id,vehicle_id) VALUES(?,?)')->execute([$users['viewer'],$saleId]);
    $db->prepare('INSERT INTO conversations(vehicle_id,buyer_id,seller_id) VALUES(?,?,?)')->execute([$saleId,$users['viewer'],$users['owner']]);
    $db->prepare('INSERT INTO conversations(vehicle_id,buyer_id,seller_id) VALUES(?,?,?)')->execute([$chatVehicle,$users['viewer'],$users['owner']]);$chatId=(int)$db->lastInsertId();
    $dashboard=new SellerDashboard($db);
    $week=$dashboard->data($users['owner'],'week',0,'',1);
    $month=$dashboard->data($users['owner'],'month',0,'',1);
    $year=$dashboard->data($users['owner'],'year',0,'',1);
    $lastYear=$dashboard->data($users['owner'],'year',-1,'',1);
    salesCheck($week['sales']['total']===27000.00,'total semanal considera só a semana calendário atual');
    salesCheck($month['sales']['total']===27000.00,'total mensal considera só o mês calendário atual');
    salesCheck($year['sales']['total']===57000.00,'total anual soma vendas do ano e exclui ano anterior');
    salesCheck($lastYear['sales']['total']===40000.00,'navegação anual anterior seleciona o ano-calendário anterior');
    salesCheck($year['counts']['sold']===4,'anúncio legado vendido sem data permanece contado sem entrar nos totais monetários');
    $row=null;foreach($year['vehicles'] as $candidate)if((int)$candidate['id']===$saleId)$row=$candidate;
    salesCheck($row!==null&&(int)$row['views']===2&&(int)$row['favorites']===1&&(int)$row['conversations']===1,'painel conta views, favoritos e conversas do próprio anúncio');

    $sendMessage=$db->prepare('INSERT INTO messages(conversation_id,sender_id,body) VALUES(?,?,?)');for($i=0;$i<ChatRateLimit::MAX_MESSAGES_PER_MINUTE;$i++)$sendMessage->execute([$chatId,$users['viewer'],'Teste de limite']);
    salesCheck((new ChatRateLimit($db))->reached($users['viewer']),'limite configurável identifica dez mensagens no minuto móvel');
    $_SESSION=['user_id'=>$users['viewer'],'csrf'=>'test-csrf'];$_POST=['_token'=>'test-csrf','body'=>'Mensagem bloqueada'];$before=(int)$db->query('SELECT COUNT(*) FROM messages WHERE conversation_id='.(int)$chatId)->fetchColumn();(new ConversationController())->send($chatId);$after=(int)$db->query('SELECT COUNT(*) FROM messages WHERE conversation_id='.(int)$chatId)->fetchColumn();
    salesCheck($after===$before&&str_contains((string)($_SESSION['flash']??''),'Aguarde um minuto'),'mensagem adicional bloqueada com aviso amigável');unset($_SESSION['flash']);
    $db->prepare('UPDATE messages SET created_at=? WHERE sender_id=? AND conversation_id=?')->execute(['2000-01-01 00:00:00',$users['viewer'],$chatId]);
    salesCheck(!(new ChatRateLimit($db))->reached($users['viewer']),'limite permite enviar após janela de um minuto');

    $editData=['category'=>'carros','make'=>'Fiat','model'=>'Palio','version'=>null,'year_make'=>2020,'year_model'=>2021,'mileage'=>2500,'price'=>18500.0,'fipe_code'=>null,'fipe_reference_month'=>null,'fuel_type'=>'Flex','transmission'=>'Manual','body_type'=>'Hatch','color'=>'Prata','license_plate'=>'ABC1D23','plate_final_digit'=>3,'single_owner'=>1,'ipva_paid'=>1,'licensed'=>1,'revisions_current'=>1,'owner_manual'=>1,'spare_key'=>1,'accepts_trade'=>1,'accepts_financing'=>1,'cep'=>null,'doors'=>4,'description'=>null,'city'=>'São Paulo','state_code'=>'SP'];
    (new VehicleEditor($db))->save($chatVehicle,$users['owner'],$editData,[],null);$q=$db->prepare('SELECT body_type,plate_final_digit,single_owner,ipva_paid,licensed,revisions_current,owner_manual,spare_key,accepts_trade,accepts_financing FROM vehicles WHERE id=?');$q->execute([$chatVehicle]);$savedFeatures=$q->fetch();
    salesCheck($savedFeatures['body_type']==='Hatch'&&(int)$savedFeatures['plate_final_digit']===3&&(int)$savedFeatures['single_owner']===1&&(int)$savedFeatures['accepts_financing']===1,'edição grava carroceria, final de placa e campos de procedência');
    try{(new VehicleEditor($db))->save($chatVehicle,$users['viewer'],array_replace($editData,['model'=>'Adulterado']),[],null);throw new RuntimeException('Edição de anúncio alheio aceita');}catch(RuntimeException $e){salesCheck((int)$e->getCode()===404,'vendedor diferente não pode editar ficha de outro anúncio');}

    $_SESSION=['user_id'=>$users['viewer'],'csrf'=>'test-csrf'];
    $_POST=['_token'=>'test-csrf','status'=>'paused'];http_response_code(200);$controller->changeStatus($saleId);
    $q=$db->prepare('SELECT status FROM vehicles WHERE id=?');$q->execute([$saleId]);
    salesCheck($q->fetchColumn()==='sold','outro vendedor não consegue reverter anúncio alheio');
    $_SESSION=[];$_GET=[];http_response_code(200);$controller->dashboard();
    salesCheck(http_response_code()===302,'usuário sem login é redirecionado do painel');
} finally {
    if($vehicles){$marks=implode(',',array_fill(0,count($vehicles),'?'));$db->prepare("DELETE FROM vehicles WHERE id IN ($marks)")->execute($vehicles);}
    if($users){$marks=implode(',',array_fill(0,count($users),'?'));$db->prepare("DELETE FROM users WHERE id IN ($marks)")->execute(array_values($users));}
    $_SESSION=$originalSession;
}
ob_end_flush();
