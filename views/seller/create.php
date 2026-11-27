<?php
$editing=isset($editId);$title=($editing?'Editar anúncio':'Anunciar veículo').' | RODAX';
$value=static fn($key)=>e($old[$key]??'');
$catalog=new \Rodax\Services\VehicleTypeCatalog(\Rodax\Database::connection());$typeData=[];foreach(\Rodax\Services\VehicleTypeCatalog::TYPES as $key=>$label)$typeData[$key]=['bodies'=>$catalog->bodies($key),'equipment'=>$catalog->equipment($key)];
$equipment=[];foreach($typeData[$old['category']??'']['equipment']??[] as $item)$equipment[$item['category']][]=$item;
$priceValue=$old['price']??'';
if(!isset($_POST['_token'])&&$priceValue!=='')$priceValue=number_format((float)$priceValue,2,',','.');
$oldFipe=[
  'category'=>$old['category']??'','make'=>$old['make']??'','model'=>$old['model']??'',
  'year_model'=>$old['year_model']??'','fuel_type'=>$old['fuel_type']??'','fipe_code'=>$old['fipe_code']??'',
];
?>
<section class="seller-page">
  <link rel="stylesheet" href="/assets/css/vehicle-types.css">
  <a class="back-link" href="/painel">← Voltar ao painel</a>
  <?php if($editing && ($old['status']??'')==='active'): ?><p><a href="/veiculo/<?= (int)$editId ?>/folha">QR Code / Folha para imprimir</a></p><?php endif; ?>
  <?php if($editing && isset($quality)): ?><section class="quality-card"><h2>Qualidade do anúncio: <?= e($quality['label']) ?> (<?= (int)$quality['score'] ?>/100)</h2><progress max="100" value="<?= (int)$quality['score'] ?>"><?= (int)$quality['score'] ?>%</progress><?php if($quality['tips']): ?><ul><?php foreach(array_slice($quality['tips'],0,3) as $tip): ?><li><?= e($tip) ?></li><?php endforeach; ?></ul><?php endif; ?></section><?php endif; ?>
  <div class="seller-heading"><div><div class="eyebrow dark"><?= $editing?'EDITAR ANÚNCIO':'NOVO ANÚNCIO' ?></div><h1><?= $editing?'Atualize seu anúncio':'Conte sobre seu veículo' ?></h1><p>Selecione veículo e ano na FIPE; informe os demais dados do anúncio.</p></div></div>
  <form id="vehicle-publish-form" class="publish-form" method="post" action="<?= $editing?'/veiculo/'.(int)$editId.'/editar':'/anunciar' ?>" enctype="multipart/form-data"
    data-current-fipe="<?= e(json_encode($oldFipe,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)) ?>">
    <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
    <?php if($error): ?><div class="form-error form-wide"><?= e($error) ?></div><?php endif; ?>
    <input type="hidden" name="year_model" data-year-model value="<?= e($old['year_model']??'') ?>">
    <input type="hidden" name="fuel_type" data-fuel-type value="<?= e($old['fuel_type']??'') ?>">
    <input type="hidden" name="fipe_code" data-fipe-code value="<?= e($old['fipe_code']??'') ?>">
    <input type="hidden" name="fipe_price" data-fipe-price value="<?= e($old['fipe_price']??'') ?>">
    <input type="hidden" name="fipe_reference_month" data-fipe-reference-month value="<?= e($old['fipe_reference_month']??'') ?>">
    <section><h2>Veículo</h2><div class="form-grid">
      <label>Tipo<select name="category" data-fipe-type required <?= $editing?'disabled':'' ?>><option value="">Escolha o tipo</option><?php foreach(\Rodax\Services\VehicleTypeCatalog::TYPES as $key=>$label): ?><option value="<?= e($key) ?>" <?= ($old['category']??'')===$key?'selected':'' ?>><?= e($label) ?></option><?php endforeach; ?></select></label><?php if($editing): ?><input type="hidden" name="category" value="<?= e($old['category']) ?>"><?php endif; ?>
      <label>Marca (FIPE)<select name="fipe_brand_code" data-fipe-brand disabled><option value="">Selecione o tipo primeiro</option></select></label>
      <label>Modelo (FIPE)<select name="fipe_model_code" data-fipe-model disabled><option value="">Selecione a marca primeiro</option></select></label>
      <label>Ano e combustível (FIPE)<select name="fipe_year_code" data-fipe-year disabled><option value="">Selecione um modelo primeiro</option></select></label>
      <div class="fipe-status form-wide" data-fipe-status role="status" aria-live="polite"><span data-fipe-status-text>Escolha o tipo de veículo para carregar a FIPE.</span><button type="button" data-fipe-retry hidden>Tentar novamente</button></div>
      <div class="fipe-reference form-wide" data-fipe-reference hidden><span>Referência FIPE <b data-fipe-month></b></span><strong data-fipe-price></strong><small data-fipe-seal></small></div>
      <label>Ano de fabricação<input name="year_make" type="text" inputmode="numeric" maxlength="4" pattern="[0-9]{4}" data-digits-only required value="<?= $value('year_make') ?>" placeholder="Ex.: 2022"><small>Quatro dígitos; até um ano antes ou depois do ano-modelo.</small></label>
      <label>Versão <span>opcional</span><input name="version" maxlength="180" value="<?= $value('version') ?>" placeholder="Ex.: Comfortline 1.0 TSI"></label>
      <label>Quilometragem<input name="mileage" type="text" inputmode="numeric" maxlength="10" data-digits-only required value="<?= $value('mileage') ?>" placeholder="Ex.: 42500"></label>
      <label>Preço anunciado<input name="price" type="text" inputmode="decimal" data-money-input required value="<?= e($priceValue) ?>" placeholder="Ex.: 89.900,00"><small>Valor em reais, com máscara pt-BR.</small></label>
    </div></section>
    <section><h2>Características</h2><div class="form-grid">
      <label>Câmbio<select name="transmission" required><option value="">Selecione</option><?php foreach(['Manual','Automático','Automatizado','CVT','Não se aplica'] as $item): ?><option value="<?= e($item) ?>" <?= ($old['transmission']??'')===$item?'selected':'' ?>><?= e($item) ?></option><?php endforeach; ?></select></label>
      <label>Carroceria <span>opcional</span><select name="body_type"><option value="">Selecione</option><?php foreach($typeData[$old['category']??'']['bodies']??[] as $item): ?><option value="<?= e($item) ?>" <?= ($old['body_type']??'')===$item?'selected':'' ?>><?= e($item) ?></option><?php endforeach; ?></select></label>
      <label>Cor<select name="color" required><option value="">Selecione a cor</option><?php foreach(\Rodax\Services\VehicleOptions::COLORS as $color): ?><option value="<?= e($color) ?>" <?= ($old['color']??'')===$color?'selected':'' ?>><?= e($color) ?></option><?php endforeach; ?></select></label>
      <label>Portas <span>opcional</span><select name="doors"><option value="">Não informar</option><?php foreach([2,3,4,5] as $item): ?><option value="<?= e($item) ?>" <?= ($old['doors']??'')==(string)$item?'selected':'' ?>><?= e($item) ?></option><?php endforeach; ?></select></label>
      <label>Placa <span>opcional</span><input name="license_plate" type="text" maxlength="7" autocomplete="off" data-license-plate value="<?= $value('license_plate') ?>" placeholder="ABC1D23"><small>Formato antigo ou Mercosul.</small></label>
      <label>Final da placa <span>opcional; preenchido pela placa quando informada</span><select name="plate_final_digit" data-plate-final><option value="">Selecione</option><?php foreach(range(0,9) as $digit): ?><option value="<?= e($digit) ?>" <?= isset($old['plate_final_digit'])&&(string)$old['plate_final_digit']===(string)$digit?'selected':'' ?>><?= e($digit) ?></option><?php endforeach; ?></select></label>
    </div></section>
    <section><h2>Ficha de procedência</h2><p class="section-help">Marque apenas as informações que você puder confirmar.</p><div class="chip-group"><?php foreach(\Rodax\Services\VehicleOptions::CONDITION_FLAGS as $key=>$label): ?><?= chip(['name'=>$key,'label'=>$label,'checked'=>!empty($old[$key])]) ?><?php endforeach; ?></div></section>
    <section><h2>Opcionais e condições</h2><p class="section-help">Selecione tudo que este veículo possui. Essas informações aparecem como filtros para compradores.</p><div class="equipment-groups"><?php foreach($equipment as $category=>$items): ?><details open><summary><?= e($category) ?><span><?= count($items) ?> opções</span></summary><div class="chip-group"><?php foreach($items as $item): ?><?= chip(['name'=>'equipment[]','value'=>$item['id'],'label'=>$item['name'],'checked'=>in_array((string)$item['id'],array_map('strval',$old['equipment']??[]),true)]) ?><?php endforeach; ?></div></details><?php endforeach; ?></div></section>
    <section><h2>Localização e fotos</h2><div class="form-grid">
      <label>Cidade<input name="city" required maxlength="100" value="<?= $value('city') ?>"></label>
      <label>Estado<select name="state_code" required><option value="">UF</option><?php foreach(\Rodax\Repositories\VehicleSearch::STATES as $uf): ?><option value="<?= e($uf) ?>" <?= ($old['state_code']??'')===$uf?'selected':'' ?>><?= e($uf) ?></option><?php endforeach; ?></select></label>
      <label>CEP <span>opcional</span><input name="cep" type="text" inputmode="numeric" maxlength="8" data-digits-only value="<?= $value('cep') ?>" placeholder="Somente 8 dígitos"></label>
      <?php if(!$editing): ?><label class="photos-field">Fotos <span>opcional, até 20 arquivos de 5 MB</span><input name="photos[]" type="file" accept="image/jpeg,image/png,image/webp" multiple><small>JPG, PNG ou WebP. A primeira será a capa do anúncio.</small></label><?php else: ?><p><a href="#gerenciar-fotos">Gerenciar fotos, ordem e capa</a></p><?php endif; ?>
    </div><label class="description-field">Descrição <span>opcional</span><textarea name="description" maxlength="5000" placeholder="Conte o que torna este veículo uma boa escolha."><?= $value('description') ?></textarea></label></section>
    <div class="publish-actions"><a href="/painel">Cancelar</a><button class="button" type="submit"><?= $editing?'Salvar alterações':'Publicar anúncio' ?> <span>→</span></button></div>
  </form><?php if($editing)require __DIR__.'/photos.php'; ?>
</section>
<script type="application/json" id="vehicle-type-data"><?= json_encode(['types'=>$typeData,'axles'=>\Rodax\Services\VehicleTypeCatalog::AXLES,'selected'=>$old],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?></script>
<script src="/assets/js/vehicle-types.js" defer></script>
<script src="/assets/js/vehicle-form.js" defer></script>
