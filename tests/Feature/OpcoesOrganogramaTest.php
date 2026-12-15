<?php

namespace Tests\Feature;

use App\Models\Setor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class OpcoesOrganogramaTest extends TestCase
{
    use RefreshDatabase;

    private const OCULTAS = '/<div class="opcoes"\s+style="display:none"/';

    protected function setUp(): void
    {
        parent::setUp();

        // a biblioteca senhaunica-socialite cria as permissões no login
        (new User)->criarPermissoesPadrao();
        Setor::create(['codset' => 1, 'tipset' => 'Unidade', 'nomabvset' => 'UNID', 'nomset' => 'Unidade']);
    }

    public function test_visitante_nao_ve_as_opcoes(): void
    {
        $resposta = $this->get(route('home'))->assertOk();

        $this->assertMatchesRegularExpression(self::OCULTAS, $resposta->getContent());
    }

    public function test_usuario_logado_ve_as_opcoes(): void
    {
        $resposta = $this->actingAs(User::factory()->create())->get(route('home'))
            ->assertOk()
            ->assertSee('class="opcoes"', false);

        $this->assertDoesNotMatchRegularExpression(self::OCULTAS, $resposta->getContent());
    }

    #[DataProvider('outrosModos')]
    public function test_opcoes_continuam_ocultas_nos_outros_modos(string $modo): void
    {
        $resposta = $this->actingAs(User::factory()->create())->get(route('organograma', $modo))->assertOk();

        $this->assertMatchesRegularExpression(self::OCULTAS, $resposta->getContent());
    }

    /** @return array<string, array{string}> */
    public static function outrosModos(): array
    {
        return ['docentes' => ['docentes'], 'estagiarios' => ['estagiarios']];
    }
}
