# Pagamentos do RODAX Services

O RODAX não processa pagamentos reais. O checkout da demonstração utiliza exclusivamente `SimulatedGateway`, sem OAuth, webhooks, contas de recebimento ou integração com Mercado Pago.

Os únicos cartões aceitos são os cartões de teste documentados no código. O sistema não armazena, registra em log, retorna à sessão nem grava em cookies o número completo do cartão, CVV, validade ou nome impresso. Persistem somente método, bandeira, últimos quatro dígitos, tipo, parcelas, valor em centavos e estado.

Em ambiente de produção, o modo demonstrativo deve permanecer bloqueado, salvo quando `PAYMENTS_DEMO=1` for explicitamente configurado. Uma integração real é trabalho futuro e exigirá revisão de segurança, autenticação do fornecedor, webhooks autenticados, reconciliação, LGPD e testes próprios.
