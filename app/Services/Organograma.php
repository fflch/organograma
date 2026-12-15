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

    /** Só e-mails institucionais (@usp.br) são expostos; os demais viram null. */
    public static function emailUsp(?string $e): ?string
    {
        $e = trim($e ?? '');
        return Str::endsWith(Str::lower($e), '@usp.br') ? $e : null;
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
     * $vinculo: quem entra em "Pessoas do setor" (Servidor, Docente ou Estagiário).
     * Com Docente, entram também as designações de chefe/vice de departamento (funções docentes).
     *
     * @return array{nos: array, gerado: ?string, sigla: ?string, fora: array}
     */
    public static function dados(string $vinculo = 'Servidor'): array
    {
        $tabela = config('organograma.tabela');
        $hoje = now()->toDateString();

        $setores = Setor::orderBy('codhieset')->get();
        $desig = Designacao::orderBy('codset')->orderBy('id')->get();

        // docente (e não servidor) com função de servidor: aparece no cargo, mas não é funcionário e não soma %
        $docentes = Pessoa::where('tipvinext', 'Docente')->pluck('codpes')->flip();
        $servidores = Pessoa::where('tipvinext', 'Servidor')->pluck('codpes')->flip();

        $pessoas = [];
        $vistos = [];
        $fora = [];
        foreach ($desig as $p) {
            $g = $tabela[self::norm($p->nomfnc)] ?? null;
            // Só funções dos Anexos II/III (servidores). Funções docentes (Diretor, Ch. Depto., Vice,
            // CCP, CoC, comissões…) não aparecem. Um docente com função de servidor (ex.: Chefe Serviço III) aparece.
            // Exceção: o Diretor da unidade aparece como chefe, mas sem % (não está nos anexos, não soma).
            $ehDiretor = Str::startsWith(self::norm($p->nomfnc), 'diretor');
            $chefiaDocente = $vinculo === 'Docente' && in_array(self::papel($p->nomfnc), ['chefe', 'vice']);
            if ($g === null && !$ehDiretor && !$chefiaDocente) {
                $fora[$p->nomfnc] = true;
                continue;
            }
            $ehDocente = isset($docentes[$p->codpes]) && !isset($servidores[$p->codpes]);

            $pp = self::papel($p->nomfnc);
            if ($g && $g[0] === 'III' && $pp === 'outro') {
                $pp = 'apoio';
            }
            if ($ehDocente) {
                $g = null;
            }

            // mesma vaga (mesmo codfncetr no setor) conta uma vez
            $chave = $p->codset . '|' . ($p->codfncetr ?? '');
            $conta = $g !== null && !isset($vistos[$chave]);
            if ($conta) {
                $vistos[$chave] = true;
            }
            $pessoas[$p->codset][] = [
                'codpes' => (string) $p->codpes,
                'nome' => $p->nompes,
                'funcao' => $p->nomfnc,
                'papel' => $pp,
                'desde' => $p->dtainivin?->toDateString(),
                'email' => self::emailUsp($p->codema),
                'codfnc' => $p->codfncetr,
                'anexo' => $g[0] ?? null,
                'nivel' => $g[1] ?? null,
                'pct' => $g[2] ?? null,
                'conta' => $conta,
                'docente' => $ehDocente,
            ];
        }

        $equipe = [];
        // Na lista de pessoas do setor só entram servidores (docentes, estagiários e aposentados têm páginas próprias)
        foreach (Pessoa::where('tipvinext', $vinculo)->orderBy('nompes')->get() as $p) {
            $equipe[$p->codset][] = [
                'codpes' => (string) $p->codpes,
                'nome' => $p->nompes,
                'vinculo' => $p->tipvinext,
                'funcao' => $p->nomfnc,
                'email' => self::emailUsp($p->codema),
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

        // Setores desativados não aparecem em lugar nenhum. Um ativo cujo superior foi removido fica sem pai
        // (a página liga na raiz).
        $nos = array_values(array_filter($nos, fn ($n) => $n['ativo']));
        $ativos = array_flip(array_column($nos, 'id'));
        foreach ($nos as &$n) {
            if ($n['pai'] !== null && !isset($ativos[$n['pai']])) {
                $n['pai'] = null;
            }
        }
        unset($n);

        $raiz = collect($nos)->first(fn ($n) => $n['pai'] === null && $n['tipo'] === 'Unidade') ?? ($nos[0] ?? null);
        $atualizado = Setor::max('updated_at');

        return [
            'nos' => $nos,
            'gerado' => $atualizado ? \Carbon\Carbon::parse($atualizado)->format('d/m/Y H:i') : null,
            'sigla' => $raiz['sigla'] ?? null,
            'fora' => array_keys($fora),
        ];
    }

    /**
     * nº USP e e-mail das pessoas só vão para quem está logado e é admin (SENHAUNICA_ADMINS).
     * As % de gratificação (e o anexo e o nível, que levam a elas) só vão para quem está logado.
     */
    public static function ocultarPrivados(array $dados): array
    {
        if (\Illuminate\Support\Facades\Gate::allows('admin')) {
            return $dados;
        }
        $oculta = fn ($p) => array_merge($p, ['codpes' => null, 'email' => null]);
        $semPct = auth()->check() ? [] : ['anexo' => null, 'nivel' => null, 'pct' => null, 'conta' => false];
        $dados['nos'] = array_map(function ($n) use ($oculta, $semPct) {
            $n['pessoas'] = array_map(fn ($p) => array_merge($oculta($p), $semPct), $n['pessoas']);
            $n['equipe'] = array_map($oculta, $n['equipe']);
            return $n;
        }, $dados['nos']);
        return $dados;
    }

    /**
     * Um setor (pela sigla, sem diferenciar maiúsculas) com superiores, subordinados e somas de %.
     * Σ do ramo = o próprio setor + todos os subordinados ativos (sem os filtros da página principal).
     */
    public static function setor(array $nos, string $sigla): ?array
    {
        $porId = [];
        $filhos = [];
        foreach ($nos as $n) {
            $porId[$n['id']] = $n;
            if ($n['pai'] !== null) {
                $filhos[$n['pai']][] = $n['id'];
            }
        }
        $alvo = collect($nos)->first(fn ($n) => mb_strtolower($n['sigla'] ?? '') === mb_strtolower($sigla));
        if (!$alvo) {
            return null;
        }

        $proprio = function (array $n, string $anexo) {
            return array_sum(array_map(fn ($p) => $p['pct'],
                array_filter($n['pessoas'], fn ($p) => $p['conta'] && $p['anexo'] === $anexo)));
        };
        $ramo = function (int $id) use (&$ramo, $porId, $filhos, $proprio) {
            $n = $porId[$id];
            $r = ['II' => $proprio($n, 'II'), 'III' => $proprio($n, 'III')];
            foreach ($filhos[$id] ?? [] as $f) {
                if ($porId[$f]['ativo']) {
                    $rf = $ramo($f);
                    $r['II'] += $rf['II'];
                    $r['III'] += $rf['III'];
                }
            }
            return $r;
        };

        $superiores = [];
        for ($p = $alvo['pai']; $p !== null && isset($porId[$p]) && count($superiores) < 50; $p = $porId[$p]['pai']) {
            array_unshift($superiores, $porId[$p]);
        }

        $subs = array_map(function ($id) use ($porId, $ramo) {
            $f = $porId[$id];
            $r = $ramo($id);
            $f['ramo'] = $r['II'] + $r['III'];
            $f['semChefe'] = $f['ativo'] && !self::chefes($f);
            return $f;
        }, $filhos[$alvo['id']] ?? []);
        usort($subs, fn ($a, $b) => [!$a['ativo'], $a['sigla']] <=> [!$b['ativo'], $b['sigla']]);

        $r = $ramo($alvo['id']);
        return $alvo + [
            'ehDepto' => $alvo['tipo'] === 'Departamento de Ensino',
            'chefes' => self::chefes($alvo),
            'propChefia' => $proprio($alvo, 'II'),
            'propApoio' => $proprio($alvo, 'III'),
            'ramoChefia' => $r['II'],
            'ramoApoio' => $r['III'],
            'superiores' => $superiores,
            'subordinados' => $subs,
        ];
    }

    /** Quem responde pelo setor: o chefe; nos Departamentos de Ensino, a secretaria. */
    public static function chefes(array $n): array
    {
        $papel = $n['tipo'] === 'Departamento de Ensino' ? 'secretario' : 'chefe';
        return array_values(array_filter($n['pessoas'], fn ($p) => $p['papel'] === $papel));
    }
}
