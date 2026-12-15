<?php

namespace Tests\Feature;

use App\Models\Designacao;
use App\Models\Setor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PorcentagensTest extends TestCase
{
    use RefreshDatabase;

    private string $porcentagem;

    protected function setUp(): void
    {
        parent::setUp();

        // a biblioteca senhaunica-socialite cria as permissões no login
        (new User)->criarPermissoesPadrao();

        $tabela = config('organograma.tabela');
        $funcao = collect($tabela)->keys()->first(fn (string $f) => str_starts_with($f, 'chefe') && $tabela[$f][0] === 'II');
        $this->porcentagem = rtrim(rtrim(number_format($tabela[$funcao][2], 1, ',', '.'), '0'), ',').'%';

        Setor::create(['codset' => 1, 'tipset' => 'Unidade', 'nomabvset' => 'UNID', 'nomset' => 'Unidade']);
        Setor::create(['codset' => 2, 'codsetspe' => 1, 'tipset' => 'Seção', 'nomabvset' => 'SEC', 'nomset' => 'Seção']);
        Designacao::create(['codset' => 2, 'codpes' => 123, 'nompes' => 'Fulana', 'nomfnc' => $funcao, 'codfncetr' => 10]);
    }

    public function test_visitante_nao_recebe_as_porcentagens_no_organograma(): void
    {
        $resposta = $this->get(route('home'))->assertOk()->assertSee('const VER_PCT = false', false);

        $pessoa = $this->pessoaDaSecao($resposta->viewData('dados'));
        $this->assertSame('Fulana', $pessoa['nome']);
        $this->assertNull($pessoa['pct']);
        $this->assertNull($pessoa['nivel']);
        $this->assertNull($pessoa['anexo']);

        $this->assertMatchesRegularExpression('/<div class="stat soma"\s+style="display:none"/', $resposta->getContent());
        $this->assertMatchesRegularExpression('/id="btResumo"\s+style="display:none"/', $resposta->getContent());
    }

    public function test_usuario_logado_recebe_as_porcentagens_no_organograma(): void
    {
        $resposta = $this->actingAs(User::factory()->create())->get(route('home'))
            ->assertOk()->assertSee('const VER_PCT = true', false);

        $this->assertNotNull($this->pessoaDaSecao($resposta->viewData('dados'))['pct']);
        $this->assertDoesNotMatchRegularExpression('/<div class="stat soma"\s+style="display:none"/', $resposta->getContent());
        $this->assertDoesNotMatchRegularExpression('/id="btResumo"\s+style="display:none"/', $resposta->getContent());
    }

    public function test_visitante_nao_ve_porcentagens_na_pagina_do_setor(): void
    {
        foreach (['UNID', 'SEC'] as $sigla) {
            $this->get(route('setor', $sigla))->assertOk()
                ->assertSee('Fulana')
                ->assertDontSee($this->porcentagem)
                ->assertDontSee('Σ')
                ->assertDontSee('Anexo')
                ->assertDontSee('fora dos anexos')
                ->assertDontSee('(nível');
        }
    }

    public function test_usuario_logado_ve_porcentagens_na_pagina_do_setor(): void
    {
        $this->actingAs(User::factory()->create());

        foreach (['UNID', 'SEC'] as $sigla) {
            $this->get(route('setor', $sigla))->assertOk()
                ->assertSee('Fulana')
                ->assertSee($this->porcentagem)
                ->assertSee('Σ');
        }
    }

    /**
     * @param  array{nos: array<int, array<string, mixed>>}  $dados
     * @return array<string, mixed>
     */
    private function pessoaDaSecao(array $dados): array
    {
        return collect($dados['nos'])->firstWhere('sigla', 'SEC')['pessoas'][0];
    }
}
