<link rel="stylesheet" href="/assets/css/gallery.css">
<div class="vehicle-gallery" data-gallery>
<?php if($photos): $first=$photos[0];$firstThumb=$first['thumbnail_path']?:$first['path'];$firstLarge=$first['large_path']?:$first['path']; ?>
  <a class="gallery-main" href="<?= e(vehicle_photo_url($firstLarge)) ?>" target="_blank" rel="noopener" aria-label="Ampliar foto do veículo">
    <img src="<?= e(vehicle_photo_url($firstThumb)) ?>" width="<?= (int)($first['width']?:1200) ?>" height="<?= (int)($first['height']?:800) ?>" alt="<?= e($vehicle['make'].' '.$vehicle['model']) ?> — foto 1">
    <span>Ampliar foto</span>
  </a>
  <p class="gallery-counter" aria-live="polite">Foto 1 de <?= count($photos) ?></p>
  <div class="gallery-thumbnails" aria-label="Fotos do veículo">
  <?php foreach($photos as $i=>$photo): $thumb=$photo['thumbnail_path']?:$photo['path'];$large=$photo['large_path']?:$photo['path']; ?>
    <a href="<?= e(vehicle_photo_url($large)) ?>" data-photo="<?= $i ?>" data-thumb="<?= e(vehicle_photo_url($thumb)) ?>" aria-label="Ver foto <?= $i+1 ?>" aria-current="<?= $i===0?'true':'false' ?>">
      <img src="<?= e(vehicle_photo_url($thumb)) ?>" width="<?= (int)($photo['width']?:400) ?>" height="<?= (int)($photo['height']?:300) ?>" alt="Foto <?= $i+1 ?>" loading="lazy">
    </a>
  <?php endforeach; ?>
  </div>
  <dialog class="gallery-dialog" aria-label="Fotos ampliadas do veículo">
    <button type="button" data-close autofocus>Fechar ×</button>
    <img src="<?= e(vehicle_photo_url($firstLarge)) ?>" width="<?= (int)($first['large_width']?:1600) ?>" height="<?= (int)($first['large_height']?:1200) ?>" alt="Foto ampliada do veículo">
    <div class="gallery-navigation"><button type="button" data-prev>← Anterior</button><span data-count aria-live="polite"></span><button type="button" data-next>Próxima →</button></div>
  </dialog>
<?php else: ?>
  <div class="detail-gallery"><div class="image-placeholder detail-placeholder">RODAX</div></div>
<?php endif; ?>
</div>
<script src="/assets/js/gallery.js" defer></script>
