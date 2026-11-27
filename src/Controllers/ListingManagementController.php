<?php
declare(strict_types=1);
namespace Rodax\Controllers;
use Rodax\Database;
use Rodax\Services\ListingManagement;
final class ListingManagementController {
    public function handle(int $id,string $action):void{
        $user=(int)($_SESSION['user_id']??0);
        if(!$user){header('Location: /entrar');return;}
        $service=new ListingManagement(Database::connection());
        try{
            if($action==='fotos'){
                $service->changePhoto($id,$user,(int)($_POST['foto']??0),is_string($_POST['acao']??null)?$_POST['acao']:'',(int)($_POST['destino']??0));
                $_SESSION['flash']='Galeria atualizada.';$back="/veiculo/$id/editar#gerenciar-fotos";
            }else{
                if(!$service->archive($id,$user,$action==='restaurar'))throw new \DomainException('Anúncio indisponível.',404);
                $_SESSION['flash']=$action==='restaurar'?'Anúncio restaurado.':'Anúncio excluído. Você pode restaurá-lo por 30 dias.';$back='/painel';
            }
        }catch(\DomainException $e){
            if($e->getCode()===404){http_response_code(404);view('errors/404');return;}
            $_SESSION['flash']=$e->getMessage();$back="/veiculo/$id/editar#gerenciar-fotos";
        }
        header('Location: '.$back,true,303);
    }
}
