# RODAX

Marketplace de veículos em PHP 8.2, MySQL/MariaDB e arquitetura MVC leve.

## Requisitos

- PHP 8.2+ com PDO MySQL, OpenSSL, fileinfo e GD (para processar imagens)
- MySQL 8+ ou MariaDB com InnoDB
- Apache com `mod_rewrite` ou servidor PHP embutido

## Configurar

1. Copie `.env.example` para `.env` e preencha as credenciais do banco.
2. Execute as migrations numeradas em ordem (`001` a `020`), ignorando os arquivos `*_rollback.sql`, que são apenas para reversão. Gere um backup do banco antes de cada migration. A migration `019_admin_audit.sql` cria o histórico administrativo append-only `admin_logs` e importa as ações já gravadas em `moderation_actions`. A migration `020_vehicle_review.sql` cria a fila de aprovação; anúncios novos aguardam moderação, enquanto anúncios existentes permanecem aprovados.
3. Aponte o document root do Apache para a pasta `public`.
4. Ative `extension=gd` em `php.ini`; para iniciar o PHP embutido no XAMPP sem alterar o arquivo global: `C:\xampp\php\php.exe -d extension=php_gd.dll -S 127.0.0.1:8000 -t public public/index.php`.

Para configurar produção, preparar o repositório Git e publicar no GitHub, consulte [docs/publicacao-github.md](docs/publicacao-github.md). O GitHub armazena o código; a aplicação PHP precisa de hospedagem compatível e banco MySQL/MariaDB.

O diretório `public` é a única raiz que deve ser exposta pelo servidor. A tabela `fipe_cache` é criada pela migration. Cada URL é identificada por um hash SHA-256 para respeitar o limite de índices do MySQL com `utf8mb4`. Catálogos (marcas/modelos/anos) e preços duram 30 dias por padrão e podem ser ajustados com `FIPE_CATALOG_CACHE_TTL_DAYS` e `FIPE_PRICE_CACHE_TTL_DAYS` (mínimo de 1 dia); `FIPE_CACHE_TTL_DAYS` continua aceito como padrão compatível.

Fotos novas são reprocessadas sem metadados EXIF: WebP quando suportado pelo GD, JPEG caso contrário. A versão de miniatura e a versão grande são mantidas ao lado do original. Para regenerar versões de fotos existentes sem apagar originais, execute `C:\xampp\php\php.exe -d extension=php_gd.dll database/tools/regenerate_vehicle_images.php`.

## Contas

Cadastro de pessoa física (CPF) e empresa (CNPJ), login, logout, senha com `password_hash`, validação CSRF e bloqueio por 15 minutos após cinco tentativas inválidas. A administração fica em `/admin` e exige promover manualmente uma conta existente pelo terminal: `C:\xampp\php\php.exe database/tools/promote_admin.php email-da-conta`. O comando só funciona via CLI e não cria senha nem expõe cadastro de administrador na web. Administradores podem revisar denúncias de sete categorias, aprovar/pausar/remover anúncios, bloquear/desbloquear contas e consultar o histórico append-only em `/admin/auditoria`; usuários e anúncios têm telas dedicadas em `/admin/usuarios` e `/admin/anuncios`.

## FIPE

Rotas JSON disponíveis: `GET /api/fipe/tabelas`, `GET /api/fipe/marcas?tipo=carros`, `GET /api/fipe/modelos?tipo=carros&marca=21`, `GET /api/fipe/anos?tipo=carros&marca=21&modelo=4828`, `GET /api/fipe/preco?tipo=carros&codigo=001004-9&ano=2023-1` e `GET /api/fipe/detalhes?tipo=carros&marca=21&modelo=4828&ano=2023-1`. Opcionalmente use `reference` para selecionar uma referência específica. O navegador chama somente estas rotas internas; a comunicação com a Fipe API é centralizada em `FipeService` e autentica pelo cabeçalho `X-Subscription-Token`, lido de `FIPE_API_TOKEN` no `.env` privado. Respostas têm envelope `{data, stale, warning}`; quando a API falha, uma resposta expirada ainda é usada se existir e a interface informa que os dados estão desatualizados. Catálogos ficam em cache por no mínimo 24 horas; preços usam a rota de ano/combustível da Fipe API.

## Anúncios

Depois de criar uma conta, abra `/anunciar` para publicar um veículo. O formulário salva anúncios vinculados à conta, aceita até 20 fotos JPG, PNG ou WebP de 5 MB cada e permite selecionar marca, modelo e ano/combustível FIPE. Quando o preço estiver disponível, o anúncio exibe o mês de referência, o valor e a comparação com o preço pedido. Em `/painel`, o vendedor acompanha anúncios, vendas, visualizações, favoritos e conversas; pode editar e alternar o status entre ativo, pausado e vendido.

## Situação funcional

O painel calcula a qualidade dos anúncios, compara preços com anúncios semelhantes de outros vendedores e exporta relatórios em CSV ou página A4 para imprimir/salvar em PDF. Anúncios ativos têm folha A4 com QR Code e visitas com `origem=qr` são contabilizadas separadamente. Configure `APP_URL` no `.env` com o endereço público antes de imprimir folhas para divulgação. O QR é gerado no navegador pela biblioteca local `public/assets/js/qrcode.js` (Kazuhiko Arase, licença MIT); nenhuma CDN é usada em execução. A migration `012_market_and_qr.sql` adiciona índices de comparação e os campos de origem das visitas.

O site inclui página inicial responsiva, pesquisa e listagem de anúncios ativos, página de detalhes, cadastro/login, publicação e edição de anúncios, chat, favoritos persistentes, painel do vendedor, vendas, cache FIPE e ferramentas de denúncia/moderação. Os anúncios vêm do banco de dados e as páginas vazias não inventam veículos de exemplo. Pagamentos ainda não fazem parte do projeto.
