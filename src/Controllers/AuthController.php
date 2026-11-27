<?php
declare(strict_types=1);
namespace Rodax\Controllers;
use Rodax\Database;
use PDO;
final class AuthController {
    public function registerForm(): void { if(!empty($_SESSION['user_id'])) { header('Location: /'); return; } view('auth/register',['error'=>null,'old'=>[]]); }
    public function loginForm(): void { if(!empty($_SESSION['user_id'])) { header('Location: /'); return; } view('auth/login',['error'=>null,'old'=>[]]); }
    public function register(): void {
        if(!$this->validCsrf()) { http_response_code(419); view('auth/register',['error'=>'Sua sessão expirou. Atualize a página e tente novamente.','old'=>$_POST]); return; }
        $typeRaw=(string)($_POST['account_type']??'');$type=in_array($typeRaw,['cpf','cnpj'],true)?$typeRaw:'';
        $name=trim((string)($_POST['full_name']??'')); $company=trim((string)($_POST['company_name']??'')); $email=strtolower(trim((string)($_POST['email']??'')));
        $documentInput=trim((string)($_POST['document_number']??''));
        $doc=$type==='cnpj'?\Rodax\Services\DocumentValidator::normalizeCnpj($documentInput):$documentInput;
        $phone=trim((string)($_POST['phone']??'')); $password=(string)($_POST['password']??'');
        $acceptedTerms=(string)($_POST['accept_legal']??'')==='1';
        $error=null;
        if($type==='')$error='Selecione CPF ou CNPJ.';
        elseif(($type==='cpf' && mb_strlen($name)<3)||($type==='cnpj' && ($company===''||mb_strlen($name)<3))) $error='Informe seu nome e os dados da empresa quando o perfil for CNPJ.';
        elseif(!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>190) $error='Informe um e-mail válido.';
        elseif(!$acceptedTerms)$error='Aceite os Termos de Uso e a Política de Privacidade para criar sua conta.';
        elseif($type==='cpf'&&!\Rodax\Services\DocumentValidator::isValidCpf($doc))$error='CPF inválido. Confira os 11 dígitos e os dígitos verificadores.';
        elseif($type==='cnpj'&&!\Rodax\Services\DocumentValidator::isValidCnpj($doc))$error='CNPJ inválido. Informe 14 caracteres válidos e confira os dígitos verificadores.';
        elseif($phone!==''&&!preg_match('/^\d{10,11}$/D',$phone))$error='O telefone deve conter apenas números: DDD e número, com 10 ou 11 dígitos.';
        elseif(strlen($password)<10||!preg_match('/[A-Za-z]/',$password)||!preg_match('/\d/',$password)) $error='Use uma senha com pelo menos 10 caracteres, incluindo letra e número.';
        if($error){view('auth/register',['error'=>$error,'old'=>$_POST]);return;}
        $db=Database::connection();
        $duplicate=$db->prepare('SELECT 1 FROM users WHERE email=? LIMIT 1');$duplicate->execute([$email]);
        if($duplicate->fetchColumn()){$error='Este e-mail já possui cadastro.';view('auth/register',['error'=>$error,'old'=>$_POST]);return;}
        $duplicate=$db->prepare('SELECT 1 FROM users WHERE document_number=? LIMIT 1');$duplicate->execute([$doc]);
        if($duplicate->fetchColumn()){$error=$type==='cpf'?'Este CPF já possui cadastro.':'Este CNPJ já possui cadastro.';view('auth/register',['error'=>$error,'old'=>$_POST]);return;}
        try { $acceptedAt=(new \DateTimeImmutable('now',new \DateTimeZone('America/Sao_Paulo')))->format('Y-m-d H:i:s');$st=$db->prepare('INSERT INTO users(email,password_hash,account_type,document_number,company_name,full_name,phone,terms_accepted_version,terms_accepted_at) VALUES(?,?,?,?,?,?,?,?,?)'); $st->execute([$email,password_hash($password,PASSWORD_DEFAULT),$type,$doc,$type==='cnpj'?$company:null,$name,$phone?:null,\Rodax\Services\LegalDocuments::VERSION,$acceptedAt]); session_regenerate_id(true); $_SESSION['user_id']=(int)$db->lastInsertId(); $_SESSION['user_name']=$name; header('Location: '.(!empty($_SESSION['fipe_draft'])?'/anunciar':'/')); }
        catch(\PDOException $e){
            if((string)$e->getCode()!=='23000')throw $e;
            $duplicate=$db->prepare('SELECT email,document_number FROM users WHERE email=? OR document_number=? LIMIT 1');$duplicate->execute([$email,$doc]);$existing=$duplicate->fetch();
            if($existing&&$existing['document_number']===$doc)$error=$type==='cpf'?'Este CPF já possui cadastro.':'Este CNPJ já possui cadastro.';
            else $error='Este e-mail já possui cadastro.';
            view('auth/register',['error'=>$error,'old'=>$_POST]);
        }
    }
    public function login(): void {
        if(!$this->validCsrf()) { http_response_code(419); view('auth/login',['error'=>'Sua sessão expirou. Atualize a página e tente novamente.','old'=>$_POST]); return; }
        $email=strtolower(trim((string)($_POST['email']??''))); $password=(string)($_POST['password']??''); $key=hash('sha256',$email); $db=Database::connection();
        $clean=$db->prepare('DELETE FROM login_attempts WHERE attempted_at < DATE_SUB(NOW(), INTERVAL 1 DAY)'); $clean->execute();
        $count=$db->prepare('SELECT COUNT(*) FROM login_attempts WHERE email_key=? AND attempted_at >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)'); $count->execute([$key]);
        if((int)$count->fetchColumn()>=5){http_response_code(429);view('auth/login',['error'=>'Muitas tentativas. Aguarde 15 minutos antes de tentar novamente.','old'=>['email'=>$email]]);return;}
        $q=$db->prepare('SELECT id,full_name,password_hash,is_active,is_admin FROM users WHERE email=? LIMIT 1'); $q->execute([$email]); $user=$q->fetch();
        if(!$user||!$user['is_active']||!password_verify($password,$user['password_hash'])) { $add=$db->prepare('INSERT INTO login_attempts(email_key) VALUES(?)');$add->execute([$key]);usleep(250000);view('auth/login',['error'=>'E-mail ou senha inválidos.','old'=>['email'=>$email]]);return; }
        $clear=$db->prepare('DELETE FROM login_attempts WHERE email_key=?');$clear->execute([$key]); if(password_needs_rehash($user['password_hash'],PASSWORD_DEFAULT)){$up=$db->prepare('UPDATE users SET password_hash=? WHERE id=?');$up->execute([password_hash($password,PASSWORD_DEFAULT),$user['id']]);} session_regenerate_id(true);$_SESSION['user_id']=(int)$user['id'];$_SESSION['user_name']=$user['full_name'];$_SESSION['is_admin']=(int)$user['is_admin']===1;header('Location: '.(!empty($_SESSION['fipe_draft'])?'/anunciar':'/'));
    }
    public function logout(): void { if(!$this->validCsrf()){http_response_code(419);view('errors/403');return;}if($this->validCsrf()){$_SESSION=[];if(ini_get('session.use_cookies')){$p=session_get_cookie_params();setcookie(session_name(),'',time()-42000,$p['path'],$p['domain'],$p['secure'],$p['httponly']);}session_destroy();}header('Location: /'); }
    private function validCsrf(): bool { return isset($_POST['_token'],$_SESSION['csrf'])&&hash_equals($_SESSION['csrf'],(string)$_POST['_token']); }
}
