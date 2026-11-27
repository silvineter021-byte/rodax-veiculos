# 6 BANCO DE DADOS

## 6.1 MODELO CONCEITUAL

O modelo conceitual deriva das migrations 001 a 014 e foi conferido no esquema `rodax_test`. A entidade central é `vehicles`, vinculada ao vendedor, às fotos, aos opcionais, às visualizações, aos favoritos, às conversas, ao histórico de preços, às denúncias e às ações de moderação. O código-fonte do diagrama encontra-se em `docs/tcc/diagramas/modelo-conceitual.mmd`.

```mermaid
erDiagram
  USERS ||--o{ VEHICLES : publica
  USERS ||--o{ FAVORITES : mantem
  USERS ||--o{ CONVERSATIONS : compra_ou_vende
  USERS ||--o{ MESSAGES : envia
  USERS ||--o{ PRICE_HISTORY : altera_preco
  USERS ||--o{ NOTIFICATIONS : recebe
  USERS ||--o{ MODERATION_REPORTS : denuncia_ou_revisa
  USERS ||--o{ MODERATION_ACTIONS : executa_ou_recebe
  VEHICLES ||--o{ VEHICLE_PHOTOS : possui
  VEHICLES ||--o{ VEHICLE_VIEWS : recebe
  VEHICLES ||--o{ FAVORITES : e_favoritado
  VEHICLES ||--o{ CONVERSATIONS : origina
  CONVERSATIONS ||--o{ MESSAGES : contem
  VEHICLES ||--o{ PRICE_HISTORY : possui
  VEHICLES ||--o{ MODERATION_REPORTS : e_denunciado
  VEHICLES ||--o{ MODERATION_ACTIONS : e_afetado
  VEHICLES ||--o{ VEHICLE_EQUIPMENTS : utiliza
  EQUIPMENT ||--o{ VEHICLE_EQUIPMENTS : compoe
  EQUIPMENT ||--o{ EQUIPMENT_VEHICLE_TYPES : restringe
```

## 6.2 MODELO LÓGICO E FÍSICO

O banco utiliza MySQL/MariaDB, codificação UTF-8 e tabelas InnoDB. As chaves primárias são predominantemente inteiros sem sinal de incremento automático; associações muitos-para-muitos empregam chaves primárias compostas. As chaves estrangeiras preservam integridade por `CASCADE`, `RESTRICT` ou `SET NULL`, conforme o domínio.

As migrations são aplicadas na ordem: `001_initial`, `002_auth`, `003_equipment`, `004_chat`, `005_favorites_alerts`, `006_equipment_completion`, `007_sales_and_views`, `008_equipment_catalog`, `009_vehicle_input_catalog`, `010_vehicle_features_legal_images`, `011_moderation`, `012_market_and_qr`, `013_vehicle_types` e `014_listing_management`. Existem scripts de reversão para as migrations 013 e 014. As migrations 013 e 014 foram verificadas no banco isolado de testes durante esta documentação.

As relações principais são: usuário–veículo (1:N), veículo–foto (1:N), veículo–equipamento (N:N), usuário–veículo favorito (N:N), veículo–conversa (1:N), conversa–mensagem (1:N), veículo–visualização (1:N), veículo–histórico de preço (1:N) e denúncia/ação de moderação vinculadas a veículo e usuários.

## 6.3 DICIONÁRIO DE DADOS

### `users`
| Coluna | Tipo | Descrição |
|---|---|---|
| id | bigint unsigned | Identificador da conta. |
| email | varchar(190) | E-mail único de autenticação. |
| password_hash | varchar(255) | Hash da senha. |
| account_type | enum('cpf','cnpj') | Tipo de documento. |
| document_number | varchar(14) | Documento único sem máscara. |
| full_name | varchar(160) | Nome completo ou razão/nome informado. |
| company_name | varchar(180) | Nome empresarial opcional. |
| phone | varchar(30) | Telefone informado. |
| city | varchar(100) | Cidade do usuário. |
| state_code | char(2) | Sigla da unidade federativa. |
| is_active | tinyint(1) | Indica conta ativa. |
| is_admin | tinyint(1) | Indica privilégio administrativo. |
| created_at | timestamp | Data de criação. |
| terms_accepted_version | varchar(30) | Versão aceita dos termos. |
| terms_accepted_at | datetime | Data e hora do aceite. |

