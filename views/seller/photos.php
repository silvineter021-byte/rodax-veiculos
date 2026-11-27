<?php
$gallery=(new \Rodax\Services\ListingManagement(\Rodax\Database::connection()))->photos((int)$editId,(int)($_SESSION['user_id']??0));
?>
<section id="gerenciar-fotos" class="ui-card"><h2>Gerenciar fotos</h2>
<?php if(!$gallery): ?><p>Este anúncio não tem fotos.</p><?php else: ?><p>Arraste uma foto até outra posição ou use os botões para alterar a ordem.</p>
<div class="ui-grid"><?php foreach($gallery as $index=>$photo): ?>
<article class="ui-card" draggable="true" data-gallery-item="<?= (int)$photo['id'] ?>">
<img width="160" height="120" loading="lazy" src="<?= e(vehicle_photo_url($photo['thumbnail_path']?:$photo['path'])) ?>" alt="Foto <?= $index+1 ?> de <?= e(($old['make']??'').' '.($old['model']??'')) ?>">
<p>Foto <?= $index+1 ?><?= $photo['is_primary']?' · Capa':'' ?></p>
<form method="post" action="/veiculo/<?= (int)$editId ?>/fotos">
<input type="hidden" name="_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="foto" value="<?= (int)$photo['id'] ?>">
<input type="hidden" name="destino"><button name="acao" value="esquerda" <?= $index===0?'disabled':'' ?>>Mover para esquerda</button>
<button name="acao" value="direita" <?= $index===count($gallery)-1?'disabled':'' ?>>Mover para direita</button>
<button name="acao" value="capa" <?= $photo['is_primary']?'disabled':'' ?>>Escolher como capa</button><button hidden name="acao" value="mover">Mover</button>
</form><form data-confirm="Remover esta foto definitivamente?" method="post" action="/veiculo/<?= (int)$editId ?>/fotos"><input type="hidden" name="_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="foto" value="<?= (int)$photo['id'] ?>"><button name="acao" value="remover" <?= count($gallery)<2?'disabled':'' ?>>Remover foto</button></form></article>
<?php endforeach; ?></div><?php endif; ?></section>
