<?php
$saved=in_array((int)$v['id'],favorite_ids(),true);
$own=!empty($_SESSION['user_id']) && (int)$_SESSION['user_id']===(int)($v['seller_id']??0);
?>
<?php if(!$own&&($v['status']??'')==='sold'): ?><button type="button" class="favorite is-disabled" disabled title="Este veículo foi vendido" aria-label="Veículo vendido; favorito indisponível">♥</button><?php elseif(!$own): ?>
<form class="favorite-form" method="post" action="/veiculo/<?= (int)$v['id'] ?>/favorito">
  <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
  <input type="hidden" name="saved" value="<?= $saved?'0':'1' ?>">
  <input type="hidden" name="return_to" value="<?= e($_SERVER['REQUEST_URI']??'/favoritos') ?>">
  <button type="submit" class="favorite<?= $saved?' is-saved':'' ?>" aria-pressed="<?= $saved?'true':'false' ?>" aria-label="<?= $saved?'Remover dos favoritos':'Salvar nos favoritos' ?>"><?= $saved?'♥':'♡' ?></button>
</form>
<?php endif; ?>
