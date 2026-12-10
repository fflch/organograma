<?php

use Illuminate\Support\Facades\Schedule;

// Atualiza a cópia local do replicado uma vez por dia, de madrugada.
// Requer no cron do servidor: * * * * * cd /caminho/organograma && php artisan schedule:run >> /dev/null 2>&1
Schedule::command('organograma:atualizar')
    ->dailyAt(config('organograma.horario'))
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/organograma-atualizar.log'));
