# 7 TESTES

## 7.1 PLANO DE TESTES

Os testes existentes combinam testes de unidade e integração por scripts PHP, regressões de apresentação e teste HTTP do servidor embutido. A regra de isolamento está em `tests/isolation.php`: em execução de teste, a classe `Database` direciona a conexão para `rodax_test`, não para o banco principal. As fixtures são inseridas com marcadores temporários e removidas ao final dos testes quando a suíte alcança sua etapa de limpeza.

| Requisito | Teste ou suíte correspondente |
|---|---|
| RF01 e RNF01 | `tests/document_validation.php` |
| RF03, RF05 e regras de cadastro | `tests/vehicle_regression.php`, `tests/vehicle_types.php` |
| RF04 e RF16 | `tests/search_regression.php`, `tests/discovery.php` |
| RF06 e RNF08 | `tests/fipe_request_validation.php`, `tests/fipe_selection.php`, `tests/fipe_service.php` |
| RF07 e fotos | `tests/listing_management.php`, `tests/image_processor.php` |
| RF08 e RF09 | `tests/sales_regression.php` |
| RF11 e RNF04 | `tests/security_access.php`, `tests/seller_features.php` |
| RF14 e RF15 | `tests/moderation_regression.php` |
| RNF03, RNF05 e cabeçalhos | `tests/security_http.ps1` |
| Interface | `tests/chips.php`, `tests/home_presentation.php`, `tests/ui_theme.cjs` |

## 7.2 TESTES FUNCIONAIS E AUTOMATIZADOS

Em 23 de novembro de 2026, foi executado o comando abaixo após confirmar a existência do banco isolado `rodax_test`:

```powershell
$env:RODAX_TEST_MODE='1'
Get-ChildItem tests\*.php | Where-Object { $_.Name -ne 'isolation.php' } |
  Sort-Object Name | ForEach-Object { & 'C:\xampp\php\php.exe' -d extension=php_gd.dll $_.FullName }
.\tests\security_http.ps1
```

As 17 suítes PHP foram concluídas com sucesso e a suíte HTTP também foi aprovada. A suíte `sales_regression.php` inclui 23 cenários concluídos com êxito, cobrindo venda com valor diferente do anunciado, recusa de data futura, reversão, visualizações deduplicadas, totais de semana/mês/ano, permissões e limite de mensagens. Antes da execução final, sua fixture foi ajustada para preencher a cor obrigatória do veículo.

As suítes aprovadas cobriram, entre outros pontos, validações de CPF/CNPJ, filtros e paginação, cache e indisponibilidade FIPE, processamento de imagens, termos, exclusão lógica e fotos, moderação, autorização, painel do vendedor, tipos de veículo e recursos HTTP de segurança.

## 7.3 TESTES DE SEGURANÇA

Os testes aprovados verificaram controle de acesso a recursos de terceiros, incluindo alteração de anúncio, folha com QR Code, conversas e fotos; verificaram bloqueio de CSRF inválido em ação de moderação; e verificaram upload inválido. A suíte `security_http.ps1` confirmou cabeçalhos de segurança, bloqueio de arquivos privados e comportamento do logout por GET e POST. Os resultados são consistentes com a documentação em `docs/seguranca.md`, que ainda classifica como parciais a revisão integral de escapes e a CSP em modo bloqueante.

## 7.4 DESEMPENHO E ACESSIBILIDADE

Não foram executadas medições com Lighthouse nem avaliação assistiva manual nesta atividade, pois o uso do navegador não foi autorizado. [PREENCHER: informar notas do Lighthouse antes e depois para desempenho, acessibilidade, práticas recomendadas e SEO.] [PREENCHER: registrar avaliação por teclado, leitor de tela, navegadores e tamanhos de tela.]

## 7.5 TESTE DE USABILIDADE

O repositório não contém evidência de estudo formal de usabilidade com participantes. [PREENCHER: informar quantidade e perfil dos participantes, tarefas propostas, taxa de conclusão, observações e nota SUS.] Recomenda-se incluir tarefas de busca, cadastro, publicação, favoritar, iniciar conversa, marcar venda e recuperar anúncio excluído.
