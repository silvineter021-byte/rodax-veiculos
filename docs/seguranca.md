# Segurança do RODAX — fase 1

Referência de classificação: OWASP Top 10, edição 2021. “Feito” descreve apenas o controle indicado na linha. Os testes HTTP utilizam o servidor embutido com public como raiz.

| Controle | Status | Implementação e evidência | OWASP 2021 |
|---|---|---|---|
| Sessão | Feito | src/bootstrap.php usa HttpOnly, SameSite=Lax, Secure sob HTTPS direto e expiração por SESSION_IDLE_SECONDS (padrão 1800). AuthController regenera identificador no login e cadastro. Logout POST exige CSRF. | A07 Identificação e autenticação |
| Alteração de senha | Pendente | Não existe fluxo na fase 1. Regenerar sessão e invalidar as demais ao implementar a fase 2. | A07 |
| Anúncio privado, edição, preço, venda, status e QR | Feito | VehicleController/VehicleEditor e SellerToolsController restringem por seller_id. Relatório e CSV usam a identidade da sessão. Anúncios ativos e vendidos têm detalhe público. | A01 Controle de acesso |
| Conversas, favoritos e notificações | Feito | ConversationController restringe conversas aos participantes. FavoriteController usa o titular da sessão. Favoritar anúncio de outro vendedor é permitido. | A01 |
| Comparação, denúncia e moderação | Feito | Comparação pertence à sessão. Usuário pode denunciar anúncio público. Ações administrativas exigem is_admin. | A01 |
| POST e consultas | Feito | public/index.php verifica token antes do despacho. Consultas parametrizadas com PDO e ordenações de lista permitida. | A01, A03 Injeção |
| Saída HTML | Parcial | Views usam e(), coerção numérica e serialização JSON. Revisão estática e regressões não substituem cobertura de todos os contextos HTML/JS. | A03 |
| Upload de fotos | Feito | VehicleController valida extensão, finfo, tamanho e nome aleatório. ImageProcessor decodifica e gera versões limitadas. public/index.php permite apenas caminhos de imagem em uploads. public/uploads/.htaccess restringe executáveis no Apache. Fotos dos anúncios são recursos públicos. | A04 Design inseguro, A05 Configuração |
| Cabeçalhos e CSP | Parcial | Bootstrap envia nosniff, DENY, Referrer-Policy, Permissions-Policy e CSP Report-Only com nonce por resposta. Rever comportamento e violações antes de ativar bloqueio. Cabeçalhos de arquivos estáticos dependem do servidor. | A05 |
| Configuração e logs | Feito | Ambiente de produção desativa display_errors. PHP registra em storage/php-errors.log. Servir somente public. Teste HTTP verifica .env, backups, migration e logs. | A05, A09 Registro e monitoramento |
| Limite de taxa | Parcial | ActionRateLimit concentra chat (10/minuto) e denúncias (5/dia), por usuário. Login mantém o limitador existente. Não há endpoint de recuperação nem de contato por formulário. | A04, A07 |
| Confirmações e mensagens | Parcial | Dialog nativo para venda e reversão. feedback.js apresenta avisos e permite fechar. Avisos de sucesso expiram. Erros ficam disponíveis para correção. Não existem ações de exclusão de anúncio pelo vendedor ou remoção individual de foto. | A04 |
| Acessibilidade e SEO | Parcial | Layout com idioma, descrição, landmarks e salto para o conteúdo. Páginas de erro oferecem retorno ao início. Falta verificação visual integral, por teclado e leitor de tela. | — |
| Isolamento dos testes | Feito | tests/isolation.php fixa rodax_test antes da conexão. tests/security_http.ps1 inicia processo isolado com RODAX_TEST_MODE=1. Testes de autorização usam fixtures e rollback. | A04, A05 |

## Verificação
Execute os scripts PHP de tests pela CLI do XAMPP. Para testes de imagem, habilite GD com -d extension=php_gd.dll. O teste HTTP requer PowerShell 7 e a porta temporária 18973 livre. Configurar APP_ENV e HTTPS no ambiente de implantação; atrás de proxy, a terminação TLS deve ser informada ao PHP pelo servidor confiável.
