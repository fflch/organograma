@extends('layout')

@section('title', $n['sigla'] . ' · Organograma ' . $sigla)

@php
  $verPct = auth()->check(); // as % de gratificação só aparecem para quem está logado
  $pct = fn ($v) => rtrim(rtrim(number_format((float) $v, 1, ',', '.'), '0'), ',') . '%';
  $data = fn ($d) => $d ? \Carbon\Carbon::parse($d)->format('d/m/Y') : '';
  $nivel = fn ($p) => str_pad((string) $p['nivel'], 2, '0', STR_PAD_LEFT);
  $cores = [
    'Unidade' => '#1d1f24', 'Divisão' => '#3b4cca', 'Serviço' => '#0f8a7e',
    'Seção' => '#c27a0e', 'Setor' => '#5b6577', 'Departamento de Ensino' => '#9b3fa8',
  ];
  $cor = $cores[$n['tipo']] ?? '#8a8f99';
  $grupo = fn ($papel) => array_values(array_filter($n['pessoas'], fn ($p) => $p['papel'] === $papel));
  $ramo = $n['ramoChefia'] + $n['ramoApoio'];
  $proprio = $n['propChefia'] + $n['propApoio'];
@endphp

@section('styles')
@parent
<style>
  #setor {
    --ink: #1d1f24; --muted: #6b6f78; --line: #d9d6cc; --cor: {{ $cor }};
    --divisao: #3b4cca; --servico: #0f8a7e; --alerta: #c8322b; --alerta-bg: #fdecea;
    font-family: "Inter", "Segoe UI", system-ui, -apple-system, sans-serif; color: var(--ink);
    max-width: 980px; margin: 0 auto; padding: 8px 4px 40px;
  }
  #setor a { color: var(--divisao); }
  #setor .trilha { font-size: 13px; color: var(--muted); margin-bottom: 18px; }
  #setor .trilha a { text-decoration: none; }
  #setor .trilha a:hover { text-decoration: underline; }
  #setor .cab { border-top: 5px solid var(--cor); padding-top: 14px; margin-bottom: 18px; }
  #setor .tipo { font-size: 12px; font-weight: 650; text-transform: uppercase; letter-spacing: .06em; color: var(--cor); }
  #setor h1 { margin: 4px 0 2px; font-size: 28px; font-weight: 700; }
  #setor .nome { margin: 0; color: var(--muted); font-size: 16px; }
  #setor .grade { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 18px 28px; }
  #setor dl { display: grid; grid-template-columns: 140px 1fr; gap: 6px 10px; font-size: 14px; margin: 0; }
  #setor dt { color: var(--muted); font-weight: 400; }
  #setor dd { margin: 0; overflow-wrap: anywhere; }
  #setor h2 { font-size: 13px; text-transform: uppercase; letter-spacing: .06em; color: var(--muted); margin: 26px 0 10px; font-weight: 650; }
  #setor .pessoas { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 8px; }
  #setor .pessoa { border: 1px solid var(--line); border-radius: 9px; padding: 9px 12px; font-size: 13.5px; background: #fff; }
  #setor .pessoa b { display: block; font-size: 14.5px; }
  #setor .pessoa span { color: var(--muted); font-size: 12.5px; }
  #setor .pessoa.chefe { border-left: 4px solid var(--ink); }
  #setor .pct { float: right; font-size: 11px; font-weight: 700; padding: 1px 7px; border-radius: 999px; background: #eef0fb; color: var(--divisao); font-variant-numeric: tabular-nums; }
  #setor .pct.apoio { background: #e7f4f2; color: var(--servico); }
  #setor .fora { float: right; font-size: 11px; color: var(--muted); }
  #setor .aviso { background: var(--alerta-bg); color: var(--alerta); border: 1.5px dashed var(--alerta); border-radius: 9px; padding: 10px 12px; font-size: 14px; font-weight: 600; }
  #setor table { width: 100%; border-collapse: collapse; font-size: 13.5px; }
  #setor td, #setor th { padding: 6px 6px; border-bottom: 1px solid #eeece6; text-align: left; vertical-align: top; }
  #setor th { font-size: 11.5px; text-transform: uppercase; letter-spacing: .05em; color: var(--muted); font-weight: 650; }
  #setor td.n { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
  #setor small, #setor .muted { color: var(--muted); }
  #setor tr.inativo { opacity: .55; }
  #setor .sem { color: var(--alerta); font-weight: 650; }
