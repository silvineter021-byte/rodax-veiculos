<?php $title='Registrar venda | RODAX'; ?>
<section class="seller-page">
  <div class="seller-heading"><div class="eyebrow dark">PAINEL DO VENDEDOR</div><h1>Registrar venda</h1><p><?= e($vehicle['make'].' '.$vehicle['model'].' '.$vehicle['year_model']) ?></p></div>
  <?php if($error): ?><div class="flash-error"><?= e($error) ?></div><?php endif; ?>
  <form class="publish-form sale-form" data-confirm="Confirmar a venda deste veículo?" method="post" action="/veiculo/<?= (int)$vehicle['id'] ?>/vender">
    <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
    <label>Valor final da venda (R$)<input required name="valor_venda" inputmode="decimal" value="<?= e($old['valor_venda']??number_format((float)$vehicle['price'],2,',','.')) ?>"></label>
    <label>Data da venda<input required type="date" name="data_venda" max="<?= e((new DateTimeImmutable('today',new DateTimeZone('America/Sao_Paulo')))->format('Y-m-d')) ?>" value="<?= e($old['data_venda']??(new DateTimeImmutable('today',new DateTimeZone('America/Sao_Paulo')))->format('Y-m-d')) ?>"></label>
    <div class="publish-actions"><a href="/painel">Cancelar</a><button class="button" type="submit">Confirmar venda</button></div>
  </form>
</section>
