<?php

namespace App\Http\Controllers;

use App\Services\Organograma;
use Illuminate\Support\Facades\Gate;

class IndexController extends Controller
{
    public function index()
    {
        $dados = Organograma::dados();

        // nº USP e e-mail das pessoas só vão para a página de quem está logado e é admin (SENHAUNICA_ADMINS)
        if (!Gate::allows('admin')) {
            $oculta = fn ($p) => array_merge($p, ['codpes' => null, 'email' => null]);
            $dados['nos'] = array_map(function ($n) use ($oculta) {
                $n['pessoas'] = array_map($oculta, $n['pessoas']);
                $n['equipe'] = array_map($oculta, $n['equipe']);
                return $n;
            }, $dados['nos']);
        }

        return view('index', [
            'dados' => $dados,
            'sigla' => $dados['sigla'] ?? config('app.name'),
            'codund' => config('organograma.codund'),
        ]);
    }
}
