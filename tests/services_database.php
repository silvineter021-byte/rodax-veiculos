<?php
declare(strict_types=1);
require_once __DIR__.'/isolation.php';
require_once dirname(__DIR__).'/src/bootstrap.php';

use Rodax\Database;
use Rodax\Services\ServiceOrderState;

$db=Database::connection();
if($db->query('SELECT DATABASE()')->fetchColumn()!=='rodax_test')throw new RuntimeException('Teste não está isolado no rodax_test.');
$db->beginTransaction();
try {
    $suffix=bin2hex(random_bytes(8));
    $ins=$db->prepare("INSERT INTO users(email,password_hash,account_type,full_name,is_active) VALUES(?,?,'cpf','Cliente de teste',1)");$ins->execute(['service-client-'.$suffix.'@example.invalid',password_hash('not-a-real-password',PASSWORD_DEFAULT)]);$client=(int)$db->lastInsertId();
    $ins=$db->prepare("INSERT INTO users(email,password_hash,account_type,full_name,company_name,is_active) VALUES(?,?,'cnpj','Empresa de teste','Oficina de teste',1)");$ins->execute(['service-company-'.$suffix.'@example.invalid',password_hash('not-a-real-password',PASSWORD_DEFAULT)]);$company=(int)$db->lastInsertId();
    $db->prepare("INSERT INTO company_profiles(user_id,display_name,state_code,city,opening_hours_json) VALUES(?,'Oficina de teste','RJ','Japeri','{}')")->execute([$company]);
    $db->prepare("INSERT INTO service_listings(company_id,title,description,category) VALUES(?,'Revisão de demonstração','Serviço fictício criado em teste automatizado.','Manutenção')")->execute([$company]);$service=(int)$db->lastInsertId();
    $db->prepare("INSERT INTO service_proposals(service_id,client_id,company_id,description,amount_cents,deadline_days,status) VALUES(?,?,?,'Proposta de teste',25000,3,'accepted')")->execute([$service,$client,$company]);$proposal=(int)$db->lastInsertId();
    $split=ServiceOrderState::split(25000);$db->prepare("INSERT INTO service_orders(proposal_id,service_id,client_id,company_id,total_cents,commission_rate_bps,commission_cents,company_amount_cents,status,paid_at) VALUES(?,?,?,?,?,?,?,?,'paid',NOW())")->execute([$proposal,$service,$client,$company,25000,ServiceOrderState::COMMISSION_BPS,$split['commission_cents'],$split['company_amount_cents']]);$order=(int)$db->lastInsertId();
    $db->prepare("INSERT INTO payments(order_id,idempotency_key,provider,provider_reference,method,card_type,card_brand,card_last4,installments,status,amount_cents,commission_cents,company_amount_cents,approved_at) VALUES(?,?,'simulated',?,'card','credit','visa','1111',3,'approved',?,?,?,NOW())")->execute([$order,hash('sha256','isolated-'.$suffix),'demo_'.$suffix,25000,$split['commission_cents'],$split['company_amount_cents']]);
    $db->prepare("INSERT INTO order_status_history(order_id,old_status,new_status,actor_id,note) VALUES(?,'awaiting_payment','paid',?,'teste')")->execute([$order,$client]);
    $db->prepare("INSERT INTO service_messages(order_id,sender_id,body,is_system) VALUES(?,NULL,'Pagamento demonstrativo confirmado.',1)")->execute([$order]);
    $db->prepare("INSERT INTO notifications(user_id,type,data_json) VALUES(?,'service_order_paid',?)")->execute([$company,json_encode(['order_id'=>$order],JSON_THROW_ON_ERROR)]);
    $q=$db->prepare("SELECT o.status,p.status,p.card_last4,p.card_brand,p.installments,o.commission_cents,o.company_amount_cents FROM service_orders o JOIN payments p ON p.order_id=o.id WHERE o.id=?");$q->execute([$order]);$row=$q->fetch(PDO::FETCH_NUM);
    if($row!==['paid','approved','1111','visa',3,2500,22500])throw new RuntimeException('Pagamento, comissão ou status divergente.');
    $q=$db->query("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='rodax_test' AND TABLE_NAME='payments'");$columns=$q->fetchAll(PDO::FETCH_COLUMN);foreach(['card_number','card_expiry','card_cvv','card_name'] as $sensitive)if(in_array($sensitive,$columns,true))throw new RuntimeException('Coluna sensível não permitida encontrada: '.$sensitive);
    $q=$db->prepare('SELECT COUNT(*) FROM service_messages WHERE order_id=? AND is_system=1');$q->execute([$order]);if((int)$q->fetchColumn()!==1)throw new RuntimeException('Mensagem de sistema ausente.');
    echo "services_database: OK (rodax_test; fixture revertida)\n";
} finally {if($db->inTransaction())$db->rollBack();}
