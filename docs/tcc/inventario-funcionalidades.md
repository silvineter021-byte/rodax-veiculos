# Inventário funcional do RODAX

Este inventário foi elaborado a partir das rotas de `public/index.php`, dos controladores, serviços, migrations e testes existentes. O status **completa** indica que há implementação e evidência automatizada; **parcial** indica implementação existente com limitação identificada; **ausente** indica item não localizado no código.

| Módulo | Funcionalidade | Evidência no código | Status |
|---|---|---|---|
| Acesso | Cadastro de conta com CPF ou CNPJ, validação e aceite de termos | `src/Controllers/AuthController.php`, `src/Services/DocumentValidator.php`, migrations 002 e 010, `tests/document_validation.php` | Completa |
| Acesso | Login, limitação de tentativas, encerramento por POST e sessão com expiração por inatividade | `AuthController.php`, `login_attempts`, `src/bootstrap.php`, `tests/security_http.ps1` | Completa |
| Anúncios | Cadastro, edição, pausa, retomada e alteração de preço de veículo | `VehicleController.php`, `VehicleEditor.php`, `vehicles` e `price_history` | Completa |
| Anúncios | Exclusão lógica, restauração por até 30 dias e galeria de fotos com capa e ordenação | `ListingManagementController.php`, `ListingManagement.php`, migration 014, `tests/listing_management.php` | Completa |
| Fotos | Processamento e geração de versões para imagens, com limite de fotos | `ImageProcessor.php`, `VehicleController.php`, `vehicle_photos`, `tests/image_processor.php` | Completa |
| Tipos de veículo | Tipos carros, motos, caminhões e ônibus; carrocerias, tração/eixos e opcionais compatíveis | migration 013, `VehicleTypeCatalog.php`, `tests/vehicle_types.php` | Completa |
| Catálogo | Busca paginada por texto, preço, ano, quilometragem, localização, tipo, carroceria, tração e opcionais | `Repositories/VehicleSearch.php`, `views/vehicles/index.php`, `tests/search_regression.php` | Completa |
| FIPE | Consulta encadeada por rotas internas, cache, valor e referência FIPE | `FipeController.php`, `FipeService.php`, `FipeSelection.php`, `fipe_cache`, `tests/fipe_service.php` | Completa |
| FIPE | Consulta manual para ônibus quando a seleção FIPE não estiver disponível | `VehicleController.php`, `FipeSelection.php`, `tests/vehicle_types.php` | Completa |
| Venda | Registro de venda, valor final, data, reversão e consolidação no painel | `VehicleController.php`, `SellerDashboard.php`, migration 007 | Parcial |
| Métricas | Registro deduplicado de visualizações e origem por QR Code | `VehicleViewTracker.php`, `vehicle_views` | Parcial |
| Favoritos | Inclusão, remoção e listagem de favoritos | `FavoriteController.php`, `favorites` | Completa |
| Conversas | Criação de conversa por anúncio, mensagens, leitura e limitação de envio | `ConversationController.php`, `ChatRateLimit.php`, migrations 004 | Completa |
| Comparação | Comparação de veículos mantida na sessão | `CompareController.php`, `views/compare/index.php` | Completa |
| Painel do vendedor | Indicadores, listagem, filtros por período, relatório HTML/CSV e folha com QR Code | `SellerDashboard.php`, `SellerReport.php`, `SellerToolsController.php`, `tests/seller_features.php` | Completa |
| Ofertas e descoberta | Página de tabela FIPE e abas de ofertas abaixo da FIPE, reduzidas, recentes e visualizadas | `DiscoveryController.php`, `views/discovery/`, `tests/discovery.php` | Completa |
| Administração | Denúncias, moderação de anúncios, bloqueio/desbloqueio de contas e auditoria de ações | `AdminController.php`, migrations 011, `tests/moderation_regression.php` | Completa |
| Interface | Tema claro/escuro, componentes, chips e páginas de erro | `views/layout.php`, `public/assets/css/ui-*.css`, `tests/ui_theme.cjs`, `tests/chips.php` | Parcial |
| Segurança | CSRF, prepared statements, cabeçalhos, controle de acesso, uploads e isolamento de testes | `src/bootstrap.php`, controladores, `docs/seguranca.md`, testes de segurança | Parcial |
| Recuperação de senha | Solicitação e redefinição de senha por token | Não localizada em `public/index.php` ou em controladores | Ausente |
| Perfil | Alteração de dados de perfil, e-mail, telefone e foto/logotipo | Não localizada em rotas ou controladores | Ausente |
| Notificações ao usuário | Leitura e entrega de notificações persistidas | Tabela `notifications` existe, mas não há controlador/rota correspondente | Parcial |
| Pagamentos | Cobrança, pagamento ou repasse financeiro | Não localizado | Ausente |

## Trabalhos futuros

- Corrigir a fixture de `tests/sales_regression.php`, incluindo o campo obrigatório de cor para que a suíte de vendas volte a executar integralmente.
- Implementar recuperação de senha com token de uso único, expiração e limitação de tentativas.
- Implementar área de perfil para atualização controlada de dados cadastrais e imagem de usuário ou empresa.
- Concluir a camada de notificações: a tabela está presente, porém não foram encontradas rotas ou interface de leitura.
- Realizar validação visual e assistiva completa da interface, incluindo teclado, leitor de tela e avaliação em dispositivos físicos.
- [CONFIRMAR: definir se a integração FIPE final do TCC deverá citar a API Parallelum, hoje presente no código, ou se será migrada para BrasilAPI.]
