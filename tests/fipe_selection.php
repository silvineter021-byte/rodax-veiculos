<?php
declare(strict_types=1);
require_once __DIR__.'/isolation.php';
require dirname(__DIR__).'/src/Services/FipeService.php';
require dirname(__DIR__).'/src/Services/FipeRequestValidator.php';
require dirname(__DIR__).'/src/Services/FipeSelection.php';

use Rodax\Services\FipeSelection;

function fipeCheck(bool $condition,string $label): void {
    if(!$condition)throw new RuntimeException($label);
    echo "OK: $label\n";
}

$lists=static function(string $path): array {
    return match($path){
        '/marcas/v1/carros'=>[['nome'=>'Toyota','valor'=>'1']],
        '/veiculos/v1/carros/1'=>[['modelo'=>'Corolla XEi','valor'=>'2']],
        '/anos/v1/carros/1/2'=>[['nome'=>'2023 Flex','valor'=>'2023-5']],
        '/detalhes/v1/carros/1/2/2023-5'=>['marca'=>'Toyota','modelo'=>'Corolla XEi','anoModelo'=>2023,'combustivel'=>'Flex','codigoFipe'=>'002111-0','valor'=>'R$ 120.000,00','mesReferencia'=>'novembro/2026'],
        default=>[],
    };
};
$complete=(new FipeSelection($lists))->resolve('carros','1','2','2023-5');
fipeCheck($complete['make']==='Toyota'&&$complete['model']==='Corolla XEi'&&$complete['fuel_type']==='Flex','dados de veículo vêm das listas FIPE');
fipeCheck($complete['fipe_code']==='002111-0'&&$complete['fipe_price']===120000.0&&$complete['fipe_reference_month']==='novembro/2026','preço, código e mês de referência FIPE são preservados');

$offline=static function(string $path)use($lists):array{if(str_starts_with($path,'/detalhes/'))throw new RuntimeException('FIPE indisponível');return $lists($path);};
$withoutPrice=(new FipeSelection($offline))->resolve('carros','1','2','2023-5');
fipeCheck($withoutPrice['make']==='Toyota'&&$withoutPrice['year_model']===2023&&$withoutPrice['fipe_price']===null&&$withoutPrice['fipe_code']===null,'anúncio mantém identidade selecionada e pode seguir sem selo quando consulta de preço falha');

try{(new FipeSelection($lists))->resolve('carros','999','2','2023-5');throw new RuntimeException('Marca adulterada aceita');}
catch(InvalidArgumentException){fipeCheck(true,'código FIPE de marca adulterado é rejeitado');}
