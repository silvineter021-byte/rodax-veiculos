<?php
declare(strict_types=1);
namespace Rodax\Services;

final class ServiceCategoryCatalog {
    public const ITEMS=[
        'lavagem-higienizacao'=>['Lavagem e Higienização','Lavagem completa, lavagem a seco e higienização veicular para deixar seu carro sempre impecável.'],
        'estetica-automotiva'=>['Estética Automotiva','Mais brilho, proteção e cuidado para o seu veículo com serviços especializados de estética automotiva.'],
        'mecanica-automotiva'=>['Mecânica Automotiva','Revisão, freios, suspensão e tudo o que seu carro precisa para rodar com segurança.'],
        'funilaria-reparos'=>['Funilaria e Reparos','Reparo de lataria, pintura, arranhões e amassados para deixar seu carro como novo.'],
        'acessorios-automotivos'=>['Acessórios Automotivos','Personalize seu veículo com a instalação de acessórios que combinam com o seu estilo.'],
    ];

    public const DETAILS=[
        'lavagem-higienizacao'=>[
            'o_que_e'=>'Serviço de limpeza interna, externa ou completa do veículo. Conforme o pacote, pode incluir lavagem da carroceria, vidros, pneus, painéis e estofados, com produtos adequados para conservação.',
            'como_funciona'=>'A oficina remove a sujeira superficial, aplica shampoo automotivo e limpa carroceria, vidros e rodas. Na higienização detalhada, também trata painéis, carpetes e partes internas. O escopo deve ser combinado antes do atendimento.',
            'preco'=>'Como referência inicial, foram informadas faixas de R$ 30 a R$ 50 para lavagem simples e de R$ 80 a R$ 150 para opções completas ou com acabamento. O preço varia por cidade, tamanho do veículo e pacote; solicite orçamento à oficina.',
        ],
        'funilaria-reparos'=>[
            'o_que_e'=>'Reparo de danos na lataria, como amassados, riscos e avarias de colisão. Pequenos danos podem permitir técnicas localizadas; casos mais profundos podem exigir preparação e pintura.',
            'como_funciona'=>'O profissional avalia a avaria e define as etapas. O serviço pode incluir desamassamento, lixamento, preparação da superfície, repintura e acabamento. Peça que o orçamento detalhe as áreas e etapas incluídas.',
            'preco'=>'Referências informadas: pequenos amassados sem pintura a partir de R$ 150; reparos médios com pintura entre R$ 500 e R$ 1.500; danos estruturais podem superar R$ 2.000. O valor depende do dano e do veículo. A garantia, inclusive eventual prazo de 9 meses, deve ser confirmada diretamente com a oficina.',
        ],
        'estetica-automotiva'=>[
            'o_que_e'=>'Tratamento de proteção e acabamento da pintura para realçar o brilho e reduzir a exposição a sujeira e agentes ambientais. O resultado depende do estado da superfície, do produto e dos cuidados posteriores.',
            'como_funciona'=>'Pode envolver lavagem e descontaminação, correção de pequenas imperfeições, aplicação de produto protetor e polimento final. Confirme quais etapas e cuidados pós-serviço estão incluídos.',
            'preco'=>'A faixa de R$ 250 a R$ 800 foi informada como referência para cristalização; o tamanho do veículo e o estado da pintura podem alterar o orçamento. A duração de cerca de 4 horas e eventual garantia de 9 meses também são estimativas: confirme com a oficina.',
        ],
        'mecanica-automotiva'=>[
            'o_que_e'=>'Alinhamento e balanceamento ajudam a manter a direção estável e a reduzir vibrações e desgaste irregular dos pneus. A oficina também pode oferecer revisão, freios e suspensão.',
            'como_funciona'=>'No alinhamento, equipamentos medem e ajustam os ângulos das rodas. No balanceamento, pequenos contrapesos compensam diferenças de peso no conjunto roda e pneu. O diagnóstico determina se outros componentes precisam de atenção.',
            'preco'=>'Como referências informadas, alinhamento pode custar de R$ 80 a R$ 200 e balanceamento de R$ 50 a R$ 150. Valores variam conforme região, veículo e pacote; consulte a oficina para obter orçamento atualizado.',
        ],
        'acessorios-automotivos'=>[
            'o_que_e'=>'Instalação de acessórios e equipamentos para adaptar o veículo às preferências do proprietário, incluindo rádio, alto-falantes, amplificadores e outros componentes de áudio.',
            'como_funciona'=>'A oficina verifica o veículo e os equipamentos escolhidos, planeja as conexões e realiza a fixação, o isolamento dos fios e os testes do sistema. Compatibilidade e alterações elétricas devem ser esclarecidas antes do serviço.',
            'preco'=>'Foram informadas referências de R$ 150 a R$ 300 para instalações simples e de R$ 500 a R$ 1.500 ou mais para configurações avançadas. Equipamentos, complexidade e veículo influenciam o preço; solicite uma avaliação.',
        ],
    ];
}
