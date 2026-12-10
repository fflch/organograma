<?php

namespace App\Http\Controllers;

use App\Services\Organograma;

class IndexController extends Controller
{
    /** Organogramas: o principal é o dos funcionários; os outros mudam quem é contado nos cards. */
    const MODOS = [
        'funcionarios' => ['titulo' => 'Funcionários', 'vinculo' => 'Servidor'],
        'docentes' => ['titulo' => 'Docentes', 'vinculo' => 'Docente'],
        'estagiarios' => ['titulo' => 'Estagiários', 'vinculo' => 'Estagiário'],
    ];

    public function index(string $modo = 'funcionarios')
    {
        $cfg = self::MODOS[$modo];
        $dados = Organograma::ocultarPrivados(Organograma::dados($cfg['vinculo']));

        return view('index', [
            'modo' => $modo,
            'modos' => self::MODOS,
            'dados' => $dados,
            'sigla' => $dados['sigla'] ?? config('app.name'),
            'codund' => config('organograma.codund'),
        ]);
    }

    public function setor(string $sigla)
    {
        $dados = Organograma::ocultarPrivados(Organograma::dados());
        $setor = Organograma::setor($dados['nos'], $sigla);
        abort_if(!$setor, 404, 'Setor não encontrado');

        // URL canônica com a sigla exata
        if ($setor['sigla'] !== $sigla) {
            return redirect()->route('setor', $setor['sigla']);
        }

        return view('setor', [
            'n' => $setor,
            'gerado' => $dados['gerado'],
            'sigla' => $dados['sigla'] ?? config('app.name'),
        ]);
    }
}
