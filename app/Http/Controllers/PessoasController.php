<?php

namespace App\Http\Controllers;

use App\Models\Designacao;
use App\Models\Pessoa;
use App\Services\Organograma;
use Illuminate\Support\Collection;

/**
 * Listas públicas de pessoas da unidade (só setores ativos; só e-mails @usp.br).
 * /pessoas/{lista} traz a unidade toda; /pessoas/{lista}/{sigla} só um setor.
 */
class PessoasController extends Controller
{
    const LISTAS = [
        'funcionarios' => ['titulo' => 'Funcionários', 'vinculo' => 'Servidor'],
        'chefes' => ['titulo' => 'Chefes administrativos'],
        'chefes-departamento' => ['titulo' => 'Chefes de departamento'],
        'docentes' => ['titulo' => 'Docentes', 'vinculo' => 'Docente'],
        'estagiarios' => ['titulo' => 'Estagiários', 'vinculo' => 'Estagiário'],
        'docentes-aposentados' => ['titulo' => 'Docentes aposentados', 'vinculo' => 'Docente Aposentado'],
    ];

    public function lista(string $lista, ?string $sigla = null)
    {
        abort_unless(isset(self::LISTAS[$lista]), 404);
        $cfg = self::LISTAS[$lista];
        $setores = collect(Organograma::dados()['nos'])->keyBy('id');

        $setor = null;
        if ($sigla !== null) {
            $setor = $setores->first(fn ($n) => mb_strtolower($n['sigla']) === mb_strtolower($sigla));
            abort_if(!$setor, 404, 'Setor não encontrado');
            if ($setor['sigla'] !== $sigla) {
                return redirect()->route('pessoas', [$lista, $setor['sigla']]);
            }
        }

        // "Chefes administrativos": chefias de servidor (Anexo II), secretarias de departamento e os
        // servidores listados em organograma.chefes_administrativos_extra. Só servidores (um docente fica de fora).
        $servidores = Pessoa::where('tipvinext', 'Servidor')->pluck('codpes')->flip();
        $extra = array_flip(config('organograma.chefes_administrativos_extra', []));
        $todas = match ($lista) {
            'chefes' => $this->designados($setores,
                fn ($d, $g) => $servidores->has($d->codpes) && (
                    ($g !== null && $g[0] === 'II')
                    || Organograma::papel($d->nomfnc) === 'secretario'
                    || isset($extra[(string) $d->codpes])
                ), 'Servidor'),
            'chefes-departamento' => $this->designados($setores,
                fn ($d) => in_array(Organograma::papel($d->nomfnc), ['chefe', 'vice'])
                    && ($setores[$d->codset]['tipo'] ?? null) === 'Departamento de Ensino', 'Docente'),
            default => $this->vinculados($setores, $cfg['vinculo']),
        };

        // setores que têm alguém nesta lista (para o filtro)
        $comGente = $todas->flatMap(fn ($p) => $p['setores'])->unique('id')
            ->sortBy(fn ($s) => $s['sigla'])->values();

        $linhas = $setor
            ? $todas->filter(fn ($p) => collect($p['setores'])->contains('id', $setor['id']))
                // num setor, quem chefia vem primeiro
                ->sortBy(fn ($p) => [$p['ordem'][$setor['id']] ?? 9, Organograma::norm($p['nome'])])->values()
            : $todas;

        return view('pessoas', [
            'lista' => $lista,
            'titulo' => $cfg['titulo'],
            'linhas' => $linhas,
            'listas' => self::LISTAS,
            'setor' => $setor,
            'setores' => $comGente,
            'sigla' => $setores->first(fn ($n) => $n['pai'] === null && $n['tipo'] === 'Unidade')['sigla'] ?? config('app.name'),
        ]);
    }

    /**
     * Funções de chefia (chefe/vice/secretaria) por setor e pessoa, para os selos e a ordem na lista.
     * @return array<string, array{fnc: string[], ordem: int}>  chave "codset|codpes"
     */
    private function chefias(): array
    {
        $ordem = ['chefe' => 0, 'vice' => 1, 'secretario' => 2];
        $r = [];
        foreach (Designacao::all() as $d) {
            $papel = Organograma::papel($d->nomfnc);
            if (!isset($ordem[$papel])) {
                continue;
            }
            $k = $d->codset . '|' . $d->codpes;
            $r[$k]['fnc'][] = $d->nomfnc;
            $r[$k]['ordem'] = min($r[$k]['ordem'] ?? 9, $ordem[$papel]);
        }
        return $r;
    }

    /** Pessoas de um vínculo; uma linha por pessoa, com todos os setores dela. */
    private function vinculados(Collection $setores, string $vinculo): Collection
    {
        $chefias = $this->chefias();
        return Pessoa::where('tipvinext', $vinculo)->orderBy('nompes')->get()
            ->filter(fn ($p) => $setores->has($p->codset))
            ->groupBy('codpes')
            ->map(function ($g) use ($setores, $chefias) {
                $sets = $g->map(fn ($p) => $setores[$p->codset])->unique('id')->values()->all();
                $selos = [];
                $ordem = [];
                foreach ($sets as $s) {
                    $c = $chefias[$s['id'] . '|' . $g->first()->codpes] ?? null;
                    if ($c) {
                        $selos[$s['id']] = array_values(array_unique($c['fnc']));
                        $ordem[$s['id']] = $c['ordem'];
                    }
                }
                return [
                    'nome' => $g->first()->nompes,
                    'funcao' => $g->pluck('nomfnc')->filter()->unique()->implode(' · '),
                    'email' => Organograma::emailUsp($g->pluck('codema')->filter()->first()),
                    'tel' => $g->pluck('numtelfmt')->filter()->first(),
                    'setores' => $sets,
                    'selos' => $selos,
                    'ordem' => $ordem,
                ];
            })->values();
    }

    /** Designações que passam no filtro; uma linha por função e setor. Telefone vem do vínculo $vinculoTel. */
    private function designados(Collection $setores, callable $filtro, string $vinculoTel): Collection
    {
        $tabela = config('organograma.tabela');
        $tel = Pessoa::where('tipvinext', $vinculoTel)->whereNotNull('numtelfmt')->pluck('numtelfmt', 'codpes');
        $ordem = ['chefe' => 0, 'vice' => 1];
        return Designacao::all()
            ->filter(fn ($d) => $setores->has($d->codset) && $filtro($d, $tabela[Organograma::norm($d->nomfnc)] ?? null))
            ->map(fn ($d) => [
                'nome' => $d->nompes,
                'funcao' => $d->nomfnc,
                'email' => Organograma::emailUsp($d->codema),
                'tel' => $tel[$d->codpes] ?? null,
                'setores' => [$setores[$d->codset]],
                'selos' => [],
                'ordem' => [$d->codset => $ordem[Organograma::papel($d->nomfnc)] ?? 9],
            ])
            ->sortBy(fn ($p) => [Organograma::norm($p['nome']), $p['funcao']])
            ->values();
    }
}
