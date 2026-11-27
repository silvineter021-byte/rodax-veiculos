<?php
declare(strict_types=1);
require_once __DIR__.'/isolation.php';
require dirname(__DIR__).'/src/bootstrap.php';
require dirname(__DIR__).'/src/Controllers/VehicleController.php';
require dirname(__DIR__).'/src/Services/FipeReference.php';
require dirname(__DIR__).'/src/Services/VehicleOptions.php';
require dirname(__DIR__).'/src/Repositories/VehicleSearch.php';

function check(bool $condition,string $label): void {
    if(!$condition) throw new RuntimeException($label);
    echo "OK: $label\n";
}
$controller=new \Rodax\Controllers\VehicleController();
$parse=new ReflectionMethod($controller,'vehicleData');
$validate=new ReflectionMethod($controller,'validate');
$asFipeSelected=static function(array $input) use($parse,$controller): array {
    return array_replace($parse->invoke($controller,$input),['make'=>'Fiat','model'=>'Palio','fuel_type'=>'Flex']);
};
$base=['category'=>'carros','make'=>'Fiat','model'=>'Palio','year_make'=>'2010','year_model'=>'2011','mileage'=>'0','price'=>'20000','fuel_type'=>'Flex','transmission'=>'Manual','color'=>'Prata','city'=>'São Paulo','state_code'=>'SP'];
foreach(['0','12345','4294967295'] as $km) {
    $data=$asFipeSelected(array_replace($base,['mileage'=>$km]));
    check($validate->invoke($controller,$data)===null,'quilometragem válida '.$km);
}
foreach(['','-100','12abc','1.5','10.000','4294967296',[]] as $km) {
    $data=$asFipeSelected(array_replace($base,['mileage'=>$km]));
    check($validate->invoke($controller,$data)!==null,'quilometragem inválida rejeitada');
}
foreach([
    ['color'=>'Ciano'],['body_type'=>'Sedan livre'],['year_make'=>'201'],['year_model'=>'202'],['year_make'=>'2020','year_model'=>'2022'],
    ['price'=>'12abc'],['cep'=>'1234567'],['license_plate'=>'ABC-1234'],['license_plate'=>'ABC12345']
] as $invalid) {
    $data=$asFipeSelected(array_replace($base,$invalid));
    check($validate->invoke($controller,$data)!==null,'cor ou campo numérico/placa inválido rejeitado no servidor');
}
$data=$asFipeSelected(array_replace($base,['cep'=>'01310930','license_plate'=>'abc1d23']));
$data['license_plate']='ABC1D23';
check($validate->invoke($controller,$data)===null,'CEP de oito dígitos e placa Mercosul válidos aceitos');
$featureData=$parse->invoke($controller,array_replace($base,['body_type'=>'SUV','doors'=>'4','license_plate'=>'ABC1D23','plate_final_digit'=>'0','single_owner'=>'1','accepts_trade'=>'1']));
$featureData=array_replace($featureData,['make'=>'Fiat','model'=>'Palio','fuel_type'=>'Flex']);
check($featureData['plate_final_digit']===3&&$validate->invoke($controller,$featureData)===null,'final da placa Mercosul é derivado no servidor e ficha válida é aceita');
$legacyPlate=$parse->invoke($controller,array_replace($base,['license_plate'=>'ABC1234','plate_final_digit'=>'0']));
check($legacyPlate['plate_final_digit']===4,'final da placa antiga é derivado no servidor');
$badFlag=$parse->invoke($controller,array_replace($base,['accepts_trade'=>'yes']));
$badFlag=array_replace($badFlag,['make'=>'Fiat','model'=>'Palio','fuel_type'=>'Flex']);
check($validate->invoke($controller,$badFlag)!==null,'valor adulterado de checkbox de procedência é rejeitado');
check(\Rodax\Services\VehicleOptions::fipeLabel(949.99,1000.0)==='Abaixo da FIPE','selo abaixo usa limite de 5%');
check(\Rodax\Services\VehicleOptions::fipeLabel(950.0,1000.0)==='Na média da FIPE','limite inferior de 5% fica na média');
check(\Rodax\Services\VehicleOptions::fipeLabel(1050.0,1000.0)==='Na média da FIPE','limite superior de 5% fica na média');
check(\Rodax\Services\VehicleOptions::fipeLabel(1050.01,1000.0)==='Acima da FIPE','selo acima usa limite de 5%');
$row=['codigoFipe'=>'001004-9','anoModelo'=>2011,'combustivel'=>'Gasolina','valor'=>'R$ 20.000,00'];
$rows=[array_replace($row,['anoModelo'=>2010,'valor'=>'R$ 10.000,00']),array_replace($row,['combustivel'=>'Álcool','valor'=>'R$ 15.000,00']),$row];
check(\Rodax\Services\FipeReference::price($rows,'001004-9',2011,'Gasolina')===20000.0,'FIPE seleciona ano e combustível, não a primeira linha');
check(\Rodax\Services\FipeReference::price($rows,'001004-9',2011,'Etanol')===15000.0,'FIPE reconhece álcool como etanol');
check(\Rodax\Services\FipeReference::price($rows,'001004-9',2011,'Flex')===null,'FIPE não confunde flex com gasolina');
check(\Rodax\Services\FipeReference::price($rows,'999999-9',2011,'Gasolina')===null,'FIPE rejeita código incompatível');
check(\Rodax\Services\FipeReference::price([$row,$row],'001004-9',2011,'Gasolina')===null,'FIPE rejeita referência ambígua');
