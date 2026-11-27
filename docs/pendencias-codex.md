# Pendências para o Codex (HTML / JS / PHP)

Este documento registra os ajustes em arquivos de marcação, lógica e scripts (.php, .html, .js) identificados durante a execução da **Fase 1 (Base e Componentes)** do redesenho visual do RODAX. Como o escopo da fase permite alterar exclusivamente arquivos `.css`, os itens abaixo devem ser implementados posteriormente no backend e frontend:

---

### 1. Marcação Semântica do Logo RODAX
- **Situação atual:** Em `views/layout.php`, o logo está estruturado como:
  ```html
  <a class="brand" href="/" aria-label="RODAX início"><span class="brand-mark">R</span>RODAX</a>
  ```
  Isso gera visualmente o texto "R RODAX" (um emblema "R" seguido da palavra completa "RODAX").
- **Ajuste necessário:** Para permitir coloração limpa onde a letra "R" é laranja (`#F26A1B` / `#FF7A2E`) e o restante "ODAX" é azul escuro (`#0B1F3A`) ou quase branco (`#EAF0F8`) no escuro sem duplicar o "R", atualizar a marcação para:
  ```html
  <a class="brand" href="/" aria-label="RODAX início">
    <span class="brand-mark">R</span><span class="brand-text">ODAX</span>
  </a>
  ```
  (Aplicar tanto no cabeçalho quanto no rodapé em `views/layout.php`).

---

### 2. Botão de Alternância de Tema (Modo Claro / Modo Escuro)
- **Situação atual:** O CSS já está 100% pronto para modo claro e escuro, respondendo a:
  - `@media (prefers-color-scheme: dark)` em `:root:not([data-theme="light"])`
  - `:root[data-theme="dark"]`
- **Ajuste necessário:**
  - Adicionar o botão/ícone de alternância de tema no cabeçalho (`views/layout.php` na `nav-actions`).
  - Adicionar script JS para salvar a preferência no `localStorage` e alternar o atributo `data-theme="dark"` / `data-theme="light"` no elemento `<html>` ou `<body>`.

---

### 3. Gaveta de Filtros no Celular (Mobile Drawer)
- **Situação atual:** No mobile, os formulários de busca e filtros dependem do fluxo vertical tradicional.
- **Ajuste necessário (Fase 2):**
  - Implementar o botão "Filtrar" no mobile e um modal/gaveta (`<dialog class="ui-drawer">` ou container com overlay e botão de fechar) com script JS para abrir e fechar sem enviar formulário acidentalmente.

---

### 4. Componente de Chips e Filtros Ativos
- **Situação atual:** O script `public/assets/js/chips.js` já transforma inputs em chips, e a folha `chips.css` padroniza o formato pílula com borda fina cinza, fundo claro, texto cinza e destaque suave em laranja com foco acessível.
- **Ajuste recomendado:**
  - Adicionar botão de "Limpar Filtros" ou tags com botão de remoção (`.chip--remove`) em listas de filtros ativos no catálogo de busca (`views/vehicles/index.php`).

---

### 5. Conta de Testes para Verificação de Telas Autenticadas
- **Situação atual:** Não foram fornecidas credenciais na solicitação (`e-mail ____ / senha ____`), portanto telas protegidas (como `/painel`, `/anunciar`, `/conversas`, `/admin`) foram mantidas como **não verificadas** em tempo de execução, preservando a regra de não criar contas ou enviar formulários.

---

### 6. Erro de Sintaxe Pré-existente no JavaScript (`app.js`)
- **Situação atual:** Ao carregar a página de busca/catálogo (`/veiculos`), o console do navegador acusa o seguinte erro:
  `Uncaught SyntaxError: Identifier 'searchForm' has already been declared (app.js:1)`
- **Ajuste necessário:** Remover a redeclaração duplicada de `const searchForm` no arquivo `public/assets/js/app.js` ou envelopar em escopo de bloco (`{ ... }`). Como o escopo da Fase 1 é estritamente restrito a arquivos `.css`, nenhuma alteração foi feita em arquivos `.js`.

