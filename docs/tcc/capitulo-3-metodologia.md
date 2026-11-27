# 3 METODOLOGIA

## 3.1 TIPO DE PESQUISA

O trabalho caracteriza-se como pesquisa aplicada, pois desenvolve uma solução tecnológica para um problema delimitado: a organização de anúncios e a interação entre participantes de um marketplace de veículos. Quanto aos procedimentos, envolve levantamento de requisitos, modelagem de dados, implementação incremental e testes de software.

## 3.2 PROCESSO DE DESENVOLVIMENTO

O desenvolvimento ocorreu de forma incremental. Inicialmente, foram definidos cadastro de usuários, anúncios, fotos, pesquisa e autenticação. Em seguida, foram adicionados recursos de opcionais, favoritos, conversas, vendas, painel do vendedor, FIPE, moderação, tipos de veículo, componentes de interface e controles de segurança. As alterações estruturais do banco foram registradas em migrations numeradas, o que permite reproduzir o esquema.

Cada funcionalidade foi avaliada por validações no servidor e, quando disponível, por testes automatizados. O banco `rodax_test` foi separado do banco principal para a execução das suítes, reduzindo o risco de alteração em dados de uso.

## 3.3 FERRAMENTAS E TECNOLOGIAS

| Categoria | Tecnologia ou recurso | Finalidade |
|---|---|---|
| Linguagem | PHP | Implementação do servidor, controladores, serviços e views. |
| Banco de dados | MySQL/MariaDB | Persistência relacional de contas, anúncios e demais entidades. |
| Servidor local | XAMPP e servidor embutido do PHP | Execução local durante o desenvolvimento. |
| Interface | HTML, CSS e JavaScript locais | Estrutura, apresentação responsiva, tema e interações. |
| Gráficos | Chart.js local | Exibição de gráfico no painel do vendedor. |
| Integração | Serviço FIPE via HTTP com cURL | Consulta de referências de veículos. |
| Testes | Scripts PHP, PowerShell e Node.js | Verificação de regras, segurança e componentes. |

## 3.4 PROCEDIMENTOS DE AVALIAÇÃO

Os procedimentos de avaliação incluíram teste de sintaxe, testes automatizados de regras de negócio e testes HTTP de segurança. Foram exercitados validação de documentos, busca, FIPE, upload, tipos de veículo, autorização, moderação, venda e interface. A execução mais recente registrou 17 suítes PHP aprovadas e uma suíte HTTP aprovada, utilizando exclusivamente `rodax_test`.

Ainda são necessários procedimentos complementares para uma avaliação completa: inspeção com leitores de tela, medições de desempenho, testes em navegadores e dispositivos físicos e teste de usabilidade com participantes. [PREENCHER: informar planejamento e resultados da avaliação com usuários.]
