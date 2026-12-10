<?php

return [
    // Unidade cujo organograma é copiado do replicado (8 = FFLCH)
    'codund' => (int) env('ORGANOGRAMA_CODUND', 8),

    // Horário diário da atualização automática (php artisan schedule:run precisa estar no cron)
    'horario' => env('ORGANOGRAMA_HORARIO', '03:00'),

    // Conexão com o replicado (uspdev/replicado). Lida aqui para funcionar também com config:cache.
    'replicado' => [
        'host' => env('REPLICADO_HOST'),
        'port' => env('REPLICADO_PORT'),
        'database' => env('REPLICADO_DATABASE'),
        'username' => env('REPLICADO_USERNAME'),
        'password' => env('REPLICADO_PASSWORD'),
        'sybase' => (bool) env('REPLICADO_SYBASE', true),
        'pathlog' => env('REPLICADO_PATHLOG', storage_path('logs/replicado.log')),
    ],

    // Anexos II e III (DRH/USP): função -> [anexo, nível, % da gratificação de Reitor]
    // Chaves normalizadas (minúsculas, sem acento, espaços simples) como em LOCALIZAPESSOA.nomfnc
    'tabela' => [
        'chefe divisao iii' => ['II', 4, 40.0],
        'chefe divisao ii' => ['II', 5, 35.0],
        'chefe divisao i' => ['II', 8, 20.0],
        'chefe servico iii' => ['II', 8, 20.0],
        'chefe servico ii' => ['II', 9, 18.0],
        'chefe servico i' => ['II', 10, 15.0],
        'chefe secao iii' => ['II', 9, 18.0],
        'chefe secao ii' => ['II', 10, 15.0],
        'chefe secao i' => ['II', 11, 10.0],
        'chefe setor ii' => ['II', 11, 10.0],
        'chefe setor i' => ['II', 12, 7.5],
        'assist gestao iv' => ['III', 4, 40.0],
        'assist gestao iii' => ['III', 7, 25.0],
        'assist gestao ii' => ['III', 8, 20.0],
        'assist gestao i' => ['III', 10, 15.0],
        'assist exec iv' => ['III', 7, 25.0],
        'assist exec iii' => ['III', 8, 20.0],
        'assist exec ii' => ['III', 10, 15.0],
        'assist exec i' => ['III', 11, 10.0],
        'sec depto ens usp' => ['III', 10, 15.0],
    ],

    // Além das chefias (Anexo II) e das secretarias de departamento, entram em "Chefes administrativos"
    // estes servidores (codpes): Miraldo, Nelson e Dayane (assistentes da Diretoria).
    'chefes_administrativos_extra' => array_filter(array_map('trim', explode(',',
        env('ORGANOGRAMA_CHEFES_ADM_EXTRA', '3054138,1463002,3317068')))),
];
