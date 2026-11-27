<?php
$title='Administração e moderação | RODAX';
$currentAdmin=(int)($_SESSION['user_id']??0);
?>
<section class="moderation-page">
  <div class="moderation-heading">
    <div><div class="eyebrow dark">CENTRAL DE CONFIANÇA</div><h1>Administração e moderação</h1><p>Indicadores gerais, contas, anúncios, denúncias e histórico de decisões.</p></div>
  </div>

  <nav class="admin-sections" aria-label="Seções administrativas"><a class="is-current" href="/admin">Visão geral e denúncias</a><a href="/admin/usuarios">Usuários</a><a href="/admin/anuncios">Anúncios</a><a href="/admin/auditoria">Histórico de auditoria</a></nav>

  <section class="admin-stats" aria-label="Indicadores gerais"><article><small>Usuários</small><strong><?= number_format((int)$stats['users_total'],0,',','.') ?></strong><span><?= number_format((int)$stats['users_active'],0,',','.') ?> ativos</span></article><article><small>Anúncios ativos</small><strong><?= number_format((int)$stats['vehicles_active'],0,',','.') ?></strong><span>Publicados na plataforma</span></article><article><small>Aprovações pendentes</small><strong><?= number_format((int)$stats['vehicles_pending'],0,',','.') ?></strong><span>Aguardam revisão</span></article><article><small>Vendas neste mês</small><strong><?= number_format((int)$stats['sales_month_count'],0,',','.') ?></strong><span><?= money($stats['sales_month_total']) ?></span></article><article><small>Denúncias pendentes</small><strong><?= number_format((int)$stats['reports_pending'],0,',','.') ?></strong><span>Precisam de análise</span></article></section>

  <?php if(!empty($_SESSION['flash'])): ?><div class="moderation-flash" role="status"><?= e($_SESSION['flash']); unset($_SESSION['flash']); ?></div><?php endif; ?>

  <div class="moderation-counts">
    <?php foreach($statuses as $key=>$label): ?><a class="moderation-count <?= $status===$key?'is-current':'' ?>" href="/admin?status=<?= e($key) ?>"><span><?= e($label) ?></span><b><?= (int)($counts[$key]??0) ?></b></a><?php endforeach; ?>
    <a class="moderation-count <?= $status==='all'?'is-current':'' ?>" href="/admin?status=all"><span>Todas</span><b><?= array_sum($counts) ?></b></a>
  </div>

  <form class="moderation-filter" method="get" action="/admin">
    <label for="report-status">Filtrar denúncias</label>
    <select id="report-status" name="status"><option value="all" <?= $status==='all'?'selected':'' ?>>Todas</option><?php foreach($statuses as $key=>$label): ?><option value="<?= e($key) ?>" <?= $status===$key?'selected':'' ?>><?= e($label) ?></option><?php endforeach; ?></select>
    <button class="button button-small">Aplicar</button>
  </form>

  <?php if(!$reports): ?><div class="moderation-empty"><h2>Nenhuma denúncia nesta lista</h2><p>As denúncias recebidas aparecerão aqui para análise.</p></div><?php else: ?>
    <div class="moderation-list">
      <?php foreach($reports as $report): ?>
        <?php $date=new DateTimeImmutable((string)$report['created_at'],new DateTimeZone('America/Sao_Paulo')); ?>
        <article class="moderation-card">
          <header class="moderation-card-heading"><div><span class="moderation-id">Denúncia #<?= (int)$report['id'] ?></span><span class="moderation-status status-<?= e($report['status']) ?>"><?= e($statuses[$report['status']]??$report['status']) ?></span></div><time datetime="<?= e($date->format(DATE_ATOM)) ?>"><?= e($date->format('d/m/Y H:i')) ?></time></header>
          <div class="moderation-details">
            <div><small>Motivo</small><b><?= e(\Rodax\Services\ReportOptions::reasonLabel((string)$report['reason'])) ?></b></div>
            <div><small>Denunciado por</small><b><?= e($report['reporter_name']?:'Conta removida') ?></b><span><?= e($report['reporter_email']??'') ?></span></div>
            <div><small>Anúncio</small><?php if($report['vehicle_id']!==null): ?><a href="/veiculo/<?= (int)$report['vehicle_id'] ?>"><b><?= e(trim(($report['make']??'').' '.($report['model']??'')) ?: 'Anúncio indisponível') ?></b><span><?= (int)($report['year_model']??0) ?> · <?= e($report['vehicle_status']??'removido') ?></span></a><?php else: ?><b>Anúncio removido ou indisponível</b><?php endif; ?></div>
            <?php if($report['seller_id']!==null): ?><div><small>Conta do vendedor</small><b><?= e($report['seller_name']?:'Conta sem nome') ?></b><span><?= e($report['seller_email']??'') ?> · <?= (int)$report['seller_active']?'Ativa':'Bloqueada' ?></span></div><?php endif; ?>
          </div>
          <div class="moderation-report-text"><small>Relato</small><p><?= nl2br(e($report['details'])) ?></p></div>
          <?php if($report['resolution_note']): ?><div class="moderation-note"><small>Última decisão</small><p><?= nl2br(e($report['resolution_note'])) ?></p></div><?php endif; ?>

          <div class="moderation-actions">
            <form method="post" action="/admin/denuncias/<?= (int)$report['id'] ?>">
              <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
              <label class="sr-only" for="note-<?= (int)$report['id'] ?>">Nota da moderação</label>
              <textarea id="note-<?= (int)$report['id'] ?>" name="resolution_note" maxlength="1000" placeholder="Nota interna ou motivo da decisão (obrigatório ao remover)"><?= e($report['resolution_note']??'') ?></textarea>
              <div class="moderation-buttons">
                <button name="action" value="reviewing" class="button button-small button-muted">Em análise</button>
                <?php if($report['vehicle_id']!==null&&in_array($report['vehicle_status'],['active','paused'],true)): ?><button name="action" value="approve_vehicle" class="button button-small">Aprovar anúncio</button><?php endif; ?>
                <button name="action" value="resolved" class="button button-small button-muted">Resolver</button>
                <button name="action" value="dismissed" class="button button-small button-muted">Descartar</button>
                <?php if($report['vehicle_id']!==null&&$report['vehicle_status']!=='deleted'): ?><button name="action" value="remove_vehicle" class="button button-small button-danger">Remover anúncio</button><?php endif; ?>
              </div>
            </form>
            <?php if($report['seller_id']!==null&&!(int)$report['seller_admin']&&(int)$report['seller_id']!==$currentAdmin): ?>
              <form method="post" action="/admin/usuarios/<?= (int)$report['seller_id'] ?>/status" class="account-moderation-form">
                <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                <label class="sr-only" for="user-note-<?= (int)$report['id'] ?>">Motivo para bloquear ou desbloquear a conta</label>
                <input id="user-note-<?= (int)$report['id'] ?>" name="reason" maxlength="1000" required minlength="5" placeholder="Motivo do bloqueio ou desbloqueio">
                <?php if((int)$report['seller_active']): ?><button name="action" value="block" class="button button-small button-danger">Bloquear conta</button><?php else: ?><button name="action" value="unblock" class="button button-small button-muted">Desbloquear conta</button><?php endif; ?>
              </form>
            <?php elseif($report['seller_admin']): ?><p class="moderation-protected">Contas administrativas não podem ser bloqueadas por este painel.</p><?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
    <?php if($pages>1): ?><nav class="moderation-pagination" aria-label="Paginação das denúncias"><?php if($page>1): ?><a href="/admin?status=<?= e($status) ?>&page=<?= $page-1 ?>">← Anterior</a><?php endif; ?><span>Página <?= (int)$page ?> de <?= (int)$pages ?> · <?= (int)$total ?> denúncias</span><?php if($page<$pages): ?><a href="/admin?status=<?= e($status) ?>&page=<?= $page+1 ?>">Próxima →</a><?php endif; ?></nav><?php endif; ?>
  <?php endif; ?>
</section>
