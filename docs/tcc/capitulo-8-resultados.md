# 8 RESULTADOS E DISCUSSÃO

## 8.1 RESULTADOS DOS TESTES

Os testes automatizados confirmaram a execução das principais regras implementadas. A suíte de documentos validou CPF e CNPJ; as suítes de veículo e tipos verificaram campos numéricos, placas, cores, carrocerias, tração, opcionais e proteção contra troca de tipo; as suítes FIPE verificaram parâmetros, seleção, cache e indisponibilidade; e as suítes de segurança e moderação verificaram autorização, CSRF, upload e administração.

Após o ajuste da fixture de vendas para preencher a cor obrigatória, o conjunto foi reexecutado no banco isolado `rodax_test`: 17 suítes PHP foram aprovadas e a suíte HTTP também foi aprovada. Os resultados indicam que os fluxos cobertos pelos testes preservam as regras esperadas para o protótipo atual.

## 8.2 AVALIAÇÃO DE USABILIDADE

O sistema disponibiliza recursos de interface como tema claro e escuro, foco visível, navegação estruturada, campos rotulados, componentes de chips e adaptação a diferentes larguras. Esses elementos representam preparação técnica para uma interface mais acessível e responsiva.

Entretanto, não foi localizado no repositório um estudo formal de usabilidade com participantes. [PREENCHER: informar participantes, tarefas, taxa de sucesso, dificuldades observadas e nota SUS.] Sem essa evidência, não é possível afirmar quantitativamente o nível de usabilidade percebida.

## 8.3 LIMITAÇÕES

O RODAX constitui um protótipo funcional e apresenta limitações. Não foram implementados pagamentos, recuperação de senha, edição completa de perfil e fluxo de notificações para o usuário. A integração FIPE precisa de definição documental quanto ao fornecedor efetivamente utilizado. A validação visual com Lighthouse, navegadores, dispositivos físicos e tecnologias assistivas também não foi executada neste ciclo.

Além disso, a publicação pública exigiria configuração adequada de HTTPS, monitoramento, política de dados pessoais, gestão de e-mails e infraestrutura de produção. Essas limitações não impedem a demonstração acadêmica do sistema, mas delimitam seu estágio atual.
