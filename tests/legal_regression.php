<?php
declare(strict_types=1);
require_once __DIR__.'/isolation.php';
session_save_path(sys_get_temp_dir());require dirname(__DIR__).'/src/bootstrap.php';
ob_start();
use Rodax\Controllers\AuthController;
use Rodax\Database;
use Rodax\Services\DocumentValidator;
use Rodax\Services\LegalDocuments;
function legalCheck(bool $ok,string $label): void {if(!$ok)throw new RuntimeException($label);echo "OK: $label\n";}
function newCpf(): string {
    do{$base=str_pad((string)random_int(0,999999999),9,'0',STR_PAD_LEFT);$sum=0;for($i=0;$i<9;$i++)$sum+=(int)$base[$i]*(10-$i);$first=($sum%11)<2?0:11-($sum%11);$sum=0;$digits=$base.$first;for($i=0;$i<10;$i++)$sum+=(int)$digits[$i]*(11-$i);$second=($sum%11)<2?0:11-($sum%11);$cpf=$digits.$second;}while(!DocumentValidator::isValidCpf($cpf));return $cpf;
}
$marker=bin2hex(random_bytes(8));$cpf=newCpf();$email='legal-'.$marker.'@example.invalid';$original=$_SESSION;$_SESSION=['csrf'=>'legal-test-token'];$controller=new AuthController();$userId=0;
$base=['_token'=>'legal-test-token','account_type'=>'cpf','full_name'=>'Usuário Teste','document_number'=>$cpf,'email'=>$email,'phone'=>'','password'=>'RodaxTeste123'];
try{
    $_POST=$base;ob_start();$controller->register();$html=ob_get_clean();legalCheck(str_contains($html,'Aceite os Termos de Uso')&&empty($_SESSION['user_id']),'cadastro sem aceite é rejeitado antes de gravar conta');
    $_POST=$base+['accept_legal'=>'1'];$controller->register();$userId=(int)($_SESSION['user_id']??0);$q=Database::connection()->prepare('SELECT terms_accepted_version,terms_accepted_at FROM users WHERE id=?');$q->execute([$userId]);$saved=$q->fetch();
    legalCheck($userId>0&&$saved['terms_accepted_version']===LegalDocuments::VERSION&&!empty($saved['terms_accepted_at']),'cadastro grava versão e data/hora de aceite legal');
}finally{if(!empty($userId))Database::connection()->prepare('DELETE FROM users WHERE id=?')->execute([$userId]);$_SESSION=$original;$_POST=[];ob_end_flush();}
