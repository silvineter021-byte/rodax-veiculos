<?php
declare(strict_types=1);
namespace Rodax\Controllers;

use PDO;
use Rodax\Database;
use Rodax\Middleware\AdminMiddleware;
use Rodax\Services\AdminAuditLog;
use Rodax\Services\ReportOptions;

final class AdminController {
    private const PAGE_SIZE = 20;

    public function index(): void {
        if (!$this->requireAdmin()) return;
        $db = Database::connection();
        $status = (string)($_GET['status'] ?? 'pending');
        if ($status !== 'all' && !isset(ReportOptions::STATUSES[$status])) $status = 'pending';
        $page = max(1, (int)($_GET['page'] ?? 1));

        $counts = array_fill_keys(array_keys(ReportOptions::STATUSES), 0);
        $summaryQuery=$db->prepare('SELECT status,COUNT(*) total FROM moderation_reports GROUP BY status');$summaryQuery->execute();
        foreach ($summaryQuery->fetchAll() as $row) {
            $counts[$row['status']] = (int)$row['total'];
        }
        $where = $status === 'all' ? '' : ' WHERE r.status=?';
        $count = $db->prepare('SELECT COUNT(*) FROM moderation_reports r'.$where);
        $count->execute($status === 'all' ? [] : [$status]);
        $total = (int)$count->fetchColumn();
        $pages = max(1, (int)ceil($total / self::PAGE_SIZE));
        $page = min($page, $pages);
        $offset = ($page - 1) * self::PAGE_SIZE;
        $sql = "SELECT r.id,r.vehicle_id,r.reporter_id,r.reason,r.details,r.status,r.resolution_note,r.created_at,r.updated_at,
                       reporter.full_name reporter_name,reporter.email reporter_email,
                       v.make,v.model,v.year_model,v.status vehicle_status,v.seller_id,
                       seller.full_name seller_name,seller.email seller_email,seller.is_active seller_active,seller.is_admin seller_admin
                FROM moderation_reports r
                LEFT JOIN users reporter ON reporter.id=r.reporter_id
                LEFT JOIN vehicles v ON v.id=r.vehicle_id
                LEFT JOIN users seller ON seller.id=v.seller_id".$where." ORDER BY FIELD(r.status,'pending','reviewing','resolved','dismissed'),r.created_at DESC LIMIT ? OFFSET ?";
        $query = $db->prepare($sql);
        $bind = 1;
        if ($status !== 'all') $query->bindValue($bind++, $status, PDO::PARAM_STR);
        $query->bindValue($bind++, self::PAGE_SIZE, PDO::PARAM_INT);
        $query->bindValue($bind, $offset, PDO::PARAM_INT);
        $query->execute();
        $stats=$db->query("SELECT
            (SELECT COUNT(*) FROM users) users_total,
            (SELECT COUNT(*) FROM users WHERE is_active=1) users_active,
            (SELECT COUNT(*) FROM vehicles WHERE status='active') vehicles_active,
            (SELECT COUNT(*) FROM vehicles WHERE moderation_pending=1) vehicles_pending,
            (SELECT COUNT(*) FROM vehicles WHERE status IN ('sold','deleted') AND data_venda>=DATE_FORMAT(CURDATE(),'%Y-%m-01') AND data_venda<DATE_ADD(DATE_FORMAT(CURDATE(),'%Y-%m-01'),INTERVAL 1 MONTH)) sales_month_count,
            (SELECT COALESCE(SUM(valor_venda),0) FROM vehicles WHERE status IN ('sold','deleted') AND data_venda>=DATE_FORMAT(CURDATE(),'%Y-%m-01') AND data_venda<DATE_ADD(DATE_FORMAT(CURDATE(),'%Y-%m-01'),INTERVAL 1 MONTH)) sales_month_total,
            (SELECT COUNT(*) FROM moderation_reports WHERE status='pending') reports_pending")->fetch();
        view('admin/index', [
            'reports' => $query->fetchAll(), 'status' => $status, 'counts' => $counts,
            'page' => $page, 'pages' => $pages, 'total' => $total,
            'statuses' => ReportOptions::STATUSES, 'reasons' => ReportOptions::REASONS, 'stats'=>$stats,
        ]);
    }

    public function users(): void {
        if (!$this->requireAdmin()) return;
        $db=Database::connection();$status=(string)($_GET['status']??'all');if(!in_array($status,['all','active','blocked'],true))$status='all';
        $search=mb_substr(trim((string)($_GET['q']??'')),0,120);$where=[];$params=[];
        if($status==='active')$where[]='is_active=1';elseif($status==='blocked')$where[]='is_active=0';
        if($search!==''){$where[]='(full_name LIKE ? OR company_name LIKE ? OR email LIKE ?)';$like='%'.$search.'%';array_push($params,$like,$like,$like);}
        $sqlWhere=$where?' WHERE '.implode(' AND ',$where):'';$count=$db->prepare('SELECT COUNT(*) FROM users'.$sqlWhere);$count->execute($params);$total=(int)$count->fetchColumn();
        $page=max(1,(int)($_GET['page']??1));$pages=max(1,(int)ceil($total/self::PAGE_SIZE));$page=min($page,$pages);$offset=($page-1)*self::PAGE_SIZE;
        $query=$db->prepare('SELECT id,full_name,company_name,email,account_type,is_active,is_admin,created_at FROM users'.$sqlWhere.' ORDER BY id DESC LIMIT ? OFFSET ?');
        foreach($params as $i=>$value)$query->bindValue($i+1,$value,PDO::PARAM_STR);$query->bindValue(count($params)+1,self::PAGE_SIZE,PDO::PARAM_INT);$query->bindValue(count($params)+2,$offset,PDO::PARAM_INT);$query->execute();
        view('admin/users',['users'=>$query->fetchAll(),'status'=>$status,'q'=>$search,'page'=>$page,'pages'=>$pages,'total'=>$total]);
    }

    public function vehicles(): void {
        if (!$this->requireAdmin()) return;
        $db=Database::connection();$status=(string)($_GET['status']??'all');$allowed=['all','pending','active','paused','sold','deleted'];if(!in_array($status,$allowed,true))$status='all';
        $search=mb_substr(trim((string)($_GET['q']??'')),0,120);$where=[];$params=[];if($status==='pending')$where[]='v.moderation_pending=1';elseif($status!=='all'){$where[]='v.status=?';$params[]=$status;}
        if($search!==''){$where[]='(v.make LIKE ? OR v.model LIKE ? OR u.full_name LIKE ? OR u.company_name LIKE ?)';$like='%'.$search.'%';array_push($params,$like,$like,$like,$like);}
        $sqlWhere=$where?' WHERE '.implode(' AND ',$where):'';$count=$db->prepare('SELECT COUNT(*) FROM vehicles v LEFT JOIN users u ON u.id=v.seller_id'.$sqlWhere);$count->execute($params);$total=(int)$count->fetchColumn();
        $page=max(1,(int)($_GET['page']??1));$pages=max(1,(int)ceil($total/self::PAGE_SIZE));$page=min($page,$pages);$offset=($page-1)*self::PAGE_SIZE;
        $query=$db->prepare("SELECT v.id,v.seller_id,v.category,v.make,v.model,v.year_model,v.price,v.status,v.moderation_pending,v.description,v.data_venda,v.valor_venda,v.created_at,u.full_name seller_name,u.company_name,(SELECT p.path FROM vehicle_photos p WHERE p.vehicle_id=v.id ORDER BY p.is_primary DESC,p.position,p.id LIMIT 1) cover FROM vehicles v LEFT JOIN users u ON u.id=v.seller_id".$sqlWhere.' ORDER BY v.moderation_pending DESC,v.created_at DESC,v.id DESC LIMIT ? OFFSET ?');
        foreach($params as $i=>$value)$query->bindValue($i+1,$value,PDO::PARAM_STR);$query->bindValue(count($params)+1,self::PAGE_SIZE,PDO::PARAM_INT);$query->bindValue(count($params)+2,$offset,PDO::PARAM_INT);$query->execute();
        view('admin/vehicles',['vehicles'=>$query->fetchAll(),'status'=>$status,'q'=>$search,'page'=>$page,'pages'=>$pages,'total'=>$total]);
    }

    public function audit(): void {
        if (!$this->requireAdmin()) return;
        $db=Database::connection();$page=max(1,(int)($_GET['page']??1));$count=(int)$db->query('SELECT COUNT(*) FROM admin_logs')->fetchColumn();$pages=max(1,(int)ceil($count/self::PAGE_SIZE));$page=min($page,$pages);$offset=($page-1)*self::PAGE_SIZE;
        $query=$db->prepare('SELECT l.*,actor.full_name actor_name FROM admin_logs l LEFT JOIN users actor ON actor.id=l.actor_id ORDER BY l.created_at DESC,l.id DESC LIMIT ? OFFSET ?');$query->bindValue(1,self::PAGE_SIZE,PDO::PARAM_INT);$query->bindValue(2,$offset,PDO::PARAM_INT);$query->execute();
        view('admin/audit',['logs'=>$query->fetchAll(),'page'=>$page,'pages'=>$pages,'total'=>$count]);
    }

    public function moderateVehicle(int $vehicleId): void {
        if (!$this->requireAdmin()) return;
        if (!$this->validCsrf()) { http_response_code(419); view('errors/500'); return; }
        $action=$this->postString('action');$reason=$this->postString('reason');
        if(!in_array($action,['approve','pause','remove'],true)||mb_strlen($reason)<5||mb_strlen($reason)>1000){$_SESSION['flash']='Escolha uma ação válida e informe o motivo com pelo menos 5 caracteres.';header('Location: /admin/anuncios',true,303);return;}
        $db=Database::connection();$adminId=(int)$_SESSION['user_id'];$db->beginTransaction();
        try{$q=$db->prepare('SELECT status,seller_id,moderation_pending FROM vehicles WHERE id=? FOR UPDATE');$q->execute([$vehicleId]);$vehicle=$q->fetch();if(!$vehicle){$db->rollBack();http_response_code(404);view('errors/404');return;}
            $transitions=['approve'=>['paused','active'],'pause'=>['active','paused'],'remove'=>['active','deleted']];[$expected,$next]=$transitions[$action];
            if($action==='remove'){$eligible=!in_array($vehicle['status'],['deleted'],true);}elseif($action==='approve'){$eligible=$vehicle['status']==='paused'&&(int)$vehicle['moderation_pending']===1;}else{$eligible=$vehicle['status']===$expected;}
            if(!$eligible){$db->rollBack();$_SESSION['flash']='O anúncio não está em um status compatível com essa ação.';header('Location: /admin/anuncios',true,303);return;}
            $db->prepare('UPDATE vehicles SET status=?,moderation_pending=0 WHERE id=?')->execute([$next,$vehicleId]);$event=['approve'=>'vehicle_approved','pause'=>'vehicle_paused','remove'=>'vehicle_removed'][$action];
            AdminAuditLog::record($db,$adminId,$vehicle['seller_id']===null?null:(int)$vehicle['seller_id'],$vehicleId,null,$event,$reason);$db->commit();$_SESSION['flash']=['approve'=>'Anúncio aprovado e publicado.','pause'=>'Anúncio pausado pela moderação.','remove'=>'Anúncio removido pela moderação.'][$action];
        }catch(\Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
        header('Location: /admin/anuncios',true,303);
    }

    public function submitReport(int $vehicleId): void {
        $userId = $this->requireUser();
        if ($userId === null) return;
        if (!$this->validCsrf()) { http_response_code(419); view('errors/500'); return; }

        $reason = $this->postString('reason');
        $details = $this->postString('details');
        if (!isset(ReportOptions::REASONS[$reason]) || mb_strlen($details) < 10 || mb_strlen($details) > 2000) {
            $_SESSION['flash'] = 'Escolha um motivo e descreva o problema com pelo menos 10 caracteres.';
            header('Location: /veiculo/'.$vehicleId, true, 303);
            return;
        }

        $db = Database::connection();
        $vehicle = $db->prepare("SELECT seller_id FROM vehicles WHERE id=? AND status IN ('active','sold')");
        $vehicle->execute([$vehicleId]);
        $sellerId = $vehicle->fetchColumn();
        if ($sellerId === false) { http_response_code(404); view('errors/404'); return; }
        if ((int)$sellerId === $userId) {
            $_SESSION['flash'] = 'Você não pode denunciar seu próprio anúncio.';
            header('Location: /veiculo/'.$vehicleId, true, 303);
            return;
        }
        if ((new \Rodax\Services\ActionRateLimit($db))->reached('report',$userId)) {
            $_SESSION['flash'] = 'Você atingiu o limite de denúncias por hoje. Tente novamente amanhã.';
            header('Location: /veiculo/'.$vehicleId, true, 303);
            return;
        }

        $insert = $db->prepare("INSERT INTO moderation_reports(vehicle_id,reporter_id,reason,details) VALUES(?,?,?,?)");
        $insert->execute([$vehicleId, $userId, $reason, $details]);
        $_SESSION['flash'] = 'Denúncia enviada. A equipe de moderação vai analisá-la.';
        header('Location: /veiculo/'.$vehicleId, true, 303);
    }

    public function updateReport(int $reportId): void {
        if (!$this->requireAdmin()) return;
        if (!$this->validCsrf()) { http_response_code(419); view('errors/500'); return; }
        $action = $this->postString('action');
        $note = $this->postString('resolution_note');
        $allowed = ['reviewing','resolved','dismissed','approve_vehicle','remove_vehicle'];
        if (!in_array($action, $allowed, true) || mb_strlen($note) > 1000 || ($action === 'remove_vehicle' && mb_strlen($note) < 5)) {
            $_SESSION['flash'] = 'Ação inválida. Para remover um anúncio, informe o motivo da decisão.';
            header('Location: /admin', true, 303);
            return;
        }

        $db = Database::connection();
        $adminId = (int)$_SESSION['user_id'];
        $db->beginTransaction();
        try {
            $get = $db->prepare('SELECT id,vehicle_id,status FROM moderation_reports WHERE id=? FOR UPDATE');
            $get->execute([$reportId]);
            $report = $get->fetch();
            if (!$report) { $db->rollBack(); http_response_code(404); view('errors/404'); return; }
            if (in_array($action,['approve_vehicle','remove_vehicle'],true) && $report['vehicle_id'] === null) {
                $db->rollBack();
                $_SESSION['flash'] = 'Esta denúncia não está vinculada a um anúncio disponível para moderação.';
                header('Location: /admin', true, 303);
                return;
            }

            $status = in_array($action,['remove_vehicle','approve_vehicle'],true) ? 'resolved' : $action;
            $vehicleId = $report['vehicle_id'] === null ? null : (int)$report['vehicle_id'];
            $sellerId = null;
            if (in_array($action,['remove_vehicle','approve_vehicle'],true) && $vehicleId !== null) {
                $getSeller = $db->prepare('SELECT seller_id,status FROM vehicles WHERE id=? FOR UPDATE');
                $getSeller->execute([$vehicleId]);
                $vehicle=$getSeller->fetch();
                if(!$vehicle){$db->rollBack();$_SESSION['flash']='O anúncio não está mais disponível.';header('Location: /admin',true,303);return;}
                $sellerId=$vehicle['seller_id']===null?null:(int)$vehicle['seller_id'];
                if($action==='remove_vehicle'){
                    if($vehicle['status']==='deleted'){$db->rollBack();$_SESSION['flash']='O anúncio já está removido.';header('Location: /admin',true,303);return;}
                    $db->prepare("UPDATE vehicles SET status='deleted',moderation_pending=0 WHERE id=?")->execute([$vehicleId]);
                    if ($note === '') $note = 'Anúncio removido após análise da denúncia.';
                } elseif(!in_array($vehicle['status'],['active','paused'],true)) {
                    $db->rollBack();$_SESSION['flash']='Anúncio vendido ou removido não pode ser aprovado para publicação.';header('Location: /admin',true,303);return;
                } elseif($vehicle['status']==='paused') {
                    $db->prepare("UPDATE vehicles SET status='active',moderation_pending=0 WHERE id=? AND status='paused'")->execute([$vehicleId]);
                }
            }

            $db->prepare('UPDATE moderation_reports SET status=?,resolution_note=?,reviewed_by=? WHERE id=?')
                ->execute([$status, $note !== '' ? $note : null, $adminId, $reportId]);
            $logAction = match($action){'remove_vehicle'=>'vehicle_removed','approve_vehicle'=>'vehicle_approved',default=>'report_'.$status};
            AdminAuditLog::record($db,$adminId,$sellerId,$vehicleId,$reportId,$logAction,$note!==''?$note:'Atualização do status da denúncia.');
            $db->commit();
            $_SESSION['flash'] = $action === 'remove_vehicle' ? 'Anúncio removido e decisão registrada.' : ($action==='approve_vehicle'?'Anúncio aprovado e denúncia resolvida.':'Denúncia atualizada.');
        } catch (\Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            throw $e;
        }
        header('Location: /admin', true, 303);
    }

    public function updateUserStatus(int $userId): void {
        if (!$this->requireAdmin()) return;
        if (!$this->validCsrf()) { http_response_code(419); view('errors/500'); return; }
        $action = $this->postString('action');
        $reason = $this->postString('reason');
        if (!in_array($action, ['block','unblock'], true) || mb_strlen($reason) < 5 || mb_strlen($reason) > 1000) {
            $_SESSION['flash'] = 'Informe uma ação válida e o motivo com pelo menos 5 caracteres.';
            header('Location: /admin', true, 303);
            return;
        }
        $adminId = (int)$_SESSION['user_id'];
        if ($userId === $adminId) {
            $_SESSION['flash'] = 'Não é permitido bloquear a própria conta administrativa.';
            header('Location: /admin', true, 303);
            return;
        }

        $db = Database::connection();
        $db->beginTransaction();
        try {
            $target = $db->prepare('SELECT is_admin,is_active FROM users WHERE id=? FOR UPDATE');
            $target->execute([$userId]);
            $account = $target->fetch();
            if (!$account) { $db->rollBack(); http_response_code(404); view('errors/404'); return; }
            if ((int)$account['is_admin'] === 1) {
                $db->rollBack();
                $_SESSION['flash'] = 'A conta de outro administrador não pode ser bloqueada por este painel.';
                header('Location: /admin', true, 303);
                return;
            }
            $active = $action === 'unblock' ? 1 : 0;
            $db->prepare('UPDATE users SET is_active=? WHERE id=?')->execute([$active, $userId]);
            $pausedAds = 0;
            if ($action === 'block') {
                $pause = $db->prepare("UPDATE vehicles SET status='paused',data_venda=NULL,valor_venda=NULL WHERE seller_id=? AND status='active'");
                $pause->execute([$userId]);
                $pausedAds = $pause->rowCount();
            }
            AdminAuditLog::record($db,$adminId,$userId,null,null,$action==='block'?'account_blocked':'account_unblocked',$reason);
            $db->commit();
            $_SESSION['flash'] = $action === 'block'
                ? 'Conta bloqueada; '.$pausedAds.' anúncio(s) ativo(s) foram pausados. A sessão será encerrada na próxima requisição.'
                : 'Conta desbloqueada. Os anúncios pausados precisam ser reativados manualmente.';
        } catch (\Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            throw $e;
        }
        header('Location: /admin', true, 303);
    }

    private function requireAdmin(): bool {
        return (new AdminMiddleware())->handle();
    }

    private function requireUser(): ?int {
        if (empty($_SESSION['user_id'])) { header('Location: /entrar', true, 302); return null; }
        return (int)$_SESSION['user_id'];
    }

    private function validCsrf(): bool {
        return isset($_POST['_token'], $_SESSION['csrf']) && hash_equals((string)$_SESSION['csrf'], (string)$_POST['_token']);
    }

    private function postString(string $key): string {
        $value = $_POST[$key] ?? '';
        return is_scalar($value) ? trim((string)$value) : '';
    }
}
