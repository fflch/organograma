<?php

namespace App\Services;

use App\Models\Designacao;
use App\Models\Pessoa;
use App\Models\Setor;
use Illuminate\Support\Str;

/**
 * Monta os nós do organograma a partir da cópia local (setores + designacoes).
 * Nenhuma consulta ao replicado é feita aqui.
 */
class Organograma
{
    const ORDEM_PAPEL = ['chefe', 'vice', 'secretario', 'apoio', 'outro'];
    const ORDEM_VINCULO = ['Servidor', 'Docente'];

    public static function norm(?string $t): string
    {
        $t = Str::lower(Str::ascii($t ?? ''));
        return trim(preg_replace('/\s+/', ' ', $t));
    }

    public static function papel(?string $fnc): string
    {
        $f = mb_strtolower($fnc ?? '');
        if (Str::startsWith($f, ['chefe', 'ch depart', 'diretor'])) {
            return 'chefe';
        }
        if (Str::startsWith($f, ['vice ch', 'vice dir'])) {
            return 'vice';
        }
        if (Str::startsWith($f, 'sec depto')) {
            return 'secretario';
        }
        return 'outro';
    }

    /**
     * @return array{nos: array, gerado: ?string, sigla: ?string, fora: array}
     */
    public static function dados(): array
    {
        $tabela = config('organograma.tabela');
        $hoje = now()->toDateString();

        $setores = Setor::orderBy('codhieset')->get();
        $desig = Designacao::orderBy('codset')->orderBy('id')->get();

        $pessoas = [];
        $vistos = [];
        $fora = [];
        foreach ($desig as $p) {
            $g = $tabela[self::norm($p->nomfnc)] ?? null;
            // Só funções dos Anexos II/III (servidores). Funções docentes (Diretor, Ch. Depto., Vice,
            // CCP, CoC, comissões…) não aparecem. Um docente com função de servidor (ex.: Chefe Serviço III) aparece.
            if ($g === null) {
                $fora[$p->nomfnc] = true;
                continue;
            }
            // mesma vaga (mesmo codfncetr no setor) conta uma vez
            $chave = $p->codset . '|' . ($p->codfncetr ?? '');
            $conta = $g !== null && !isset($vistos[$chave]);
            $vistos[$chave] = true;

            $pp = self::papel($p->nomfnc);
            if ($g && $g[0] === 'III' && $pp === 'outro') {
                $pp = 'apoio';
            }
            $pessoas[$p->codset][] = [
                'codpes' => (string) $p->codpes,
                'nome' => $p->nompes,
                'funcao' => $p->nomfnc,
                'papel' => $pp,
                'desde' => $p->dtainivin?->toDateString(),
                'email' => $p->codema,
                'codfnc' => $p->codfncetr,
                'anexo' => $g[0] ?? null,
                'nivel' => $g[1] ?? null,
                'pct' => $g[2] ?? null,
                'conta' => $conta,
            ];
        }

        $equipe = [];
        // Docentes não aparecem na lista de pessoas do setor
        foreach (Pessoa::where('tipvinext', '<>', 'Docente')->orderBy('nompes')->get() as $p) {
            $equipe[$p->codset][] = [
                'codpes' => (string) $p->codpes,
                'nome' => $p->nompes,
                'vinculo' => $p->tipvinext,
                'funcao' => $p->nomfnc,
                'email' => $p->codema,
                'tel' => $p->numtelfmt,
            ];
        }
        $ordemVinculo = fn ($v) => ($i = array_search($v, self::ORDEM_VINCULO)) === false ? 99 : $i;
        foreach ($equipe as &$lista) {
            usort($lista, fn ($a, $b) => [$ordemVinculo($a['vinculo']), $a['nome'] ?? ''] <=> [$ordemVinculo($b['vinculo']), $b['nome'] ?? '']);
        }
        unset($lista);

        $codigos = $setores->pluck('codset')->flip();
        $nos = [];
        foreach ($setores as $s) {
            $dtadtv = $s->dtadtvset?->toDateString();
            $ativo = (!$dtadtv || $dtadtv > $hoje) && $s->stavalogn !== 'N';
            $pai = ($s->codsetspe && isset($codigos[$s->codsetspe]) && $s->codsetspe != $s->codset)
                ? (int) $s->codsetspe : null;

            $lista = $pessoas[$s->codset] ?? [];
            usort($lista, fn ($a, $b) => [array_search($a['papel'], self::ORDEM_PAPEL), $a['funcao'] ?? '', $a['nome'] ?? '']
                <=> [array_search($b['papel'], self::ORDEM_PAPEL), $b['funcao'] ?? '', $b['nome'] ?? '']);

            $nos[] = [
                'id' => (int) $s->codset,
                'pai' => $pai,
                'sigla' => $s->nomabvset,
                'nome' => $s->nomset,
                'tipo' => $s->tipset,
                'ativo' => $ativo,
                'desativado' => $dtadtv,
                'criado' => $s->dtacriset?->toDateString(),
                'email' => $s->codema,
                'tel' => $s->numtelref,
                'pessoas' => $lista,
                'equipe' => $equipe[$s->codset] ?? [],
            ];
        }

        $raiz = collect($nos)->first(fn ($n) => $n['pai'] === null && $n['tipo'] === 'Unidade') ?? ($nos[0] ?? null);
        $atualizado = Setor::max('updated_at');

        return [
            'nos' => $nos,
            'gerado' => $atualizado ? \Carbon\Carbon::parse($atualizado)->format('d/m/Y H:i') : null,
            'sigla' => $raiz['sigla'] ?? null,
            'fora' => array_keys($fora),
        ];
    }
}
