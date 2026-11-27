<?php
declare(strict_types=1);
namespace Rodax\Controllers;
use Rodax\Database;
use Rodax\Repositories\VehicleSearch;
final class DiscoveryController {
 public const TABS=['below_fipe'=>'Abaixo da FIPE','reduced'=>'Preço reduzido','recent'=>'Recém-anunciados','views'=>'Mais visualizados'];
 public function fipe(): void {view('discovery/fipe');}
 public function offers(): void {
  $tab=$_GET['tab']??'below_fipe';
  try {
   if(!is_string($tab)||!isset(self::TABS[$tab]))throw new \InvalidArgumentException('Selecione uma aba válida.');
   $filters=VehicleSearch::filters(array_intersect_key($_GET,array_flip(['category','page'])));
   $data=(new VehicleSearch(Database::connection()))->search($filters,$tab);
  }catch(\InvalidArgumentException $e){http_response_code(422);$tab='below_fipe';$data=['vehicles'=>[],'total'=>0,'page'=>1,'pages'=>1,'filters'=>[],'error'=>$e->getMessage()];}
  view('discovery/offers',array_merge($data,['tab'=>$tab,'tabs'=>self::TABS]));
 }
}
