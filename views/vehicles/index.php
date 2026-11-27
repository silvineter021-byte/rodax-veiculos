<?php
$title='Veículos à venda | RODAX';
$selected=$filters['equipment'];
$url=function(array $changes) use ($filters): string { $next=array_replace($filters,$changes);if(array_key_exists('category',$changes)&&$changes['category']!==($filters['category']??null)){unset($next['body_type'],$next['traction_axles'],$next['equipment'],$next['fipe_code']);$next['page']=1;}return '/veiculos?'.http_build_query($next); };
$labels=['fipe_code'=>'Código FIPE','q'=>'Busca','category'=>'Tipo','traction_axles'=>'Tração/eixos','state'=>'Estado','fuel'=>'Combustível','transmission'=>'Câmbio','color'=>'Cor','body_type'=>'Carroceria','single_owner'=>'Único dono','ipva_paid'=>'IPVA pago','licensed'=>'Licenciado','revisions_current'=>'Revisões em dia','owner_manual'=>'Manual do proprietário','spare_key'=>'Chave reserva','accepts_trade'=>'Aceita troca','accepts_financing'=>'Aceita financiamento','include_sold'=>'Vendidos incluídos','price_min'=>'Preço mínimo','price_max'=>'Preço máximo','year_min'=>'Ano mínimo','year_max'=>'Ano máximo','mileage_max'=>'Km máxima'];
?>
<link rel="stylesheet" href="/assets/css/search.css">
<section class="listing-page">
<div class="eyebrow dark">ENCONTRE O SEU</div><h1>Veículos à venda</h1>
<p>Combine os filtros para encontrar veículos que atendam a todas as suas escolhas.</p>
<?php if($error): ?><div class="form-error" role="alert"><?= e($error) ?></div><?php endif; ?>
<div class="chip-group" aria-label="Filtros aplicados">
<?php foreach($labels as $key=>$label): if(!isset($filters[$key]))continue; echo chip(['small'=>true,'href'=>$url([$key=>null,'page'=>1]),'label'=>in_array($key,['single_owner','ipva_paid','licensed','revisions_current','owner_manual','spare_key','accepts_trade','accepts_financing','include_sold'],true)?$label:$label.': '.$filters[$key]]); endforeach; ?>
<?php foreach($equipment as $items): foreach($items as $item): if(!in_array((int)$item['id'],$selected,true))continue; ?>
<?= chip(['small'=>true,'href'=>$url(['equipment'=>array_values(array_diff($selected,[(int)$item['id']])),'page'=>1]),'label'=>$item['name']]) ?>
<?php endforeach; endforeach; ?>
</div>
<form class="advanced-search" action="/veiculos" method="get" id="vehicle-search">
<?php if(isset($filters['fipe_code'])): ?><input type="hidden" name="fipe_code" value="<?= e($filters['fipe_code']) ?>"><?php endif; ?>
<div class="search-fields">
<label class="search-wide">Marca, modelo ou versão<input name="q" value="<?= e($filters['q']??'') ?>" placeholder="Ex.: Corolla" maxlength="150"></label>
<?php
$selects=['category'=>['Tipo',\Rodax\Services\VehicleTypeCatalog::TYPES],
'state'=>['Estado',array_combine(\Rodax\Repositories\VehicleSearch::STATES,\Rodax\Repositories\VehicleSearch::STATES)],
'fuel'=>['Combustível',array_combine(['Flex','Gasolina','Diesel','Etanol','Híbrido','Elétrico','GNV'],['Flex','Gasolina','Diesel','Etanol','Híbrido','Elétrico','GNV'])],
'transmission'=>['Câmbio',array_combine(['Manual','Automático','Automatizado','CVT','Não se aplica'],['Manual','Automático','Automatizado','CVT','Não se aplica'])],
'color'=>['Cor',array_combine(\Rodax\Services\VehicleOptions::COLORS,\Rodax\Services\VehicleOptions::COLORS)],
'body_type'=>['Carroceria',array_combine($bodies??[],$bodies??[])]];
if(empty($filters['category']))unset($selects['body_type']);
if(in_array($filters['category']??'',['caminhoes','onibus'],true))$selects['traction_axles']=['Tração/eixos',array_combine(\Rodax\Services\VehicleTypeCatalog::AXLES,\Rodax\Services\VehicleTypeCatalog::AXLES)];
foreach($selects as $key=>[$label,$options]): ?>
<label><?= e($label) ?><select name="<?= e($key) ?>"><option value="">Todos</option><?php foreach($options as $value=>$name): ?><option value="<?= e($value) ?>" <?= ($filters[$key]??'')===$value?'selected':'' ?>><?= e($name) ?></option><?php endforeach; ?></select></label>
<?php endforeach; ?>
<?php foreach(['price_min'=>'Preço mínimo (R$)','price_max'=>'Preço máximo (R$)','year_min'=>'Ano do modelo mínimo','year_max'=>'Ano do modelo máximo','mileage_max'=>'Quilometragem máxima'] as $key=>$label): ?>
<label><?= e($label) ?><input type="number" name="<?= e($key) ?>" min="<?= str_starts_with($key,'year')?'1900':'0' ?>" step="<?= str_starts_with($key,'price')?'0.01':'1' ?>" value="<?= e($filters[$key]??'') ?>"></label>
<?php endforeach; ?>
<fieldset class="search-provenance"><legend>Ficha de procedência</legend><div class="chip-group"><?php foreach(\Rodax\Services\VehicleOptions::CONDITION_FLAGS as $key=>$label): ?><?= chip(['name'=>$key,'label'=>$label,'checked'=>isset($filters[$key]),'small'=>true]) ?><?php endforeach; ?></div><?= chip(['name'=>'include_sold','label'=>'Incluir anúncios vendidos','checked'=>!empty($filters['include_sold']),'small'=>true]) ?></fieldset>
<label>Ordenar por<select name="sort"><?php foreach(\Rodax\Repositories\VehicleSearch::SORTS as $key=>$name): ?><option value="<?= e($key) ?>" <?= $filters['sort']===$key?'selected':'' ?>><?= e($name) ?></option><?php endforeach; ?></select></label>
</div>
<details class="equipment-panel" <?= empty($filters['category'])?'hidden':'open' ?>><summary>Opcionais e condições</summary>
<label class="equipment-search">Pesquisar equipamento<input type="search" data-equipment-search placeholder="Ex.: ar-condicionado"></label>
<p class="filter-help">Os números mostram os veículos que também possuem cada opção, considerando os filtros atuais.</p>
<div class="search-equipment">
<?php foreach($equipment as $category=>$items): ?>
<details data-equipment-group open><summary><?= e($category) ?></summary><div class="chip-group">
<?php foreach($items as $item): ?>
<?= chip(['name'=>'equipment[]','value'=>$item['id'],'label'=>$item['name'],'search'=>$item['name'],'count'=>$item['count'],'checked'=>in_array((int)$item['id'],$selected,true),'small'=>true]) ?>
<?php endforeach; ?></div></details>
<?php endforeach; ?>
</div><p data-equipment-empty hidden>Nenhum equipamento corresponde à pesquisa.</p>
</details>
<div class="search-actions"><a href="/veiculos">Limpar todos</a><button class="button" type="submit">Aplicar filtros →</button></div>
</form>

<?php require __DIR__.'/results.php'; ?>
</section><script src="/assets/js/search.js" defer></script>