### `vehicles`
| Coluna | Tipo | Descrição |
|---|---|---|
| id | bigint unsigned | Identificador do anúncio. |
| seller_id | bigint unsigned | Vendedor; referência a `users`. |
| category | enum | Tipo: carros, motos, caminhoes ou onibus. |
| make | varchar(100) | Marca. |
| model | varchar(150) | Modelo. |
| version | varchar(180) | Versão opcional. |
| year_make | smallint unsigned | Ano de fabricação. |
| year_model | smallint unsigned | Ano do modelo. |
| mileage | int unsigned | Quilometragem. |
| price | decimal(12,2) | Preço anunciado. |
| fipe_code | varchar(8) | Código FIPE opcional. |
| fipe_price | decimal(12,2) | Valor FIPE registrado. |
| fipe_reference_month | varchar(80) | Mês de referência FIPE. |
| fuel_type | varchar(40) | Combustível. |
| transmission | varchar(40) | Câmbio. |
| traction_axles | varchar(30) | Tração ou eixos compatíveis. |
| body_type | varchar(60) | Carroceria. |
| color | varchar(50) | Cor obrigatória. |
| doors | tinyint unsigned | Número de portas. |
| description | text | Descrição do anúncio. |
| city | varchar(100) | Cidade do veículo. |
| state_code | char(2) | UF do veículo. |
| cep | char(8) | CEP. |
| license_plate | char(7) | Placa sem máscara. |
| plate_final_digit | tinyint unsigned | Final da placa. |
| single_owner | tinyint(1) | Declaração de único dono. |
| ipva_paid | tinyint(1) | Declaração de IPVA pago. |
| licensed | tinyint(1) | Declaração de licenciamento. |
| revisions_current | tinyint(1) | Declaração de revisões em dia. |
| owner_manual | tinyint(1) | Declaração de manual disponível. |
| spare_key | tinyint(1) | Declaração de chave reserva. |
| accepts_trade | tinyint(1) | Aceita troca. |
| accepts_financing | tinyint(1) | Aceita financiamento. |
| status | enum | Situação: active, paused, sold ou deleted. |
| data_venda | date | Data da venda. |
| valor_venda | decimal(12,2) | Valor final da venda. |
| created_at | timestamp | Publicação. |
| updated_at | timestamp | Última atualização. |
| deleted_at | datetime | Momento da exclusão lógica. |
| previous_status | enum | Estado anterior à exclusão. |

### Tabelas de catálogo e associação
| Tabela | Coluna | Tipo | Descrição |
|---|---|---|---|
| body_styles | id | bigint unsigned | Identificador da carroceria. |
| body_styles | vehicle_type | enum | Tipo de veículo compatível. |
| body_styles | name | varchar(120) | Nome da carroceria. |
| body_styles | slug | varchar(140) | Identificador textual por tipo. |
| body_styles | sort_order | smallint unsigned | Ordem de exibição. |
| transmission_options | id | smallint unsigned | Identificador de opção de câmbio. |
| transmission_options | name | varchar(40) | Nome do câmbio. |
| transmission_options | sort_order | smallint unsigned | Ordem de exibição. |
| equipment | id | bigint unsigned | Identificador do opcional. |
| equipment | category | varchar(80) | Categoria original do opcional. |
| equipment | display_group | varchar(100) | Grupo de apresentação. |
| equipment | name | varchar(120) | Nome do opcional. |
| equipment | slug | varchar(140) | Identificador único. |
| equipment | is_active | tinyint(1) | Indica disponibilidade. |
| equipment | created_at | timestamp | Criação do catálogo. |
| equipment_vehicle_types | equipment_id | bigint unsigned | Opcional associado. |
| equipment_vehicle_types | vehicle_type | enum | Tipo restrito: motos, caminhoes ou onibus. |
| vehicle_equipments | vehicle_id | bigint unsigned | Veículo associado. |
| vehicle_equipments | equipment_id | bigint unsigned | Opcional associado. |