</style>
@endsection

@section('content')
<div id="setor">
  <nav class="trilha" aria-label="Hierarquia">
    <a href="{{ route('home') }}">← Organograma</a>
    @foreach ($n['superiores'] as $s)
      › <a href="{{ route('setor', $s['sigla']) }}">{{ $s['sigla'] }}</a>
    @endforeach
    › <b>{{ $n['sigla'] }}</b>
  </nav>

  <header class="cab">
    <div class="tipo">{{ $n['tipo'] }}{{ $n['ativo'] ? '' : ' · desativado' }}</div>
    <h1>{{ $n['sigla'] }}</h1>
    <p class="nome">{{ $n['nome'] }}</p>
  </header>

  <div class="grade">
    <dl>
      <dt>Código</dt><dd>{{ $n['id'] }}</dd>
      <dt>Superior</dt><dd>
        @if ($sup = end($n['superiores']))
          <a href="{{ route('setor', $sup['sigla']) }}">{{ $sup['sigla'] }}</a> <span class="muted">· {{ $sup['nome'] }}</span>
        @else — @endif
      </dd>
      @if ($n['email'])<dt>E-mail</dt><dd>{{ $n['email'] }}</dd>@endif
      @if ($n['tel'])<dt>Telefone</dt><dd>{{ $n['tel'] }}</dd>@endif
      @if ($n['criado'])<dt>Criado em</dt><dd>{{ $data($n['criado']) }}</dd>@endif
      @if ($n['desativado'])<dt>Desativado em</dt><dd>{{ $data($n['desativado']) }}</dd>@endif
      @if ($gerado)<dt>Dados de</dt><dd>{{ $gerado }}</dd>@endif
    </dl>
    @if ($verPct && $n['ativo'])
    <dl>
      <dt>Chefia (Anexo II)</dt><dd>{{ $pct($n['propChefia']) }}</dd>
      <dt>Apoio (Anexo III)</dt><dd>{{ $pct($n['propApoio']) }}</dd>
      <dt>Σ do setor</dt><dd>{{ $pct($proprio) }}</dd>
      @if ($n['subordinados'])
        <dt><b>Σ do ramo</b></dt><dd><b>{{ $pct($ramo) }}</b>
          <span class="muted">(chefia {{ $pct($n['ramoChefia']) }} + apoio {{ $pct($n['ramoApoio']) }})</span><br>
          <small>o setor e todos os subordinados ativos</small></dd>
      @endif
    </dl>
    @endif
  </div>

  @php
    $cartao = function ($p, $cls = '') use ($verPct, $pct, $data, $nivel) {
      $h = '<div class="pessoa ' . $cls . '">';
      if ($verPct) $h .= $p['pct'] === null ? '<span class="fora">' . (($p['docente'] ?? false) ? 'docente · não soma' : 'fora dos anexos') . '</span>'
        : '<span class="pct ' . ($p['anexo'] === 'III' ? 'apoio' : '') . '" title="Anexo ' . e($p['anexo']) . ' · nível ' . $nivel($p) . '">' . $pct($p['pct']) . '</span>';
      $h .= '<b>' . e($p['nome']) . '</b><span>' . e($p['funcao']);
      if ($p['nivel']) $h .= ' (nível ' . $nivel($p) . ')';
      if ($p['codpes']) $h .= ' · nº USP ' . e($p['codpes']);
      if ($p['desde']) $h .= ' · desde ' . $data($p['desde']);
      if ($p['pct'] !== null && !$p['conta']) $h .= ' · mesma função já contada';
      if ($p['email']) $h .= '<br><a href="mailto:' . e($p['email']) . '">' . e($p['email']) . '</a>';
      return $h . '</span></div>';
    };
    $outros = $grupo('outro');
  @endphp

  <h2>{{ $n['ehDepto'] ? 'Secretaria do Departamento' : 'Chefia' }}</h2>
  @if ($n['chefes'])
    <div class="pessoas">@foreach ($n['chefes'] as $p){!! $cartao($p, 'chefe') !!}@endforeach</div>
  @elseif ($n['ativo'])
    <div class="aviso">⚠ Nenhum Servidor Designado com função de {{ $n['ehDepto'] ? 'secretaria' : 'chefia' }} neste setor.</div>
  @else
    <p class="muted">Setor desativado.</p>
  @endif

  @if ($v = $grupo('vice'))
    <h2>Vice</h2><div class="pessoas">@foreach ($v as $p){!! $cartao($p) !!}@endforeach</div>
  @endif
  @if (!$n['ehDepto'] && ($s = $grupo('secretario')))
    <h2>Secretaria</h2><div class="pessoas">@foreach ($s as $p){!! $cartao($p) !!}@endforeach</div>
  @endif
  @if ($a = $grupo('apoio'))
    <h2>Assessoria / apoio{{ $verPct ? ' (Anexo III)' : '' }}</h2><div class="pessoas">@foreach ($a as $p){!! $cartao($p) !!}@endforeach</div>
  @endif
  @if ($outros)
    <h2>Outras designações ({{ count($outros) }})</h2><div class="pessoas">@foreach ($outros as $p){!! $cartao($p) !!}@endforeach</div>
  @endif

  @if ($n['subordinados'])
    <h2>Subordinados ({{ count($n['subordinados']) }})</h2>
    <table>
      <tr><th>Sigla</th><th>Nome</th><th>Chefia</th>@if ($verPct)<th class="n">Σ ramo</th>@endif</tr>
      @foreach ($n['subordinados'] as $f)
        @php $ch = \App\Services\Organograma::chefes($f); @endphp
        <tr class="{{ $f['ativo'] ? '' : 'inativo' }}">
          <td><a href="{{ route('setor', $f['sigla']) }}"><b>{{ $f['sigla'] }}</b></a></td>
          <td>{{ $f['nome'] }} <small>· {{ $f['tipo'] }}</small></td>
          <td>
            @if (!$f['ativo']) <small>desativado</small>
            @elseif ($ch) {{ $ch[0]['nome'] }}@if (count($ch) > 1) <small>+{{ count($ch) - 1 }}</small>@endif
            @else <span class="sem">⚠ sem {{ $f['tipo'] === 'Departamento de Ensino' ? 'secretaria' : 'chefe' }}</span>
            @endif
          </td>
          @if ($verPct)<td class="n">{{ $f['ativo'] ? $pct($f['ramo']) : '' }}</td>@endif
        </tr>
      @endforeach
    </table>
  @endif

  @if ($n['equipe'])
    <h2>Pessoas do setor ({{ count($n['equipe']) }})</h2>
    <table>
      <tr><th>Nome</th><th>Função</th><th>Vínculo</th><th>Contato</th></tr>
      @foreach ($n['equipe'] as $p)
        <tr>
          <td>{{ $p['nome'] }}</td>
          <td>{{ $p['funcao'] }}</td>
          <td><small>{{ $p['vinculo'] }}</small></td>
          <td>
            @if ($p['email'])<a href="mailto:{{ $p['email'] }}">{{ $p['email'] }}</a>@endif
            @if ($p['tel'])<br><small>{{ $p['tel'] }}</small>@endif
          </td>
        </tr>
      @endforeach
    </table>
  @endif
</div>
@endsection
