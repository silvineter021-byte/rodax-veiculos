<?php $title='Criar conta | RODAX'; ?>
<section class="auth-page">
  <div class="auth-intro"><div class="eyebrow dark">BOAS ESCOLHAS COMEÇAM AQUI</div><h1>Crie sua conta<br><em>RODAX.</em></h1><p>Salve seus veículos preferidos e converse com vendedores. Você também pode preparar seu perfil para anunciar.</p><div class="auth-points"><span>✓ Busca e anúncios em um só lugar</span><span>✓ Perfil para pessoa física ou empresa</span><span>✓ Seus dados protegidos</span></div></div>
  <form class="auth-card" method="post" action="/cadastro">
    <h2>Comece por aqui</h2><p>Leva só alguns minutos.</p>
    <?php if($error): ?><div class="form-error"><?= e($error) ?></div><?php endif; ?>
    <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
    <label>Tipo de conta<select name="account_type" id="account-type"><option value="cpf" <?= ($old['account_type']??'cpf')==='cpf'?'selected':'' ?>>Pessoa física (CPF)</option><option value="cnpj" <?= ($old['account_type']??'')==='cnpj'?'selected':'' ?>>Empresa (CNPJ)</option></select></label>
    <label>Nome completo<input name="full_name" autocomplete="name" required minlength="3" value="<?= e($old['full_name']??'') ?>"></label>
    <label class="company-field" hidden>Razão social / nome da empresa<input name="company_name" value="<?= e($old['company_name']??'') ?>"></label>
    <label id="document-label">CPF<input id="document-number" name="document_number" data-document-input inputmode="numeric" autocomplete="off" maxlength="11" required value="<?= e($old['document_number']??'') ?>"><small>Informe 11 dígitos, sem pontos ou traços.</small></label>
    <label>E-mail<input name="email" type="email" autocomplete="email" required value="<?= e($old['email']??'') ?>"></label>
    <label>Telefone / WhatsApp <span class="optional">opcional</span><input name="phone" type="tel" inputmode="numeric" maxlength="11" data-digits-only autocomplete="tel" value="<?= e($old['phone']??'') ?>"><small>DDD + número, somente dígitos.</small></label>
    <label>Senha<input name="password" type="password" autocomplete="new-password" minlength="10" required><small>Pelo menos 10 caracteres, com letra e número.</small></label>
    <label class="legal-consent"><input type="checkbox" name="accept_legal" value="1" required <?= ($old['accept_legal']??'')==='1'?'checked':'' ?>> Li e aceito os <a href="/termos" target="_blank" rel="noopener">Termos de Uso</a> e a <a href="/privacidade" target="_blank" rel="noopener">Política de Privacidade</a>.</label>
    <button class="button auth-submit">Criar conta <span>→</span></button>
    <div class="auth-switch">Já tem uma conta? <a href="/entrar">Entrar</a></div>
  </form>
</section>
