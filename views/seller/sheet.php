<?php $title='Folha do anúncio | RODAX'; ?>
<section class="print-sheet qr-sheet">
  <div class="print-actions"><a href="/painel">← Voltar ao painel</a><button type="button" data-print-page>Imprimir</button><button type="button" id="download-qr">Baixar QR (SVG)</button></div>
  <p class="print-brand">RODAX</p><h1><?= e($vehicle['make'].' '.$vehicle['model'].' '.$vehicle['year_model']) ?></h1><p class="sheet-price"><?= money($vehicle['price']) ?></p><p><?= e($vehicle['city'].' · '.$vehicle['state_code']) ?></p>
  <div id="qr-code" data-url="<?= e($qrUrl) ?>" role="img" aria-label="QR Code do anúncio"></div>
  <h2>Escaneie e veja o anúncio completo</h2><p class="sheet-url"><?= e($qrUrl) ?></p>
  <?php if($localUrl): ?><p class="local-warning">Este QR aponta para um endereço local e só abre neste computador.</p><?php endif; ?>
</section>
<script src="/assets/js/qrcode.js" defer></script><script src="/assets/js/qr-sheet.js" defer></script>
