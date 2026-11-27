# 1 INTRODUÇÃO

O mercado de veículos usados exige que compradores e vendedores comparem informações técnicas, preço, condição, localização e histórico declarado antes de iniciar uma negociação. Nesse contexto, plataformas digitais contribuem para reunir anúncios, ampliar o alcance dos vendedores e facilitar a consulta de informações por potenciais compradores. O presente trabalho apresenta o RODAX, um marketplace de veículos desenvolvido como Trabalho de Conclusão do Curso Técnico em Informática do Colégio Senhor do Bonfim.

O sistema foi concebido para centralizar a publicação e a busca de anúncios de carros, motos, caminhões e ônibus. Entre seus recursos estão cadastro de usuários, anúncios com fotos, filtros de pesquisa, favoritos, mensagens, consulta FIPE, painel do vendedor, relatórios, moderação de denúncias e controles de segurança. A proposta busca aplicar conhecimentos de desenvolvimento web, banco de dados, requisitos, segurança e interface em uma solução funcional.

## 1.1 JUSTIFICATIVA

A escolha do tema decorre da relevância dos marketplaces digitais para a negociação de veículos e da oportunidade de aplicar, em um projeto integrado, conteúdos abordados no curso técnico. A busca por veículos envolve grande quantidade de dados, como preço, ano, quilometragem, localização, carroceria, opcionais e valor de referência. Uma plataforma organizada pode contribuir para que essas informações sejam apresentadas de forma comparável e compreensível.

O RODAX também permite exercitar requisitos reais de um sistema web: autenticação, autorização, persistência em banco de dados relacional, proteção contra entradas inválidas, envio de imagens, integração com serviço externo e responsividade. Assim, o desenvolvimento ultrapassa a construção de páginas estáticas e demonstra um fluxo completo de uso entre usuários, anúncios e administração.

## 1.2 PROBLEMA

Como desenvolver uma plataforma web de marketplace de veículos que permita publicar, localizar, comparar e acompanhar anúncios de diferentes tipos de veículos, oferecendo filtros, informações de referência FIPE, comunicação entre usuários e controles básicos de segurança?

## 1.3 OBJETIVOS

### 1.3.1 Objetivo geral

Desenvolver o RODAX, um marketplace web para divulgação e consulta de veículos, utilizando arquitetura MVC em PHP e banco de dados relacional.

### 1.3.2 Objetivos específicos

- Implementar cadastro e autenticação de usuários com validação de CPF ou CNPJ.
- Permitir criar, editar, pausar, vender, excluir e restaurar anúncios de veículos conforme regras de autorização.
- Organizar anúncios por tipo de veículo, incluindo carros, motos, caminhões e ônibus.
- Disponibilizar filtros de busca, ordenação, paginação, favoritos e comparação de anúncios.
- Integrar consulta de referência FIPE com cache e tratamento de indisponibilidade.
- Implementar mensagens entre interessado e anunciante, painel do vendedor e mecanismos de denúncia e moderação.
- Aplicar validações no servidor, proteção CSRF, consultas parametrizadas e controles de upload de imagens.

## 1.4 ORGANIZAÇÃO DO TRABALHO

Este trabalho está organizado em nove capítulos. O primeiro apresenta a introdução, justificativa, problema e objetivos. O segundo reúne os fundamentos teóricos. O terceiro descreve a metodologia e as tecnologias empregadas. O quarto apresenta o levantamento de requisitos. O quinto descreve o desenvolvimento do sistema. O sexto detalha o banco de dados. O sétimo apresenta os testes. O oitavo discute os resultados e limitações. Por fim, o nono capítulo apresenta a conclusão e os trabalhos futuros.
