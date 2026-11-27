# 4 LEVANTAMENTO DE REQUISITOS

## 4.1 ANÁLISE DE SISTEMAS SIMILARES

Webmotors e OLX Veículos foram adotados como referências de organização funcional para o levantamento do RODAX. Esta comparação não reproduz conteúdos, textos ou elementos visuais desses serviços; ela delimita, no escopo do protótipo, recursos usualmente esperados em um marketplace de veículos. [CONFIRMAR: registrar a data, os critérios e as fontes utilizados pelo grupo na análise comparativa.]

| Aspecto analisado | Solução adotada no RODAX | Escopo não localizado no RODAX |
|---|---|---|
| Catálogo de veículos | Pesquisa paginada, filtros e ordenação por critérios de anúncio | Não foram identificadas recomendações personalizadas ou pesquisa por imagem. |
| Publicação | Cadastro, edição, pausa, venda, exclusão lógica e restauração de anúncio | Não foi identificado fluxo de compra ou pagamento dentro da plataforma. |
| Informação do veículo | Fotos, ficha técnica, opcionais, histórico declarado e referência FIPE | Não foi identificada integração com laudo cautelar ou despachante. |
| Comunicação | Favoritos, conversa entre interessado e anunciante e denúncia | Não foi identificado atendimento automatizado ou integração telefônica. |
| Gestão | Painel do vendedor, relatórios e moderação administrativa | Não foi identificado painel analítico para comprador. |

## 4.2 REQUISITOS FUNCIONAIS

| Código | Descrição | Prioridade |
|---|---|---|
| RF01 | Permitir o cadastro de contas com CPF ou CNPJ válidos. | Alta |
| RF02 | Permitir autenticação, encerramento de sessão e bloqueio temporário após tentativas indevidas. | Alta |
| RF03 | Permitir que usuário autenticado cadastre anúncio de veículo com dados técnicos, fotos e opcionais. | Alta |
| RF04 | Permitir pesquisar anúncios ativos por tipo, marca, modelo, preço, ano, quilometragem, localização e demais filtros disponíveis. | Alta |
| RF05 | Permitir classificar veículos como carros, motos, caminhões ou ônibus e aplicar dados compatíveis ao tipo. | Alta |
| RF06 | Consultar dados FIPE por seleção encadeada e persistir código, valor e mês de referência quando disponíveis. | Alta |
| RF07 | Permitir que o proprietário edite, pause, reative, venda, exclua e restaure o próprio anúncio conforme as regras vigentes. | Alta |
| RF08 | Permitir registrar valor e data de venda e reverter a venda para anúncio ativo ou pausado. | Alta |
| RF09 | Registrar visualizações sem contabilizar o próprio vendedor e sem repetir visualização recente da mesma sessão. | Média |
| RF10 | Permitir favoritar anúncios de outros vendedores. | Média |
| RF11 | Permitir iniciar e trocar mensagens entre interessado e anunciante. | Alta |
| RF12 | Apresentar painel do vendedor com indicadores, listagem de anúncios e relatórios. | Média |
| RF13 | Permitir comparar veículos selecionados durante a sessão. | Média |
| RF14 | Permitir denunciar anúncio e possibilitar análise administrativa da denúncia. | Média |
| RF15 | Permitir a administradores moderar denúncias, remover anúncios e bloquear ou desbloquear contas. | Alta |
| RF16 | Exibir ofertas por preço em relação à FIPE, redução, recência e visualizações. | Média |

## 4.3 REQUISITOS NÃO FUNCIONAIS

| Código | Requisito | Evidência ou critério |
|---|---|---|
| RNF01 | As consultas ao banco devem ser parametrizadas. | Uso de PDO com `prepare` nos controladores, serviços e repositório. |
| RNF02 | Operações POST devem exigir proteção CSRF. | Verificação central em `public/index.php` e validações adicionais em controladores. |
| RNF03 | A sessão deve utilizar cookies HttpOnly, SameSite=Lax e Secure quando houver HTTPS. | Configuração em `src/bootstrap.php`. |
| RNF04 | O sistema deve restringir ações do anúncio, conversa e relatórios ao titular autorizado. | Consultas por `seller_id` e verificação de participante ou administrador. |
| RNF05 | O envio de fotos deve validar tipo real, tamanho e processamento de imagem. | `ImageProcessor.php` e validações no controlador. |
| RNF06 | A interface deve ser responsiva, possuir tema claro/escuro e foco perceptível. | Folhas `ui-tokens.css`, `ui-base.css`, `ui-components.css` e testes de apresentação. |
| RNF07 | A aplicação deve oferecer estrutura semântica e acessível. | Idioma, landmarks, links de salto, rótulos e componentes de chip no layout; validação assistiva integral permanece pendente. |
| RNF08 | O serviço FIPE deve usar cache e informar indisponibilidade sem impedir indevidamente a publicação aplicável. | `FipeService.php` e `FipeSelection.php`. |
| RNF09 | As listas de anúncios devem ser paginadas e ter ordenação controlada por valores permitidos. | `VehicleSearch.php`. |
| RNF10 | Os testes automatizados devem utilizar banco separado do banco principal. | `tests/isolation.php` e `Database.php` selecionam `rodax_test`. |

