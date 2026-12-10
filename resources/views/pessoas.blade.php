@extends('layout')

@section('title', $titulo . ($setor ? ' · ' . $setor['sigla'] : '') . ' · ' . $sigla)

@section('styles')
@parent
<style>
  #pessoas { font-family: "Inter", "Segoe UI", system-ui, -apple-system, sans-serif; color: #1d1f24; max-width: 1180px; margin: 0 auto; padding: 8px 4px 40px; }
  #pessoas a { color: #3b4cca; }
  #pessoas .abas { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 16px; }
  #pessoas .abas a { font-size: 13px; padding: 6px 12px; border: 1px solid #d9d6cc; border-radius: 999px; text-decoration: none; color: #1d1f24; background: #fff; }
  #pessoas .abas a.atual { background: #1d1f24; color: #fff; border-color: #1d1f24; }
  #pessoas .cab { display: flex; flex-wrap: wrap; align-items: baseline; gap: 10px 18px; margin-bottom: 12px; }
  #pessoas h1 { margin: 0; font-size: 24px; font-weight: 700; }
  #pessoas .qt { color: #6b6f78; font-size: 14px; }
  #pessoas input[type=search] { margin-left: auto; font: inherit; font-size: 14px; padding: 7px 11px; width: 280px; border: 1px solid #d9d6cc; border-radius: 8px; }
  #pessoas table { width: 100%; border-collapse: collapse; font-size: 14px; }
  #pessoas th, #pessoas td { padding: 7px 8px; border-bottom: 1px solid #eeece6; text-align: left; vertical-align: top; }
  #pessoas th { font-size: 11.5px; text-transform: uppercase; letter-spacing: .05em; color: #6b6f78; font-weight: 650; }
  #pessoas td small { color: #6b6f78; }
  #pessoas .vazio { color: #6b6f78; padding: 20px 0; }
  #pessoas select { font: inherit; font-size: 14px; padding: 7px 9px; border: 1px solid #d9d6cc; border-radius: 8px; background: #fff; max-width: 360px; }
  #pessoas .setor-sel { font-size: 14px; color: #6b6f78; margin: -4px 0 14px; }
  #pessoas .selo { display: inline-block; font-size: 11px; font-weight: 700; padding: 1px 7px; border-radius: 999px; background: #eef0fb; color: #3b4cca; margin: 2px 4px 0 0; }
  #pessoas tr.chefia td { background: #fafaf6; }
</style>
@endsection

@section('content')
<div id="pessoas">
  <nav class="abas" aria-label="Listas de pessoas">
    @foreach ($listas as $chave => $l)
      <a href="{{ route('pessoas', $setor ? [$chave, $setor['sigla']] : [$chave]) }}" class="{{ $chave === $lista ? 'atual' : '' }}">{{ $l['titulo'] }}</a>
    @endforeach
  </nav>

  <div class="cab">
    <h1>{{ $titulo }}@if ($setor) <span style="font-weight:400">· {{ $setor['sigla'] }}</span>@endif</h1>
    <span class="qt"><span id="qt">{{ count($linhas) }}</span> {{ count($linhas) === 1 ? 'pessoa' : 'pessoas' }}</span>
    <select id="filtroSetor" aria-label="Filtrar por setor">
      <option value="{{ route('pessoas', [$lista]) }}">Todos os setores</option>
      @if ($setor && !$setores->contains('id', $setor['id']))
        <option selected>{{ $setor['sigla'] }} · {{ $setor['nome'] }}</option>
      @endif
      @foreach ($setores as $s)
        <option value="{{ route('pessoas', [$lista, $s['sigla']]) }}" @selected($setor && $setor['id'] === $s['id'])>{{ $s['sigla'] }} · {{ $s['nome'] }}</option>
      @endforeach
    </select>
    <input type="search" id="busca" placeholder="Buscar nome, e-mail ou setor…" aria-label="Buscar">
  </div>

  @if ($setor)
    <p class="setor-sel">{{ $setor['nome'] }} · <a href="{{ route('setor', $setor['sigla']) }}">página do setor</a> · <a href="{{ route('pessoas', [$lista]) }}">ver todos os setores</a></p>
  @endif

  @if (count($linhas))
  <table>
    <thead><tr><th>Nome</th><th>Função</th><th>E-mail</th><th>Telefone</th><th>Setor</th></tr></thead>
    <tbody>
    @foreach ($linhas as $p)
      <tr class="{{ $setor && isset($p['ordem'][$setor['id']]) && $p['ordem'][$setor['id']] < 9 ? 'chefia' : '' }}">
        <td><b>{{ $p['nome'] }}</b>
          @foreach ($p['selos'] as $sid => $fncs)
            @if (!$setor || $sid === $setor['id'])
              @foreach ($fncs as $f)<br><span class="selo">{{ $f }}@if (!$setor && count($p['setores']) > 1) · {{ collect($p['setores'])->firstWhere('id', $sid)['sigla'] }}@endif</span>@endforeach
            @endif
          @endforeach
        </td>
        <td>{{ $p['funcao'] }}</td>
        <td>@if ($p['email'])<a href="mailto:{{ $p['email'] }}">{{ $p['email'] }}</a>@endif</td>
        <td style="white-space:nowrap">{{ $p['tel'] }}</td>
        <td>
          @foreach ($p['setores'] as $s)
            {{-- listas de funcionários: página do setor · demais: a mesma lista filtrada pelo setor --}}
            @if (in_array($lista, ['funcionarios', 'chefes']))
              <a href="{{ route('setor', $s['sigla']) }}" title="Página do setor {{ $s['sigla'] }}">{{ $s['sigla'] }}</a>
            @else
              <a href="{{ route('pessoas', [$lista, $s['sigla']]) }}" title="{{ $titulo }} de {{ $s['sigla'] }}">{{ $s['sigla'] }}</a>
            @endif <small>{{ $s['nome'] }}</small>@if (!$loop->last)<br>@endif
          @endforeach
        </td>
      </tr>
    @endforeach
    </tbody>
  </table>
  <p class="vazio" id="nada" hidden>Ninguém encontrado.</p>
  @elseif ($setor)
    <p class="vazio">Ninguém em {{ $titulo }} no setor {{ $setor['sigla'] }}.
      <a href="{{ route('pessoas', [$lista]) }}">Ver {{ $titulo }} de todos os setores</a></p>
  @else
    <p class="vazio">Nenhuma pessoa nesta lista. Se a base local é antiga, rode <code>php artisan organograma:atualizar</code>.</p>
  @endif
</div>
@endsection

@section('javascripts_bottom')
@parent
<script>
  document.getElementById("filtroSetor").addEventListener("change", e => { if (e.target.value) location.href = e.target.value; });
  (() => {
    const busca = document.getElementById("busca");
    const linhas = [...document.querySelectorAll("#pessoas tbody tr")];
    const norm = s => s.normalize("NFD").replace(/[̀-ͯ]/g, "").toLowerCase();
    const textos = linhas.map(tr => norm(tr.textContent));
    busca.addEventListener("input", () => {
      const q = norm(busca.value.trim());
      let n = 0;
      linhas.forEach((tr, i) => { const ok = !q || textos[i].includes(q); tr.hidden = !ok; n += ok; });
      document.getElementById("qt").textContent = n;
      const nada = document.getElementById("nada");
      if (nada) nada.hidden = n > 0;
    });
  })();
</script>
@endsection
