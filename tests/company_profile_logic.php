<?php
declare(strict_types=1);
session_save_path(sys_get_temp_dir());
require dirname(__DIR__).'/src/bootstrap.php';
use Rodax\Controllers\CompanyProfileController;

$hours=json_encode(['mon'=>['open'=>true,'start'=>'08:00','end'=>'18:00']]);
$zone=new DateTimeZone('America/Sao_Paulo');
foreach ([['2026-11-23 08:00',true],['2026-11-23 17:59',true],['2026-11-23 18:00',false],['2026-11-22 10:00',false]] as [$date,$expected]) {
    $got=CompanyProfileController::isOpenNow($hours,new DateTimeImmutable($date,$zone));
    if($got!==$expected) throw new RuntimeException('Falhou horário de funcionamento em '.$date);
}
if(company_initials('Empresa Rodax')!=='ER') throw new RuntimeException('Falhou iniciais da empresa.');
if(company_image_url('/uploads/companies/9/abc.thumb.webp')==='/favicon.svg') throw new RuntimeException('Falhou URL válida de imagem.');
if(company_image_url('/uploads/companies/9/shell.php')!=='/favicon.svg') throw new RuntimeException('Falhou bloqueio de URL inválida.');
echo "company_profile_logic: OK\n";
