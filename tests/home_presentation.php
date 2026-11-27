<?php
declare(strict_types=1);
require_once __DIR__.'/isolation.php';
session_save_path(sys_get_temp_dir());require dirname(__DIR__).'/src/bootstrap.php';
$db=\Rodax\Database::connection();
foreach(['carros','motos','caminhoes','onibus'] as $type){
 $_GET=['category'=>$type];$_SERVER['REQUEST_URI']='/?category='.$type;ob_start();(new \Rodax\Controllers\HomeController())->index();$html=ob_get_clean();
 if(str_contains($html,'Não foi possível carregar todas'))throw new RuntimeException('Home não conseguiu consultar o banco');
 $q=$db->prepare("SELECT COUNT(*) FROM vehicles WHERE status='active' AND category=?");$q->execute([$type]);$count=(int)$q->fetchColumn();
 foreach(['Ver '.$count.' ofertas','name="category" value="'.$type.'"','id="site-drawer"','data-theme-toggle','/assets/css/home.css'] as $expected)if(!str_contains($html,$expected))throw new RuntimeException('Ausente: '.$expected);
 if(strpos($html,'rodax-theme')>strpos($html,'rel="stylesheet"'))throw new RuntimeException('Tema precisa vir antes do CSS');
 echo "OK home $type: $count anúncios ativos, tema antecipado, filtros e navegação\n";
}
$_GET=['category'=>['invalid']];ob_start();(new \Rodax\Controllers\HomeController())->index();$html=ob_get_clean();if(!str_contains($html,'name="category" value="carros"'))throw new RuntimeException('Fallback de apresentação inválido');
echo "OK parâmetro de apresentação inválido usa carros\n";
