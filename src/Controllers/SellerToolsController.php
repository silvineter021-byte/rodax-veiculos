<?php
declare(strict_types=1);
namespace Rodax\Controllers;

use Rodax\Database;
use Rodax\Services\SellerReport;

final class SellerToolsController {
    private function user(): ?int {if(!empty($_SESSION['user_id']))return (int)$_SESSION['user_id'];header('Location: /entrar',true,302);return null;}
    public function report(bool $csv): void {
        $user=$this->user();if($user===null)return;
        try{$data=(new SellerReport(Database::connection()))->data($user,$_GET);}catch(\InvalidArgumentException $e){http_response_code(422);echo \e($e->getMessage());return;}
        if($csv){header('Content-Type: text/csv; charset=utf-8');header('Content-Disposition: attachment; filename="rodax-relatorio-'.date('Ymd').'.csv"');header('Cache-Control: no-store');echo SellerReport::csv($data);return;}
        view('seller/report',$data);
    }
    public function sheet(int $id): void {
        $user=$this->user();if($user===null)return;
        $q=Database::connection()->prepare("SELECT id,make,model,year_model,price,city,state_code,status FROM vehicles WHERE id=? AND seller_id=? AND status='active'");$q->execute([$id,$user]);$vehicle=$q->fetch();
        if(!$vehicle){http_response_code(404);view('errors/404');return;}
        $base=rtrim((string)\config('APP_URL','http://127.0.0.1:8000'),'/');
        if(!preg_match('~^https?://[^/]+$~i',$base)){http_response_code(500);echo 'Configure APP_URL no .env.';return;}
        $url=$base.'/veiculo/'.$id.'?origem=qr';$host=(string)parse_url($base,PHP_URL_HOST);
        view('seller/sheet',['vehicle'=>$vehicle,'qrUrl'=>$url,'localUrl'=>in_array(strtolower($host),['localhost','127.0.0.1'],true)]);
    }
}
