<?php
$title=$vehicle['make'].' '.$vehicle['model'].' · anúncio '.(int)$vehicle['id'].' | RODAX';
$canContact=empty($_SESSION['user_id'])||(int)$_SESSION['user_id']!==(int)$vehicle['seller_id'];
$isOwner=!empty($_SESSION['user_id'])&&(int)$_SESSION['user_id']===(int)$vehicle['seller_id'];
$isSold=($vehicle['status']??'')==='sold';
$fipeLabel=\Rodax\Services\VehicleOptions::fipeLabel((float)$vehicle['price'],$vehicle['fipe_price']===null?null:(float)$vehicle['fipe_price']);
?>
<section class="detail-page">
  <a href="/veiculos" class="back-link">← Voltar para os veículos</a>
  <div class="detail-head"><div><div class="eyebrow dark"><?= e(strtoupper($vehicle['category'])) ?> · <?= (int)$vehicle['year_model'] ?></div><h1><?= e($vehicle['make'].' '.$vehicle['model']) ?></h1><p><?= e($vehicle['version']??'') ?></p><div class="vehicle-badges"><?php if(!empty($vehicle['price_reduced'])): ?><span class="vehicle-badge price-reduced-badge">Preço reduzido</span><?php endif; ?><?php if($isSold): ?><span class="vehicle-badge sold-badge">Vendido</span><?php endif; ?></div></div><div class="detail-price"><small>Preço anunciado</small><strong><?= money($vehicle['price']) ?></strong></div></div>
  <div class="detail-grid">
    <?php require __DIR__.'/gallery.php'; ?>
    <aside class="detail-aside">
      <h3>Informações do veículo</h3>
      <dl><?php foreach(['Ano do modelo'=>'year_model','Quilometragem'=>'mileage','Combustível'=>'fuel_type','Câmbio'=>'transmission','Carroceria'=>'body_type','Cor'=>'color'] as $label=>$key): ?><div><dt><?= e($label) ?></dt><dd><?= $key==='mileage'?number_format((int)$vehicle[$key],0,',','.').' km':e($vehicle[$key]??'—') ?></dd></div><?php endforeach; ?></dl>
      <?php if($vehicle['fipe_price']!==null&&(float)$vehicle['fipe_price']>0): ?><div class="fipe-price"><small>Referência FIPE<?= !empty($vehicle['fipe_reference_month'])?' · '.e($vehicle['fipe_reference_month']):'' ?></small><b><?= money($vehicle['fipe_price']) ?></b><?php if($fipeLabel): ?><span><?= e($fipeLabel) ?></span><?php endif; ?></div><?php endif; ?>
      <?php if($market): ?><p class="market-position"><?= e($market['label']) ?></p><?php endif; ?>
      <div class="seller-name">Vendido por <?php if(($vehicle['account_type']??'')==='cnpj'&&!empty($vehicle['company_display_name'])): ?><a href="/loja/<?= (int)$vehicle['seller_id'] ?>"><?php if(!empty($vehicle['company_logo_path'])): ?><img src="<?= e(company_image_url($vehicle['company_logo_path'])) ?>" alt="" width="28" height="28"> <?php endif; ?><b><?= e($vehicle['company_display_name']) ?></b></a><?php else: ?><b><?= e($vehicle['seller_name']??'RODAX') ?></b><?php endif; ?></div>
      <form method="post" action="/comparar/adicionar/<?= (int)$vehicle['id'] ?>"><input type="hidden" name="_token" value="<?= e(csrf_token()) ?>"><button class="favorite-action" type="submit">⇄ Adicionar ao comparador</button></form>
      <?php if($canContact&&!$isSold): ?>
        <form method="post" action="/veiculo/<?= (int)$vehicle['id'] ?>/favorito"><input type="hidden" name="_token" value="<?= e(csrf_token()) ?>"><button class="favorite-action" type="submit"><?= in_array((int)$vehicle['id'],favorite_ids(),true)?'♥ Remover dos favoritos':'♡ Salvar nos favoritos' ?></button></form>
        <form method="post" action="/veiculo/<?= (int)$vehicle['id'] ?>/interesse"><input type="hidden" name="_token" value="<?= e(csrf_token()) ?>"><button class="button contact-button" type="submit">Tenho interesse neste veículo <span>→</span></button></form>
      <?php endif; ?>
      <?php if($isSold): ?><div class="sold-contact-note" role="status">Este veículo já foi vendido. Favoritos e novas conversas estão indisponíveis.</div><button class="favorite-action" type="button" disabled>♡ Favoritar indisponível</button><?php endif; ?>
    </aside>
  </div>
  <section class="vehicle-facts"><h2>Ficha técnica</h2><div class="facts-grid">
    <div><span class="fact-icon">▣</span><span>Carroceria</span><b><?= e($vehicle['body_type']?:'Não informada') ?></b></div>
    <?php if($vehicle['category']==='carros'): ?><div><span class="fact-icon">▤</span><span>Portas</span><b><?= $vehicle['doors']?(int)$vehicle['doors']:'Não informado' ?></b></div><?php endif; ?>
    <?php if(in_array($vehicle['category'],['caminhoes','onibus'],true)&&!empty($vehicle['traction_axles'])): ?><div><span>Tração / eixos</span><b><?= e($vehicle['traction_axles']) ?></b></div><?php endif; ?>
    <div><span class="fact-icon">#</span><span>Final da placa</span><b><?= $vehicle['plate_final_digit']!==null?(int)$vehicle['plate_final_digit']:'Não informado' ?></b></div>
    <?php foreach(\Rodax\Services\VehicleOptions::CONDITION_FLAGS as $key=>$label): if(empty($vehicle[$key]))continue; ?><div class="fact-confirmed"><span class="fact-icon">✓</span><span><?= e($label) ?></span><b>Confirmado pelo anunciante</b></div><?php endforeach; ?>
  </div></section>
  <div class="description">
    <aside class="anti-scam-warning" role="note"><b>Negocie com segurança</b><p>Não faça pagamento antecipado, desconfie de preços muito abaixo do mercado, encontre o vendedor em local seguro e confira os documentos do veículo.</p></aside>
    <?php if($equipment): ?><h2>Opcionais e condições</h2><div class="detail-equipment"><?php foreach($equipment as $item): ?><span><?= e($item) ?></span><?php endforeach; ?></div><?php endif; ?>
    <h2>Sobre este veículo</h2><p><?= nl2br(e($vehicle['description']?:'Entre em contato para saber mais sobre este veículo.')) ?></p>
    <p class="location">⌖ <?= e($vehicle['city']??'Localização não informada') ?><?= $vehicle['state_code']?', '.e($vehicle['state_code']):'' ?></p>
      <?php if(!$isOwner): ?>
        <section class="vehicle-report">
          <h2>Encontrou algum problema?</h2>
          <?php if(empty($_SESSION['user_id'])): ?><p><a href="/entrar">Entre na sua conta</a> para denunciar este anúncio à moderação.</p>
          <?php else: ?><details><summary>Denunciar anúncio</summary><form method="post" action="/veiculo/<?= (int)$vehicle['id'] ?>/denunciar">
            <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
            <label>Motivo<select name="reason" required><option value="">Selecione</option><?php foreach(\Rodax\Services\ReportOptions::REASONS as $key=>$label): ?><option value="<?= e($key) ?>"><?= e($label) ?></option><?php endforeach; ?></select></label>
            <label>Descreva o problema<textarea name="details" minlength="10" maxlength="2000" required placeholder="Conte o que aconteceu (10 a 2.000 caracteres)."></textarea></label>
            <button class="button button-small" type="submit">Enviar denúncia</button>
          </form></details><?php endif; ?>
        </section>
      <?php endif; ?>
  </div>
</section>