## 4.4 CASOS DE USO

Os atores identificados são visitante, usuário autenticado, vendedor, comprador e administrador. Um mesmo usuário autenticado pode exercer os papéis de vendedor e comprador conforme a ação realizada.

| Caso de uso | Ator | Descrição curta |
|---|---|---|
| Consultar catálogo | Visitante | Pesquisa anúncios públicos ativos e vendidos conforme os filtros permitidos. |
| Criar conta e entrar | Visitante | Realiza cadastro com documento válido e autentica-se. |
| Publicar anúncio | Vendedor | Cadastra veículo, fotos, dados FIPE e opcionais. |
| Gerir anúncio | Vendedor | Edita, pausa, vende, exclui, restaura e gerencia fotos do próprio anúncio. |
| Acompanhar painel | Vendedor | Consulta indicadores, anúncios, relatório e folha com QR Code. |
| Favoritar e contatar | Comprador | Mantém favoritos e conversa com o anunciante de veículo ativo. |
| Denunciar anúncio | Usuário autenticado | Envia denúncia sobre anúncio de terceiro. |
| Moderar | Administrador | Trata denúncia, remove anúncio e bloqueia ou desbloqueia conta. |

O código do diagrama está disponível em `docs/tcc/diagramas/casos-de-uso.mmd`.

```mermaid
flowchart LR
  V[Visitante] --> C[Consultar catálogo e FIPE]
  V --> A[Criar conta / Entrar]
  U[Usuário autenticado] --> F[Favoritar anúncio]
  U --> D[Denunciar anúncio]
  B[Comprador] --> M[Iniciar conversa / Enviar mensagem]
  S[Vendedor] --> P[Publicar anúncio]
  S --> G[Gerir anúncio e fotos]
  S --> I[Consultar painel e relatórios]
  ADM[Administrador] --> R[Revisar denúncias]
  ADM --> X[Remover anúncio / Bloquear conta]
```

## 4.5 REGRAS DE NEGÓCIO

- O cadastro aceita CPF com 11 dígitos e CNPJ numérico ou alfanumérico de 14 caracteres, aplicando validação de dígitos verificadores e rejeitando sequências repetidas.
- O documento cadastrado é único, assim como o e-mail da conta.
- Um anúncio possui tipo entre carros, motos, caminhões e ônibus. A edição não permite alterar o tipo originalmente publicado.
- Carroceria, tração/eixos e opcionais específicos devem ser compatíveis com o tipo do veículo; opcionais sem associação em `equipment_vehicle_types` são gerais.
- A galeria aceita no máximo 20 fotos e não permite que o anúncio permaneça sem foto quando há remoção individual.
- A cor é obrigatória e pertence à lista controlada pela aplicação; quilometragem é número inteiro não negativo; o preço deve ser positivo; placa, CEP e anos são validados no servidor.
- A consulta FIPE ocorre por rotas internas. Em indisponibilidade, o cache pode ser utilizado; para ônibus, o preenchimento manual de marca e modelo é permitido quando aplicável, sem selo FIPE.
- A marcação de venda exige valor positivo e data não futura. A reversão limpa data e valor de venda.
- Apenas o proprietário do anúncio pode editá-lo, alterar preço, vender, excluir, restaurar ou modificar fotos.
- O anúncio excluído logicamente não integra catálogo público e pode ser restaurado pelo proprietário em até 30 dias.
- A visualização do próprio vendedor não é contabilizada; visualizações repetidas no intervalo controlado são deduplicadas.
- Favoritos e conversas dependem de autenticação; não é permitido iniciar conversa com o próprio anúncio nem enviar mensagens para anúncio inativo.
- A denúncia exige motivo válido, descrição e usuário diferente do vendedor; há limitação de uso por usuário.
- A moderação exige conta administrativa e registra suas ações em auditoria.
