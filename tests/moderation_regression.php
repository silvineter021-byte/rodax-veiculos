<?php
declare(strict_types=1);
require_once __DIR__.'/isolation.php';

ob_start();
session_save_path(sys_get_temp_dir());
require dirname(__DIR__).'/src/bootstrap.php';

use Rodax\Controllers\AdminController;
use Rodax\Database;

function moderationCheck(bool $condition,string $message): void {
    if (!$condition) throw new RuntimeException($message);
    echo "OK: $message\n";
}

$db=Database::connection();
$tag='moderation-'.bin2hex(random_bytes(8));
$users=[];$vehicleId=0;$extraVehicleId=0;$approvalVehicleId=0;$reportId=0;
$originalSession=$_SESSION;$originalPost=$_POST;$originalGet=$_GET;
$controller=new AdminController();
try {
    $insertUser=$db->prepare('INSERT INTO users(email,password_hash,full_name,is_admin) VALUES(?,?,?,?)');
    foreach(['reporter'=>0,'seller'=>0,'admin'=>1,'other_admin'=>1] as $role=>$admin) {
        $insertUser->execute([$role.'-'.$tag.'@example.invalid',password_hash(bin2hex(random_bytes(12)),PASSWORD_DEFAULT),'Moderação '.$role,$admin]);
        $users[$role]=(int)$db->lastInsertId();
    }
    $db->prepare("INSERT INTO vehicles(seller_id,make,model,year_make,year_model,mileage,price,color,status) VALUES(?, 'TesteRodax','Anúncio Moderado',2020,2021,1000,25000,'Prata','active')")
        ->execute([$users['seller']]);
    $vehicleId=(int)$db->lastInsertId();
    $db->prepare("INSERT INTO vehicles(seller_id,make,model,year_make,year_model,mileage,price,color,status) VALUES(?, 'TesteRodax','Segundo Anúncio',2020,2021,1000,25000,'Prata','active')")
        ->execute([$users['seller']]);
    $extraVehicleId=(int)$db->lastInsertId();
    $db->prepare("INSERT INTO vehicles(seller_id,make,model,year_make,year_model,mileage,price,color,status,moderation_pending) VALUES(?, 'TesteRodax','Anúncio para aprovação',2020,2021,1000,25000,'Prata','paused',1)")
        ->execute([$users['seller']]);
    $approvalVehicleId=(int)$db->lastInsertId();

    $_SESSION=['user_id'=>$users['reporter'],'user_name'=>'Moderacao reporter','is_admin'=>false,'csrf'=>'moderation-token'];
    $_POST=['_token'=>'moderation-token','reason'=>'fraud','details'=>"<script>alert('xss')</script>"];
    http_response_code(200);$controller->submitReport($vehicleId);
    $q=$db->prepare('SELECT id,status FROM moderation_reports WHERE vehicle_id=? AND reporter_id=?');$q->execute([$vehicleId,$users['reporter']]);$report=$q->fetch();$reportId=(int)($report['id']??0);
    moderationCheck($reportId>0&&$report['status']==='pending','usuário autenticado consegue enviar denúncia vinculada ao anúncio');
    moderationCheck(count(\Rodax\Services\ReportOptions::REASONS)===7,'formulário oferece exatamente sete motivos padronizados');

    ob_start();http_response_code(200);$controller->index();$denied=ob_get_clean();
    moderationCheck(http_response_code()===403&&str_contains($denied,'Acesso não autorizado'),'conta comum recebe 403 ao abrir a administração');
    ob_start();http_response_code(200);$controller->users();$usersDenied=ob_get_clean();
    moderationCheck(http_response_code()===403&&str_contains($usersDenied,'Acesso não autorizado'),'conta comum recebe 403 na gestão de usuários');

    $_SESSION=['user_id'=>$users['admin'],'user_name'=>'Moderacao admin','is_admin'=>true,'csrf'=>'moderation-token'];
    ob_start();http_response_code(200);$controller->vehicles();$pendingHtml=ob_get_clean();
    moderationCheck(str_contains($pendingHtml,'Pendente de aprovação')&&str_contains($pendingHtml,'Aprovar e publicar'),'fila de anúncios pendentes permite revisão antes da publicação');
    $_POST=['_token'=>'moderation-token','action'=>'approve','reason'=>'Revisão concluída e anúncio conferido.'];
    $controller->moderateVehicle($approvalVehicleId);$q=$db->prepare('SELECT status,moderation_pending FROM vehicles WHERE id=?');$q->execute([$approvalVehicleId]);$approved=$q->fetch();
    moderationCheck($approved['status']==='active'&&(int)$approved['moderation_pending']===0,'anúncio pendente pode ser aprovado e publicado pelo painel');

    $_POST=['_token'=>'token-incorreto','action'=>'remove_vehicle','resolution_note'=>'Violação confirmada para teste.'];
    ob_start();http_response_code(200);$controller->updateReport($reportId);ob_end_clean();
    $q=$db->prepare('SELECT status FROM vehicles WHERE id=?');$q->execute([$vehicleId]);
    moderationCheck(http_response_code()===419&&$q->fetchColumn()==='active','CSRF inválido impede remover o anúncio');

    $db->prepare("UPDATE vehicles SET status='sold',data_venda=CURDATE(),valor_venda=23000 WHERE id=?")->execute([$vehicleId]);
    $_POST=['_token'=>'moderation-token','action'=>'remove_vehicle','resolution_note'=>'Violação confirmada para teste.'];
    http_response_code(200);$controller->updateReport($reportId);
    $q=$db->prepare('SELECT status,data_venda,valor_venda FROM vehicles WHERE id=?');$q->execute([$vehicleId]);$removedVehicle=$q->fetch();$vehicleStatus=$removedVehicle['status'];
    $q=$db->prepare('SELECT status,reviewed_by FROM moderation_reports WHERE id=?');$q->execute([$reportId]);$savedReport=$q->fetch();
    moderationCheck($vehicleStatus==='deleted'&&$removedVehicle['data_venda']!==null&&(float)$removedVehicle['valor_venda']===23000.0&&$savedReport['status']==='resolved'&&(int)$savedReport['reviewed_by']===$users['admin'],'remoção resolve a denúncia e preserva os dados de venda');

    $_POST=['_token'=>'moderation-token','action'=>'block','reason'=>'Conta envolvida em denúncia confirmada.'];
    http_response_code(200);$controller->updateUserStatus($users['seller']);
    $q=$db->prepare('SELECT is_active FROM users WHERE id=?');$q->execute([$users['seller']]);$accountActive=(int)$q->fetchColumn();
    $q=$db->prepare('SELECT status FROM vehicles WHERE id=?');$q->execute([$extraVehicleId]);$extraStatus=$q->fetchColumn();
    moderationCheck($accountActive===0&&$extraStatus==='paused','bloqueio suspende a conta e pausa seus anúncios ativos');

    $_POST=['_token'=>'moderation-token','action'=>'unblock','reason'=>'Revisão finalizada sem impedimento.'];
    http_response_code(200);$controller->updateUserStatus($users['seller']);
    $q=$db->prepare('SELECT is_active FROM users WHERE id=?');$q->execute([$users['seller']]);
    $active=(int)$q->fetchColumn();$q=$db->prepare('SELECT status FROM vehicles WHERE id=?');$q->execute([$extraVehicleId]);
    moderationCheck($active===1&&$q->fetchColumn()==='paused','desbloqueio restaura login sem reativar anúncios automaticamente');

    $_POST=['_token'=>'moderation-token','action'=>'block','reason'=>'Tentativa de bloquear a própria conta.'];
    http_response_code(200);$controller->updateUserStatus($users['admin']);
    $q=$db->prepare('SELECT is_active FROM users WHERE id=?');$q->execute([$users['admin']]);
    moderationCheck((int)$q->fetchColumn()===1,'administrador não consegue bloquear a própria conta');

    $_POST=['_token'=>'moderation-token','action'=>'block','reason'=>'Tentativa de bloquear outro admin.'];
    http_response_code(200);$controller->updateUserStatus($users['other_admin']);
    $q=$db->prepare('SELECT is_active FROM users WHERE id=?');$q->execute([$users['other_admin']]);
    moderationCheck((int)$q->fetchColumn()===1,'administrador não consegue bloquear outra conta administrativa');

    $_GET=['status'=>'all'];ob_start();http_response_code(200);$controller->index();$html=ob_get_clean();
    moderationCheck(str_contains($html,'&lt;script&gt;alert(&#039;xss&#039;)&lt;/script&gt;')&&!str_contains($html,"<script>alert('xss')</script>"),'texto reportado é escapado na administração');
    $_GET=[];ob_start();http_response_code(200);$controller->users();$usersHtml=ob_get_clean();
    moderationCheck(str_contains($usersHtml,'Gestão de usuários')&&str_contains($usersHtml,'Filtrar'),'painel dedicado de usuários renderiza com filtro');
    ob_start();http_response_code(200);$controller->vehicles();$vehiclesHtml=ob_get_clean();
    moderationCheck(str_contains($vehiclesHtml,'Moderação de anúncios')&&(str_contains($vehiclesHtml,'Pausar')||str_contains($vehiclesHtml,'Aprovar e publicar')||str_contains($vehiclesHtml,'Remover')),'painel de anúncios apresenta ações de moderação');
    ob_start();http_response_code(200);$controller->audit();$auditHtml=ob_get_clean();
    moderationCheck(str_contains($auditHtml,'Histórico de auditoria')&&str_contains($auditHtml,'vehicle approved'),'painel de auditoria apresenta decisões registradas');
    $logId=(int)$db->query('SELECT id FROM admin_logs ORDER BY id DESC LIMIT 1')->fetchColumn();$immutable=false;
    try{$db->prepare('UPDATE admin_logs SET reason=? WHERE id=?')->execute(['tentativa',$logId]);}catch(PDOException){$immutable=true;}
    moderationCheck($immutable,'registro de auditoria não pode ser alterado');
    $cannotDelete=false;try{$db->prepare('DELETE FROM admin_logs WHERE id=?')->execute([$logId]);}catch(PDOException){$cannotDelete=true;}
    moderationCheck($cannotDelete,'registro de auditoria não pode ser apagado');
    $idsForAudit=array_values($users);$marksForAudit=implode(',',array_fill(0,count($idsForAudit),'?'));
    $q=$db->prepare("SELECT COUNT(*) FROM moderation_actions WHERE actor_id IN ($marksForAudit)");$q->execute($idsForAudit);$legacyFixtureCount=(int)$q->fetchColumn();
    $q=$db->prepare("SELECT COUNT(*) FROM admin_logs WHERE actor_id IN ($marksForAudit)");$q->execute($idsForAudit);$auditFixtureCount=(int)$q->fetchColumn();
    moderationCheck($legacyFixtureCount===$auditFixtureCount&&$auditFixtureCount>0,'cada ação administrativa gera histórico na tabela admin_logs');
} finally {
    if ($users) {
        $ids=array_values($users);$marks=implode(',',array_fill(0,count($ids),'?'));
        $db->exec('SET @rodax_test_allow_audit_cleanup=1');
        $db->prepare("DELETE FROM admin_logs WHERE actor_id IN ($marks) OR target_user_id IN ($marks) OR vehicle_id IN (?,?,?) OR report_id=?")
            ->execute([...$ids,...$ids,$vehicleId?:-1,$extraVehicleId?:-1,$approvalVehicleId?:-1,$reportId?:-1]);
        $db->exec('SET @rodax_test_allow_audit_cleanup=NULL');
        $db->prepare("DELETE FROM moderation_actions WHERE actor_id IN ($marks) OR target_user_id IN ($marks) OR vehicle_id=? OR report_id=?")
            ->execute([...$ids,...$ids,$vehicleId?:-1,$reportId?:-1]);
        $db->prepare("DELETE FROM moderation_reports WHERE reporter_id IN ($marks) OR vehicle_id=?")
            ->execute([...$ids,$vehicleId?:-1]);
        if($vehicleId)$db->prepare('DELETE FROM vehicles WHERE id=?')->execute([$vehicleId]);
        if($extraVehicleId)$db->prepare('DELETE FROM vehicles WHERE id=?')->execute([$extraVehicleId]);
        if($approvalVehicleId)$db->prepare('DELETE FROM vehicles WHERE id=?')->execute([$approvalVehicleId]);
        $db->prepare("DELETE FROM users WHERE id IN ($marks)")->execute($ids);
    }
    $_SESSION=$originalSession;$_POST=$originalPost;$_GET=$originalGet;ob_end_flush();
}
