<?php

namespace App\Console\Commands;

use App\Models\Designacao;
use App\Models\Pessoa;
use App\Models\Setor;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB as LocalDB;
use Uspdev\Replicado\DB;
use Uspdev\Replicado\Replicado;

/**
 * Copia SETOR e as designações (LOCALIZAPESSOA, Servidor Designado) da unidade
 * do replicado para as tabelas locais. A página só lê a cópia local.
 */
class AtualizarOrganograma extends Command
{
    protected $signature = 'organograma:atualizar
        {--codund= : código da unidade (padrão: config organograma.codund)}
        {--json= : pasta com setor.json, chefes.json e pessoas.json: importa deles sem consultar o replicado}
        {--salvar-json= : salva o resultado das consultas nesta pasta}';

    protected $description = 'Atualiza a cópia local de setores e chefias a partir do replicado';

    public function handle(): int
    {
        $codund = (int) ($this->option('codund') ?: config('organograma.codund'));

        if ($pasta = $this->option('json')) {
            $setores = $this->lerJson($pasta . '/setor.json');
            $desig = $this->lerJson($pasta . '/chefes.json');
            $pessoas = $this->lerJson($pasta . '/pessoas.json');
            if ($setores === null || $desig === null || $pessoas === null) {
                return self::FAILURE;
            }
        } else {
            $cfg = array_filter(config('organograma.replicado'), fn ($v) => $v !== null && $v !== '');
            if (empty($cfg['host']) || empty($cfg['username'])) {
                $this->error('Replicado não configurado: preencha REPLICADO_HOST, REPLICADO_PORT, REPLICADO_USERNAME e REPLICADO_PASSWORD no .env');
                return self::FAILURE;
            }
            Replicado::setConfig($cfg);

            $this->info("Consultando SETOR (codund={$codund})…");
            $setores = DB::fetchAll("SELECT codset, tipset, nomabvset, nomset, codsetspe, codhieset, ordhztogn, stavalogn,
                    convert(varchar(10), dtacriset, 23) AS dtacriset, convert(varchar(10), dtadtvset, 23) AS dtadtvset,
                    codema, numtelref
                FROM SETOR WHERE codund = {$codund} ORDER BY codhieset");

            $this->info('Consultando LOCALIZAPESSOA…');
            $desig = DB::fetchAll("SELECT codpes, nompes, codset, nomabvset, nomfnc, tipvinext, sitatl, codfncetr,
                    convert(varchar(10), dtainivin, 23) AS dtainivin, codema
                FROM LOCALIZAPESSOA
                WHERE tipvinext = 'Servidor Designado'
                  AND (codset IN (SELECT codset FROM SETOR WHERE codund = {$codund})
                       OR (codset IS NULL AND nomabvset IN (SELECT nomabvset FROM SETOR WHERE codund = {$codund})))
                ORDER BY codset");

            $this->info('Consultando pessoas dos setores…');
            // Servidores, docentes e estagiários ativos e docentes aposentados de cada setor (páginas de Pessoas).
            // 'Servidor Designado' fica de fora: a mesma pessoa já vem como 'Servidor'.
            $pessoas = DB::fetchAll("SELECT DISTINCT codpes, nompes, codset, nomabvset, tipvinext, nomfnc, codema, numtelfmt
                FROM LOCALIZAPESSOA
                -- 'Estagi%rio': o acento no texto da consulta não casa com o charset do replicado
                WHERE ((sitatl = 'A' AND (tipvinext IN ('Servidor', 'Docente') OR tipvinext LIKE 'Estagi%rio'))
                       OR (sitatl = 'P' AND tipvinext = 'Docente Aposentado'
                           -- falecidos ficam de fora (COMPLPESSOA.dtaflc = data de falecimento)
                           AND NOT EXISTS (SELECT 1 FROM COMPLPESSOA c
                                           WHERE c.codpes = LOCALIZAPESSOA.codpes AND c.dtaflc IS NOT NULL)))
                  AND (codset IN (SELECT codset FROM SETOR WHERE codund = {$codund})
                       OR (codset IS NULL AND nomabvset IN (SELECT nomabvset FROM SETOR WHERE codund = {$codund})))
                ORDER BY codset, nompes");

            if ($dir = $this->option('salvar-json')) {
                @mkdir($dir, 0700, true);
                file_put_contents("$dir/setor.json", json_encode($setores, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
                file_put_contents("$dir/chefes.json", json_encode($desig, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
                file_put_contents("$dir/pessoas.json", json_encode($pessoas, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
            }
        }

        // Não apaga a cópia local se a consulta veio vazia (falha no replicado, codund errado…)
        if (empty($setores)) {
            $this->error("Nenhum setor encontrado para codund={$codund}. Cópia local mantida.");
            return self::FAILURE;
        }

        // Algumas linhas de LOCALIZAPESSOA vêm com codset nulo e só a sigla (nomabvset) preenchida:
        // o setor é recuperado pela sigla, que é única dentro da unidade.
        $codsetPorSigla = [];
        foreach ($setores as $s) {
            $codsetPorSigla[trim($s['nomabvset'] ?? '')] = (int) $s['codset'];
        }
        $comCodset = function (array $linhas) use ($codsetPorSigla) {
            return array_values(array_filter(array_map(function ($l) use ($codsetPorSigla) {
                if (empty($l['codset'])) {
                    $l['codset'] = $codsetPorSigla[trim($l['nomabvset'] ?? '')] ?? null;
                }
                return $l;
            }, $linhas), fn ($l) => !empty($l['codset'])));
        };
        $desig = $comCodset($desig ?? []);
        $pessoas = $comCodset($pessoas ?? []);

        $agora = now();
        $limpa = fn ($v) => is_string($v) ? (trim($v) === '' ? null : trim($v)) : $v;

        $linhasSetor = array_map(fn ($s) => [
            'codset' => (int) $s['codset'],
            'tipset' => $limpa($s['tipset'] ?? null),
            'nomabvset' => $limpa($s['nomabvset'] ?? null),
            'nomset' => $limpa($s['nomset'] ?? null),
            'codsetspe' => $limpa($s['codsetspe'] ?? null) === null ? null : (int) $s['codsetspe'],
            'codhieset' => $limpa($s['codhieset'] ?? null),
            'ordhztogn' => $limpa($s['ordhztogn'] ?? null) === null ? null : (int) $s['ordhztogn'],
            'stavalogn' => $limpa($s['stavalogn'] ?? null),
            'dtacriset' => $limpa($s['dtacriset'] ?? null),
            'dtadtvset' => $limpa($s['dtadtvset'] ?? null),
            'codema' => $limpa($s['codema'] ?? null),
            'numtelref' => $limpa($s['numtelref'] ?? null),
            'created_at' => $agora,
            'updated_at' => $agora,
        ], $setores);

        $linhasDesig = array_map(fn ($p) => [
            'codpes' => (int) $p['codpes'],
            'nompes' => $limpa($p['nompes'] ?? null),
            'codset' => (int) $p['codset'],
            'nomabvset' => $limpa($p['nomabvset'] ?? null),
            'nomfnc' => $limpa($p['nomfnc'] ?? null),
            'tipvinext' => $limpa($p['tipvinext'] ?? null),
            'sitatl' => $limpa($p['sitatl'] ?? null),
            'codfncetr' => $limpa(isset($p['codfncetr']) ? (string) $p['codfncetr'] : null),
            'dtainivin' => $limpa($p['dtainivin'] ?? null),
            'codema' => $limpa($p['codema'] ?? null),
            'created_at' => $agora,
            'updated_at' => $agora,
        ], $desig ?? []);

        // Uma linha por pessoa e vínculo em cada setor (a mesma pessoa pode ter mais de uma linha em LOCALIZAPESSOA)
        $linhasPessoa = [];
        foreach ($pessoas ?? [] as $p) {
            $chave = (int) $p['codset'] . '|' . (int) $p['codpes'] . '|' . ($p['tipvinext'] ?? '');
            if (isset($linhasPessoa[$chave])) {
                continue;
            }
            $linhasPessoa[$chave] = [
                'codpes' => (int) $p['codpes'],
                'nompes' => $limpa($p['nompes'] ?? null),
                'codset' => (int) $p['codset'],
                'tipvinext' => $limpa($p['tipvinext'] ?? null),
                'nomfnc' => $limpa($p['nomfnc'] ?? null),
                'codema' => $limpa($p['codema'] ?? null),
                'numtelfmt' => $limpa($p['numtelfmt'] ?? null),
                'created_at' => $agora,
                'updated_at' => $agora,
            ];
        }
        $linhasPessoa = array_values($linhasPessoa);

        // Troca a cópia inteira de uma vez: quem abrir a página nunca vê dados pela metade
        LocalDB::transaction(function () use ($linhasSetor, $linhasDesig, $linhasPessoa) {
            Pessoa::query()->delete();
            Designacao::query()->delete();
            Setor::query()->delete();
            foreach (array_chunk($linhasSetor, 200) as $lote) {
                Setor::insert($lote);
            }
            foreach (array_chunk($linhasDesig, 200) as $lote) {
                Designacao::insert($lote);
            }
            foreach (array_chunk($linhasPessoa, 200) as $lote) {
                Pessoa::insert($lote);
            }
        });

        $this->info(sprintf('OK: %d setores · %d designações · %d pessoas', count($linhasSetor), count($linhasDesig), count($linhasPessoa)));
        return self::SUCCESS;
    }

    private function lerJson(string $arquivo): ?array
    {
        if (!is_readable($arquivo)) {
            $this->error("Arquivo não encontrado: {$arquivo}");
            return null;
        }
        return json_decode(file_get_contents($arquivo), true);
    }
}