### Tabelas operacionais
| Tabela | Coluna | Tipo | Descrição |
|---|---|---|---|
| vehicle_photos | id | bigint unsigned | Identificador da foto. |
| vehicle_photos | vehicle_id | bigint unsigned | Veículo da foto. |
| vehicle_photos | path | varchar(500) | Caminho da imagem principal. |
| vehicle_photos | thumbnail_path | varchar(500) | Caminho da miniatura. |
| vehicle_photos | large_path | varchar(500) | Caminho da imagem ampliada. |
| vehicle_photos | width, height | smallint unsigned | Dimensões originais. |
| vehicle_photos | large_width, large_height | smallint unsigned | Dimensões da versão ampliada. |
| vehicle_photos | is_primary | tinyint(1) | Indica foto de capa. |
| vehicle_photos | position | smallint unsigned | Ordem na galeria. |
| vehicle_views | id | bigint unsigned | Identificador da visualização. |
| vehicle_views | vehicle_id | bigint unsigned | Veículo visualizado. |
| vehicle_views | viewer_key | char(64) | Chave anonimizada do visualizador. |
| vehicle_views | viewed_at | datetime | Última visualização registrada. |
| vehicle_views | origin | varchar(20) | Origem, inclusive QR Code. |
| vehicle_views | hit_count | int unsigned | Total de visualizações deduplicadas. |
| vehicle_views | qr_hit_count | int unsigned | Total originado por QR Code. |
| price_history | id | bigint unsigned | Identificador do histórico. |
| price_history | vehicle_id | bigint unsigned | Veículo alterado. |
| price_history | old_price, new_price | decimal(12,2) | Valores anterior e novo. |
| price_history | changed_by | bigint unsigned | Usuário responsável. |
| price_history | created_at | timestamp | Data da alteração. |
| favorites | user_id, vehicle_id | bigint unsigned | Chave composta de favorito. |
| favorites | created_at | timestamp | Data de criação. |
| conversations | id | bigint unsigned | Identificador da conversa. |
| conversations | vehicle_id | bigint unsigned | Anúncio relacionado. |
| conversations | buyer_id, seller_id | bigint unsigned | Participantes. |
| conversations | last_message_at | datetime | Última mensagem. |
| conversations | created_at | timestamp | Criação da conversa. |
| messages | id | bigint unsigned | Identificador da mensagem. |
| messages | conversation_id, sender_id | bigint unsigned | Conversa e remetente. |
| messages | body | text | Conteúdo da mensagem. |
| messages | read_at | datetime | Momento da leitura. |
| messages | created_at | timestamp | Envio. |

### Tabelas de apoio, segurança e moderação
| Tabela | Coluna | Tipo | Descrição |
|---|---|---|---|
| fipe_cache | cache_key | char(64) | Chave de cache. |
| fipe_cache | source_url | varchar(800) | Identificador ou endereço da fonte. |
| fipe_cache | response_json | mediumtext | Resposta serializada. |
| fipe_cache | expires_at | datetime | Expiração do cache. |
| login_attempts | id | bigint unsigned | Identificador da tentativa. |
| login_attempts | email_key | char(64) | Chave do e-mail para limitação. |
| login_attempts | attempted_at | datetime | Momento da tentativa. |
| notifications | id | bigint unsigned | Identificador da notificação. |
| notifications | user_id | bigint unsigned | Destinatário. |
| notifications | type | varchar(50) | Categoria da notificação. |
| notifications | data_json | longtext | Dados serializados. |
| notifications | read_at | datetime | Leitura. |
| notifications | created_at | timestamp | Criação. |
| moderation_reports | id | bigint unsigned | Identificador da denúncia. |
| moderation_reports | vehicle_id, reporter_id | bigint unsigned | Veículo e denunciante. |
| moderation_reports | reason | varchar(40) | Motivo selecionado. |
| moderation_reports | details | text | Detalhamento informado. |
| moderation_reports | status | enum | Situação da denúncia. |
| moderation_reports | resolution_note | text | Nota da decisão. |
| moderation_reports | reviewed_by | bigint unsigned | Administrador revisor. |
| moderation_reports | created_at, updated_at | timestamp | Auditoria temporal. |
| moderation_actions | id | bigint unsigned | Identificador da ação. |
| moderation_actions | actor_id, target_user_id | bigint unsigned | Autor e usuário afetado. |
| moderation_actions | vehicle_id, report_id | bigint unsigned | Veículo e denúncia relacionados. |
| moderation_actions | action | varchar(40) | Tipo da ação. |
| moderation_actions | reason | varchar(1000) | Justificativa. |
| moderation_actions | created_at | timestamp | Registro da ação. |
