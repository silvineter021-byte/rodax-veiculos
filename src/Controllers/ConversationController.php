<?php
declare(strict_types=1);
namespace Rodax\Controllers;
use Rodax\Database;

final class ConversationController {
    public function index(): void {
        $userId=$this->requireUser(); if($userId===null)return;
        $sql="SELECT c.*,v.make,v.model,v.year_model,v.price,CASE WHEN c.buyer_id=? THEN seller.full_name ELSE buyer.full_name END AS other_name,(SELECT body FROM messages m WHERE m.conversation_id=c.id ORDER BY m.id DESC LIMIT 1) AS last_body,(SELECT COUNT(*) FROM messages m WHERE m.conversation_id=c.id AND m.sender_id<>? AND m.read_at IS NULL) AS unread FROM conversations c JOIN vehicles v ON v.id=c.vehicle_id JOIN users buyer ON buyer.id=c.buyer_id JOIN users seller ON seller.id=c.seller_id WHERE c.buyer_id=? OR c.seller_id=? ORDER BY c.last_message_at DESC";
        $q=Database::connection()->prepare($sql);$q->execute([$userId,$userId,$userId,$userId]);view('conversations/index',['conversations'=>$q->fetchAll()]);
    }
    public function start(int $vehicleId): void {
        $userId=$this->requireUser(); if($userId===null)return;
        if(!$this->validCsrf()){http_response_code(419);view('errors/500');return;}
        $q=Database::connection()->prepare("SELECT id,seller_id,make,model FROM vehicles WHERE id=? AND status='active'");$q->execute([$vehicleId]);$vehicle=$q->fetch();
        if(!$vehicle||!$vehicle['seller_id']||(int)$vehicle['seller_id']===$userId){$_SESSION['flash']='Não foi possível iniciar essa conversa.';header('Location: /veiculos');return;}
        $db=Database::connection();$db->beginTransaction();
        try{$db->prepare('SELECT id FROM users WHERE id=? FOR UPDATE')->execute([$userId]);$find=$db->prepare('SELECT id FROM conversations WHERE vehicle_id=? AND buyer_id=?');$find->execute([$vehicleId,$userId]);$id=(int)$find->fetchColumn();if(!$id){if((new \Rodax\Services\ChatRateLimit($db))->reached($userId)){$db->rollBack();$_SESSION['flash']='Você enviou muitas mensagens em pouco tempo. Aguarde um minuto antes de tentar novamente.';header('Location: /veiculo/'.$vehicleId);return;}$db->prepare('INSERT INTO conversations(vehicle_id,buyer_id,seller_id) VALUES(?,?,?)')->execute([$vehicleId,$userId,$vehicle['seller_id']]);$id=(int)$db->lastInsertId();$text='Olá! Tenho interesse no veículo '.$vehicle['make'].' '.$vehicle['model'].'.';$db->prepare('INSERT INTO messages(conversation_id,sender_id,body) VALUES(?,?,?)')->execute([$id,$userId,$text]);}$db->commit();header('Location: /conversa/'.$id);}catch(\Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    }
    public function show(int $id): void {
        $userId=$this->requireUser();if($userId===null)return;$conversation=$this->conversationForUser($id,$userId);if(!$conversation){http_response_code(404);view('errors/404');return;}
        $read=Database::connection()->prepare('UPDATE messages SET read_at=NOW() WHERE conversation_id=? AND sender_id<>? AND read_at IS NULL');$read->execute([$id,$userId]);$messages=Database::connection()->prepare('SELECT m.*,u.full_name FROM messages m JOIN users u ON u.id=m.sender_id WHERE m.conversation_id=? ORDER BY m.id');$messages->execute([$id]);$rateLimited=(new \Rodax\Services\ChatRateLimit(Database::connection()))->reached($userId);view('conversations/show',['conversation'=>$conversation,'messages'=>$messages->fetchAll(),'userId'=>$userId,'rateLimited'=>$rateLimited]);
    }
    public function send(int $id): void {
        $userId=$this->requireUser();if($userId===null)return;if(!$this->validCsrf()){http_response_code(419);view('errors/500');return;}$conversation=$this->conversationForUser($id,$userId);if(!$conversation){http_response_code(404);view('errors/404');return;}$body=trim((string)($_POST['body']??''));if($body===''||mb_strlen($body)>2000){$_SESSION['flash']='A mensagem deve ter entre 1 e 2.000 caracteres.';header('Location: /conversa/'.$id);return;}if($conversation['status']!=='active'){$_SESSION['flash']='Este anúncio não está ativo e não pode receber novas mensagens.';header('Location: /conversa/'.$id);return;}$db=Database::connection();$db->beginTransaction();try{$db->prepare('SELECT id FROM users WHERE id=? FOR UPDATE')->execute([$userId]);if((new \Rodax\Services\ChatRateLimit($db))->reached($userId)){$db->rollBack();$_SESSION['flash']='Você enviou muitas mensagens em pouco tempo. Aguarde um minuto antes de tentar novamente.';header('Location: /conversa/'.$id);return;}$db->prepare('INSERT INTO messages(conversation_id,sender_id,body) VALUES(?,?,?)')->execute([$id,$userId,$body]);$db->prepare('UPDATE conversations SET last_message_at=NOW() WHERE id=?')->execute([$id]);$db->commit();header('Location: /conversa/'.$id);}catch(\Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    }
    private function conversationForUser(int $id,int $userId): array|false {$q=Database::connection()->prepare('SELECT c.*,v.make,v.model,v.year_model,v.price,v.status,CASE WHEN c.buyer_id=? THEN seller.full_name ELSE buyer.full_name END AS other_name FROM conversations c JOIN vehicles v ON v.id=c.vehicle_id JOIN users buyer ON buyer.id=c.buyer_id JOIN users seller ON seller.id=c.seller_id WHERE c.id=? AND (c.buyer_id=? OR c.seller_id=?)');$q->execute([$userId,$id,$userId,$userId]);return $q->fetch();}
    private function requireUser(): ?int {if(!empty($_SESSION['user_id']))return(int)$_SESSION['user_id'];header('Location: /entrar');return null;}
    private function validCsrf(): bool{return isset($_POST['_token'],$_SESSION['csrf'])&&hash_equals($_SESSION['csrf'],(string)$_POST['_token']);}
}
