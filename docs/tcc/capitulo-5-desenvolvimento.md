# 5 DESENVOLVIMENTO DO SISTEMA

## 5.1 ARQUITETURA

O RODAX foi desenvolvido em PHP com arquitetura MVC simplificada. O ponto de entrada é `public/index.php`, responsável pelo roteamento por caminho e método HTTP. Os controladores da pasta `src/Controllers` organizam as ações de cada módulo; serviços em `src/Services` concentram regras de domínio, processamento de imagens, integração FIPE, limites de taxa, relatórios e métricas; o repositório `src/Repositories/VehicleSearch.php` executa a pesquisa de anúncios. As views PHP encontram-se em `views/`, enquanto os recursos estáticos locais estão em `public/assets/`.

O acesso ao banco é centralizado em `src/Database.php`, utilizando PDO com exceções e emulação de prepared statements desabilitada. O bootstrap inicializa sessão, cabeçalhos, fuso horário, carregamento automático e tratamento de erros. O fluxo de uma requisição é: cliente → `public/index.php` → bootstrap → controlador → serviço ou repositório → banco de dados → view ou redirecionamento HTTP. O diagrama correspondente encontra-se em `docs/tcc/diagramas/arquitetura.mmd`.

```mermaid
flowchart LR
  C[Cliente] --> R[public/index.php]
  R --> B[src/bootstrap.php]
  R --> CT[Controlador]
  CT --> S[Serviços]
  CT --> RP[Repositório de busca]
  S --> DB[(MySQL/MariaDB)]
  RP --> DB
  CT --> V[Views PHP]
  V --> C
```

## 5.2 INTERFACE E IDENTIDADE VISUAL

A interface utiliza tokens CSS locais para os temas claro e escuro, definidos em `public/assets/css/ui-tokens.css`. A composição de base e componentes é realizada por `ui-base.css` e `ui-components.css`; há componentes específicos para chips, busca, galeria, chat, relatórios e páginas de autenticação. O layout contém alternância de tema com armazenamento local da preferência e aplicação antecipada no cabeçalho para reduzir alteração visual durante o carregamento.

O logotipo é fornecido por arquivos SVG locais em `public/assets/brand/`, e o layout contempla navegação, rodapé, estados de erro e adaptação a telas menores. [PREENCHER: inserir print da página inicial nos temas claro e escuro.] [PREENCHER: inserir print do catálogo em largura de celular e desktop.]

## 5.3 MÓDULOS DO SISTEMA

**Autenticação e documentos.** O módulo permite cadastro de pessoa física ou jurídica, valida CPF e CNPJ, registra aceite dos termos, autentica por senha com hash e encerra a sessão por POST. O controle de tentativas de login é persistido em `login_attempts`. [PREENCHER: inserir print do cadastro ou login.]

**Anúncios e tipos de veículos.** O módulo de anúncios registra dados técnicos, procedência declarada, fotos, cor, localização, placa, carroceria, transmissão e opcionais. A aplicação trata carros, motos, caminhões e ônibus, restringindo campos e opcionais conforme o tipo. [PREENCHER: inserir print do formulário de anúncio.]

**Catálogo, busca e descoberta.** O catálogo apresenta veículos paginados e filtráveis, com ordenação controlada. O módulo de descoberta inclui tabela FIPE e ofertas abaixo da FIPE, com preço reduzido, recentes ou mais visualizadas. [PREENCHER: inserir print dos filtros e dos cards.]

**FIPE.** A seleção do veículo é encadeada por tipo, marca, modelo e ano/combustível. O sistema armazena dados consultados em cache no banco e conserva a publicação sem referência quando a regra de negócio permite. [PREENCHER: inserir print da consulta FIPE.]

**Interação.** Favoritos, comparação e conversas permitem que usuários autenticados acompanhem anúncios e contatem o anunciante. As conversas verificam o vínculo do participante e aplicam limite de mensagens. [PREENCHER: inserir print de favoritos ou conversa.]

**Painel do vendedor.** O painel agrega contagens por status, vendas por período, indicadores de visualizações, favoritos e conversas, além de relatórios HTML, CSV e folha com QR Code. [PREENCHER: inserir print do painel do vendedor.]

**Moderação.** Usuários podem denunciar anúncios. O painel administrativo permite tratar denúncias, remover anúncio e bloquear ou desbloquear contas, registrando a ação em tabela de auditoria. [PREENCHER: inserir print do painel administrativo.]

## 5.4 SEGURANÇA

Conforme `docs/seguranca.md`, há uso de prepared statements, tokens CSRF para POST, configuração de cookies HttpOnly e SameSite, expiração por inatividade, regeneração de sessão em autenticação, cabeçalhos de segurança e CSP em modo somente relatório. As operações que envolvem anúncio, conversa, favoritos, relatórios, QR Code e moderação verificam a identidade do usuário ou o atributo administrativo antes de atuar.

Os uploads são validados por extensão, tipo real com `finfo`, limite de tamanho e reprocessamento por GD; os arquivos recebem nome aleatório e o servidor embutido restringe caminhos públicos aceitos em uploads. A documentação classifica a revisão de escapes de saída, CSP bloqueante, limitação de taxa de todos os fluxos e validação assistiva integral como controles parciais. [CONFIRMAR: realizar revisão final de contexto de escape em HTML, atributo, URL e JavaScript antes da entrega pública.]

## 5.5 INTEGRAÇÕES EXTERNAS

O serviço `src/Services/FipeService.php` centraliza consultas de referência, marcas, modelos, anos e detalhes FIPE, com cURL, limite de conexão de três segundos, limite total de seis segundos, normalização de resposta e tratamento de erro. As rotas internas `api/fipe/*` impedem que o navegador chame diretamente o fornecedor. O cache é persistido em `fipe_cache`; quando há falha remota, o sistema tenta apresentar a resposta anteriormente armazenada e informa o estado de dados antigos.

Embora o planejamento inicial mencione BrasilAPI, a constante de endereço presente no código atual aponta para `https://fipe.parallelum.com.br/api/v2`, com mapeamento interno de carros, motos e caminhões. Portanto, este capítulo não afirma uso atual da BrasilAPI. [CONFIRMAR: definir o fornecedor FIPE que será citado na versão final do TCC e atualizar o sistema ou a redação para manter consistência.]
