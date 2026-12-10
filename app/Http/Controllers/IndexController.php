<?php

namespace App\Http\Controllers;

use App\Services\Organograma;
use Illuminate\Support\Facades\Gate;

class IndexController extends Controller
{
    public function index()
    {
        $dados = Organograma::dados();

        // nº USP só vai para a página de quem está logado e é admin (SENHAUNICA_ADMINS)
        if (!Gate::allows('admin')) {
            $dados['nos'] = array_map(function ($n) {
                $n['pessoas'] = array_map(fn ($p) => array_merge($p, ['codpes' => null]), $n['pessoas']);
                $n['equipe'] = array_map(fn ($p) => array_merge($p, ['codpes' => null]), $n['equipe']);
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
