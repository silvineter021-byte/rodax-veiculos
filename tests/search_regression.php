<?php
declare(strict_types=1);
require_once __DIR__.'/isolation.php';
require dirname(__DIR__).'/src/bootstrap.php';
require dirname(__DIR__).'/src/Database.php';
require dirname(__DIR__).'/src/Repositories/VehicleSearch.php';
require dirname(__DIR__).'/src/Services/VehicleOptions.php';
use Rodax\Repositories\VehicleSearch;
function verify(bool $ok,string $label): void {if(!$ok)throw new RuntimeException($label);echo "OK: $label\n";}
foreach([['price_min'=>'500','price_max'=>'100'],['year_min'=>'2020','year_max'=>'2010'],['mileage_max'=>'-1'],['page'=>'0'],['price_min'=>[]],['equipment'=>[['1']]],['single_owner'=>'true'],['include_sold'=>'yes']] as $bad) {
    try {VehicleSearch::filters($bad);throw new RuntimeException('Filtro inválido aceito');}catch(InvalidArgumentException $e){verify(true,'entrada inválida rejeitada');}
}
$featureFilters=VehicleSearch::filters(['category'=>'carros','body_type'=>'SUV','single_owner'=>'1','include_sold'=>'1']);
verify($featureFilters['body_type']==='SUV'&&$featureFilters['single_owner']==='1'&&$featureFilters['include_sold']==='1','filtros de carroceria, procedência e vendidos são normalizados');
$db=\Rodax\Database::connection();$search=new VehicleSearch($db);
$tag='rodax-test-'.bin2hex(random_bytes(8));
$db->beginTransaction();
try {
    $ids=[];
    $insert=$db->prepare("INSERT INTO vehicles(make,model,year_make,year_model,mileage,price,status,color) VALUES(?,?,2019,?,?,?,?,'Preta')");
    for($i=0;$i<15;$i++){$insert->execute([$tag,'Modelo',2020+$i%3,1000+$i*100,10000+$i*1000,$i===14?'paused':'active']);$ids[]=(int)$db->lastInsertId();}
    $db->prepare("INSERT INTO vehicles(make,model,year_make,year_model,mileage,price,status,body_type,single_owner,color) VALUES(?,?,2020,2020,100,5000,'sold','SUV',1,'Preta')")->execute([$tag,'Vendido']);$soldId=(int)$db->lastInsertId();
    $db->prepare('UPDATE vehicles SET body_type=?,single_owner=1 WHERE id=?')->execute(['Hatch',$ids[0]]);
    $userInsert=$db->prepare('INSERT INTO users(email,password_hash,full_name) VALUES(?,?,?)');$userInsert->execute([$tag.'@example.invalid',password_hash('Regression123',PASSWORD_DEFAULT),'Busca teste']);$testUserId=(int)$db->lastInsertId();
    $db->prepare('INSERT INTO price_history(vehicle_id,old_price,new_price,changed_by) VALUES(?,?,?,?)')->execute([$ids[0],10000,9000,$testUserId]);
    $db->prepare('INSERT INTO equipment(category,name,slug) VALUES(?,?,?)')->execute([$tag,$tag.' A',$tag.'-a']);$a=(int)$db->lastInsertId();
    $db->prepare('INSERT INTO equipment(category,name,slug) VALUES(?,?,?)')->execute([$tag,$tag.' B',$tag.'-b']);$b=(int)$db->lastInsertId();
    foreach([[$ids[0],$a],[$ids[1],$a],[$ids[1],$b]] as $pair)$db->prepare('INSERT INTO vehicle_equipments VALUES(?,?)')->execute($pair);
    $find=fn(array $f)=>$search->search(VehicleSearch::filters(['q'=>$tag,'category'=>'carros',...$f]));
    $first=$find(['sort'=>'price_asc']);$second=$find(['sort'=>'price_asc','page'=>'2']);
    verify($first['total']===14 && count($first['vehicles'])===12 && count($second['vehicles'])===2,'paginação exclui pausados e divide os resultados');
    verify($find(['include_sold'=>'1'])['total']===15,'catálogo oculta vendidos por padrão e inclui quando solicitado');
    verify($find(['body_type'=>'Hatch','single_owner'=>'1'])['total']===1,'filtros de carroceria e procedência combinam corretamente');
    $reduced=$search->search(VehicleSearch::filters(['q'=>$tag,'page'=>'2']));$reducedRow=null;foreach($reduced['vehicles'] as $candidate)if((int)$candidate['id']===$ids[0])$reducedRow=$candidate;
    verify($reducedRow!==null&&(int)$reducedRow['price_reduced']===1,'consulta da listagem sinaliza redução de preço recente');
    verify(!array_intersect(array_column($first['vehicles'],'id'),array_column($second['vehicles'],'id')),'páginas sem duplicação');
    verify((int)$first['vehicles'][0]['id']===$ids[0],'ordenação por menor preço');
    verify((int)$find(['sort'=>'price_desc'])['vehicles'][0]['id']===$ids[13],'ordenação por maior preço');
    verify((int)$find(['sort'=>'mileage'])['vehicles'][0]['id']===$ids[0],'ordenação por quilometragem');
    verify((int)$find(['sort'=>'year'])['vehicles'][0]['year_model']===2022,'ordenação por ano');
    verify($find(['price_min'=>'10000','price_max'=>'10000','year_min'=>'2020','year_max'=>'2020','mileage_max'=>'1000'])['total']===1,'limites inclusivos combinados');
    $both=$find(['equipment'=>[(string)$a,(string)$b]]);
    verify($both['total']===1 && (int)$both['vehicles'][0]['id']===$ids[1],'todos os equipamentos exigidos simultaneamente');
    verify($find(['equipment'=>[(string)$a,(string)$a]])['total']===2,'equipamentos duplicados não alteram resultado');
    verify($find(['equipment'=>['2147483647']])['total']===0,'equipamento inexistente não amplia busca');
    verify($find(['page'=>'999'])['page']===2,'página excedente ajustada');
    $counts=[];foreach($find(['equipment'=>[(string)$a]])['equipment'] as $group)foreach($group as $item)$counts[$item['id']]=$item['count'];
    verify($counts[$a]===2 && $counts[$b]===1,'contagens respeitam filtros atuais');
} finally { $db->rollBack(); }
echo "Dados temporários revertidos.\n";
