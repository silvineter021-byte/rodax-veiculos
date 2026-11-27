<?php
$navTypes=['carros'=>'Carros','motos'=>'Motos','caminhoes'=>'Caminhões','onibus'=>'Ônibus'];
$unread=0;
if(!empty($_SESSION['user_id'])) {
    try {
        $unreadQuery=\Rodax\Database::connection()->prepare('SELECT COUNT(*) FROM messages m JOIN conversations c ON c.id=m.conversation_id WHERE m.read_at IS NULL AND m.sender_id<>? AND (c.buyer_id=? OR c.seller_id=?)');
        $uid=(int)$_SESSION['user_id']; $unreadQuery->execute([$uid,$uid,$uid]); $unread=(int)$unreadQuery->fetchColumn();
    } catch(\Throwable $e) { /* Navigation remains usable if the database is unavailable. */ }
}
?>
<!doctype html><html lang="pt-BR"><head>
<meta charset="utf-8"><meta name="description" content="<?= e(($title??'RODAX').' — Marketplace de veículos RODAX.') ?>"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#0A1F44">
<?php require __DIR__.'/ui/theme-head.php'; ?>
<title><?= e($title ?? 'RODAX | Encontre seu próximo veículo') ?></title><link rel="icon" type="image/svg+xml" href="/favicon.svg?v=2">
<?php foreach(['app','auth','marketplace','chat','favorites','compare','inventory','legal','features','moderation','reports','chips','ui-tokens','ui-base','ui-components','home','searchable-select','company','services'] as $sheet): ?><link rel="stylesheet" href="/assets/css/<?= e($sheet) ?>.css"><?php endforeach; ?>
</head><body id="topo"><a class="skip-link" href="#conteudo">Pular para o conteúdo</a>
<header class="site-header">
<a class="rodax-logo" href="/" aria-label="RODAX início"><img src="/assets/brand/rodax-logo-escuro.svg" width="143" height="32" alt="RODAX"></a>
<nav class="site-nav" aria-label="Navegação principal"><?php require __DIR__.'/ui/navigation.php'; ?></nav>
<div class="header-actions"><a class="ui-button header-announce" href="/anunciar">Anunciar</a><?php require __DIR__.'/ui/theme-button.php'; ?><button type="button" class="ui-button ui-button--secondary site-menu-button" data-menu-open aria-controls="site-drawer" aria-expanded="false" aria-label="Abrir menu"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg></button></div>
</header>
<dialog class="ui-drawer" id="site-drawer" aria-labelledby="menu-title"><div class="drawer-heading"><h2 id="menu-title">Menu</h2><button class="ui-button ui-button--secondary" type="button" data-menu-close aria-label="Fechar menu">Fechar ×</button></div><nav class="site-nav" aria-label="Menu móvel"><?php require __DIR__.'/ui/navigation.php'; ?></nav><div class="drawer-actions"><a class="ui-button" href="/anunciar">Anunciar</a><?php require __DIR__.'/ui/theme-button.php'; ?></div></dialog>
<main id="conteudo"><?php if(!empty($_SESSION['flash'])): ?><div class="site-flash" role="status"><?= e($_SESSION['flash']); unset($_SESSION['flash']); ?></div><?php endif; ?><?= $content ?></main>
<footer class="site-footer"><div class="footer-grid"><div><a class="rodax-logo" href="/" aria-label="RODAX início"><img src="/assets/brand/rodax-logo-escuro.svg" width="143" height="32" alt="RODAX"></a><p>Seu próximo caminho começa aqui.</p></div><nav aria-label="Comprar"><strong>Comprar</strong><?php foreach($navTypes as $key=>$label): ?><a href="/veiculos?category=<?= e($key) ?>"><?= e($label) ?></a><?php endforeach; ?></nav><nav aria-label="Vender"><strong>Vender</strong><a href="/anunciar">Anunciar veículo</a><a href="/painel">Minha conta</a></nav><nav aria-label="Ajuda"><strong>Ajuda</strong><a href="/termos">Termos de Uso</a><a href="/privacidade">Privacidade</a><a href="/ajuda">Perguntas frequentes</a></nav></div><div class="footer-bottom"><small>© <?= date('Y') ?> RODAX. Todos os direitos reservados.</small><a class="ui-button ui-button--secondary" href="#topo">Topo ↑</a></div></footer>
<dialog id="confirm-action" class="ui-card" aria-labelledby="confirm-title"><h2 id="confirm-title">Confirmar ação</h2><p></p><button type="button" class="ui-button ui-button--secondary" autofocus>Cancelar</button> <button type="button" class="ui-button">Confirmar</button></dialog>
<script src="/assets/js/feedback.js" defer></script><script src="/assets/js/app.js" defer></script><template id="chip-template"><?= chip() ?></template><script src="/assets/js/chips.js" defer></script><script src="/assets/js/ui.js" defer></script><script src="/assets/js/searchable-select.js" defer></script></body></html>
