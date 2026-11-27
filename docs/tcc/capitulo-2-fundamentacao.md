# 2 FUNDAMENTAÇÃO TEÓRICA

## 2.1 MARKETPLACES E COMÉRCIO ELETRÔNICO

Marketplace é um modelo de plataforma digital que aproxima ofertantes e interessados em produtos ou serviços. No caso de veículos, a plataforma atua como meio de publicação, descoberta e contato, sem que a negociação financeira precise ocorrer dentro do sistema. Recursos como catálogo, filtros, fotos, favoritos e canais de comunicação reduzem o esforço de localizar ofertas compatíveis com a necessidade do usuário.

No RODAX, esse conceito é aplicado por meio de anúncios cadastrados por usuários, filtros de busca, paginação, favoritos, comparação e conversas vinculadas ao veículo. A aplicação não processa pagamentos nem formaliza compra e venda; tais funções permanecem fora do escopo implementado.

## 2.2 ENGENHARIA DE SOFTWARE E REQUISITOS

A engenharia de software organiza o desenvolvimento por meio de levantamento de necessidades, definição de requisitos, implementação, testes e manutenção. Requisitos funcionais descrevem ações que o sistema deve realizar, enquanto requisitos não funcionais tratam de propriedades como segurança, desempenho, usabilidade, compatibilidade e confiabilidade.

No RODAX, os requisitos são refletidos em rotas, controladores, serviços, views, migrations e testes automatizados. A separação permite rastrear a relação entre a funcionalidade solicitada e sua evidência técnica, apresentada no capítulo 4.

## 2.3 ARQUITETURA MVC

O padrão Model-View-Controller separa responsabilidades em três camadas principais. O modelo representa dados e regras de persistência; a view apresenta informações e formulários; o controlador recebe a requisição, coordena validações e seleciona a resposta. Essa organização favorece a manutenção e reduz o acoplamento entre interface e regras de negócio.

O RODAX utiliza uma adaptação leve desse padrão: `public/index.php` direciona as rotas, os controladores tratam as ações, os serviços concentram regras especializadas, o repositório executa a busca e as views PHP produzem o HTML.

## 2.4 PHP E BANCO DE DADOS RELACIONAL

PHP é uma linguagem voltada ao desenvolvimento web no lado do servidor. Em conjunto com MySQL ou MariaDB, permite receber dados de formulários, validar entradas, executar consultas parametrizadas e montar respostas HTML ou JSON. Bancos relacionais organizam informações em tabelas ligadas por chaves primárias e estrangeiras, preservando consistência entre entidades.

O RODAX usa PHP com PDO e MySQL/MariaDB. Usuários, anúncios, fotos, opcionais, conversas, favoritos, visualizações, denúncias e registros administrativos são persistidos em tabelas relacionadas. As migrations documentam a evolução do esquema.

## 2.5 SEGURANÇA DE APLICAÇÕES WEB E LGPD

Aplicações web devem validar dados recebidos, controlar autenticação e autorização, proteger operações sensíveis e evitar exposição desnecessária de informações. Entre os controles utilizados no RODAX estão tokens CSRF em operações POST, cookies de sessão com atributos de segurança, prepared statements, verificação de propriedade de recursos, limitação de taxa e validação de uploads.

A Lei Geral de Proteção de Dados Pessoais orienta o tratamento responsável de informações pessoais. No contexto do projeto, documentos, e-mails, telefones e mensagens devem ser utilizados somente para as finalidades do sistema, protegidos contra acesso não autorizado e mantidos sob responsabilidade do operador da aplicação. [PREENCHER: revisar com os orientadores a política de retenção e a base legal aplicável em eventual implantação pública.]

## 2.6 USABILIDADE E ACESSIBILIDADE

Usabilidade relaciona-se à capacidade de uma interface permitir que pessoas realizem tarefas com clareza, eficiência e satisfação. Acessibilidade busca assegurar que diferentes usuários, inclusive pessoas com deficiência, possam perceber, navegar e operar o sistema. Práticas relevantes incluem textos legíveis, contraste, rótulos em formulários, foco visível, navegação por teclado e estrutura semântica.

O RODAX possui tema claro e escuro, componentes de formulário, chips com inputs reais, landmarks, link de salto e foco perceptível. A validação prática com participantes, leitor de tela e ferramentas de medição permanece como etapa a ser registrada pelo grupo.

## 2.7 TABELA FIPE E INTEGRAÇÃO POR API

A referência FIPE é utilizada no mercado brasileiro como parâmetro de comparação de valor de veículos. Em aplicações web, uma interface de programação de aplicações (API) permite obter catálogos e valores de forma programática. Para reduzir dependência de disponibilidade externa e evitar chamadas repetidas, pode-se armazenar temporariamente respostas em cache.

No RODAX, as consultas FIPE são efetuadas pelo servidor, que disponibiliza rotas JSON internas ao formulário. O serviço implementado normaliza respostas, define timeout e armazena registros em `fipe_cache`. O código atual aponta para uma API v2 da Parallelum, não para BrasilAPI. [CONFIRMAR: alinhar a referência bibliográfica e o fornecedor efetivamente adotado na versão final.]
