@extends('layout')

@section('title', 'Organograma ' . $sigla)

@section('styles')
@parent
<style>

  #organograma {
    --bg: #f6f5f1; --panel: #ffffff; --ink: #1d1f24; --muted: #6b6f78; --line: #d9d6cc;
    --unidade: #1d1f24; --divisao: #3b4cca; --servico: #0f8a7e; --secao: #c27a0e;
    --setor: #5b6577; --depto: #9b3fa8; --outro: #8a8f99;
    --alerta: #c8322b; --alerta-bg: #fdecea;
    --font: "Inter", "Segoe UI", system-ui, -apple-system, sans-serif;
  }

  #organograma .org-topo {
    display: flex; flex-wrap: wrap; align-items: center; gap: 14px 22px;
    padding: 14px 22px; background: var(--panel); border-bottom: 1px solid var(--line);
  }
  #organograma .titulo h1 { margin: 0; font-size: 18px; font-weight: 650; letter-spacing: -.01em; }
  #organograma .titulo p { margin: 2px 0 0; font-size: 12px; color: var(--muted); }
  #organograma .stats { display: flex; gap: 8px; }
  #organograma .stat {
    border: 1px solid var(--line); border-radius: 10px; padding: 6px 12px; background: #fff;
    font: inherit; text-align: left; cursor: pointer; color: inherit;
  }
  #organograma .stat b { display: block; font-size: 18px; font-variant-numeric: tabular-nums; line-height: 1.1; }
  #organograma .stat span { font-size: 11px; color: var(--muted); }
  #organograma .stat.alerta b { color: var(--alerta); }
  #organograma .stat[aria-pressed="true"] { outline: 2px solid var(--ink); outline-offset: -1px; }
  /* barra de ferramentas: linha própria, abaixo do título · busca | opções de exibição | ações */
  #organograma .ferramentas {
    flex-basis: 100%; display: flex; flex-wrap: wrap; gap: 10px 16px; align-items: center;
    padding-top: 12px; border-top: 1px solid #eeece6;
  }
  #organograma .ferramentas .busca { flex: 1 1 240px; max-width: 360px; }
  #organograma .ferramentas .busca input { width: 100%; }
  #organograma .ferramentas .opcoes { display: flex; flex-wrap: wrap; gap: 6px; align-items: center; }
  #organograma .ferramentas .opcoes::before { content: "Exibir"; font-size: 11px; text-transform: uppercase; letter-spacing: .06em; color: var(--muted); font-weight: 650; margin-right: 2px; }
  #organograma .ferramentas .acoes { display: flex; gap: 8px; align-items: center; margin-left: auto; }
  #organograma .grupo-btn { display: inline-flex; }
  #organograma .grupo-btn .org-btn { border-radius: 0; margin-left: -1px; }
  #organograma .grupo-btn .org-btn:first-child { border-radius: 8px 0 0 8px; margin-left: 0; }
  #organograma .grupo-btn .org-btn:last-child { border-radius: 0 8px 8px 0; }
  #organograma button.org-btn[aria-pressed="true"] { background: var(--ink); color: #fff; border-color: var(--ink); }
  #organograma input[type=search] { height: 34px; box-sizing: border-box;
    font: inherit; font-size: 13px; padding: 7px 11px; width: 240px;
    border: 1px solid var(--line); border-radius: 8px; background: #fff;
  }
  #organograma button.org-btn { height: 34px; box-sizing: border-box;
    font: inherit; font-size: 12.5px; padding: 7px 11px; border-radius: 8px; cursor: pointer;
    border: 1px solid var(--line); background: #fff; color: var(--ink);
  }
  #organograma button.org-btn:hover { background: #f0eee8; }
  /* opções como "chips" liga/desliga */
  #organograma label.chk {
    font-size: 12.5px; color: var(--muted); display: inline-flex; gap: 6px; align-items: center; cursor: pointer;
    height: 34px; box-sizing: border-box; padding: 0 12px; margin: 0; border: 1px solid var(--line); border-radius: 999px; background: #fff;
    user-select: none; transition: background .15s, color .15s, border-color .15s;
  }
  #organograma label.chk input { margin: 0; accent-color: var(--ink); }
  #organograma label.chk:hover { border-color: #b9b5aa; }
  #organograma label.chk:has(input:checked) { color: var(--ink); background: #efeee9; border-color: #b9b5aa; font-weight: 550; }

  #organograma .org-mapa { position: relative; overflow: hidden; }
  #organograma svg#mapa { width: 100%; height: 100%; display: block; cursor: grab; }
  #organograma svg#mapa:active { cursor: grabbing; }

  #organograma .legenda {
    position: absolute; left: 16px; bottom: 16px; background: rgba(255,255,255,.94);
    border: 1px solid var(--line); border-radius: 10px; padding: 10px 12px; font-size: 11.5px;
    display: grid; grid-template-columns: repeat(2, auto); gap: 5px 16px;
  }
  #organograma .legenda i { display: inline-block; width: 10px; height: 10px; border-radius: 3px; margin-right: 6px; vertical-align: -1px; }
  #organograma .legenda .semchefe i { background: var(--alerta-bg); border: 1.5px dashed var(--alerta); }

  /* cards */
  #organograma .org-card {
    width: 100%; height: 100%; background: #fff; border: 1px solid var(--line);
    border-radius: 10px; border-top: 4px solid var(--cor); padding: 7px 10px 6px;
    display: flex; flex-direction: column; gap: 2px; cursor: pointer; overflow: hidden;
    box-shadow: 0 1px 2px rgba(0,0,0,.04); transition: box-shadow .15s, opacity .15s;
    font-family: var(--font);
  }
  #organograma .org-card:hover { box-shadow: 0 4px 14px rgba(0,0,0,.10); }
  #organograma .org-card .topo { display: flex; justify-content: space-between; align-items: baseline; gap: 6px; }
  #organograma .org-card .sigla { font-weight: 700; font-size: 13px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  #organograma .org-card .tipo { font-size: 9.5px; text-transform: uppercase; letter-spacing: .05em; color: var(--cor); font-weight: 650; white-space: nowrap; }
  #organograma .org-card .nome { font-size: 11px; color: var(--muted); line-height: 1.25; overflow: hidden; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; min-height: 27px; }
  #organograma .org-card .chefe { margin-top: auto; font-size: 11px; font-weight: 550; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; border-top: 1px solid #eeece6; padding-top: 4px; }
  #organograma .org-card .chefe small { color: var(--muted); font-weight: 400; }
  #organograma .org-card .chefe { display: flex; align-items: center; gap: 6px; }
  #organograma .org-card .chefe .nm { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; flex: 1; }
  #organograma .pct { flex: none; font-size: 10px; font-weight: 700; padding: 1px 6px; border-radius: 999px; background: #eef0fb; color: var(--divisao); font-variant-numeric: tabular-nums; }
  #organograma .pct.apoio { background: #e7f4f2; color: var(--servico); }
  #organograma .org-card .vice { font-size: 11px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  #organograma .org-card .vice small { color: var(--muted); }
  #organograma .org-card .fnc { font-size: 10px; color: var(--muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; margin-top: -1px; }
  #organograma .org-card .equipe { font-size: 10.5px; color: var(--ink); display: flex; gap: 6px; align-items: center; white-space: nowrap; overflow: hidden; }
  #organograma .org-card .equipe b { font-variant-numeric: tabular-nums; }
  #organograma .org-card .equipe small { color: var(--muted); overflow: hidden; text-overflow: ellipsis; }
  #organograma .org-card .equipe.vazia { color: var(--muted); }
  #organograma #dica {
    position: fixed; z-index: 1000; display: none; max-width: 340px; max-height: 60vh; overflow: hidden;
    background: #fff; border: 1px solid var(--line); border-radius: 10px; box-shadow: 0 10px 30px rgba(0,0,0,.15);
    padding: 10px 12px; font-size: 12px; pointer-events: none;
  }
  #organograma #dica h4 { margin: 0 0 6px; font-size: 12.5px; font-weight: 700; }
  #organograma #dica .vinc { font-size: 10.5px; text-transform: uppercase; letter-spacing: .05em; color: var(--muted); margin: 6px 0 2px; font-weight: 650; }
  #organograma #dica div.p { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; line-height: 1.45; }
  #organograma #dica div.p small { color: var(--muted); }
  #organograma .equipe-lista .p { display: flex; justify-content: space-between; gap: 8px; padding: 4px 0; border-bottom: 1px solid #f0eee8; font-size: 12.5px; }
  #organograma .equipe-lista .p small { color: var(--muted); }
  #organograma .equipe-lista .vinc { font-size: 11px; text-transform: uppercase; letter-spacing: .05em; color: var(--muted); margin: 10px 0 2px; font-weight: 650; }
  #organograma .org-card .ramo { font-size: 10.5px; color: var(--muted); display: flex; justify-content: space-between; font-variant-numeric: tabular-nums; }
  #organograma .org-card .ramo b { color: var(--ink); font-weight: 700; }
  #organograma .stat.soma b { color: var(--divisao); }
  #organograma .org-card.sem { background: var(--alerta-bg); border: 1.5px dashed var(--alerta); border-top: 4px solid var(--cor); }
  #organograma .org-card.sem .chefe { color: var(--alerta); font-weight: 650; border-top-color: #f4c9c5; }
  #organograma .org-card.inativo { opacity: .55; background: repeating-linear-gradient(135deg, #fff 0 6px, #f3f2ee 6px 12px); }
  #organograma .org-card.inativo .chefe { color: var(--muted); font-weight: 400; }
  #organograma .node.apagado { opacity: .18; }
  #organograma .node.realce .org-card { box-shadow: 0 0 0 3px #f2b705, 0 6px 18px rgba(0,0,0,.15); }

  #organograma .link { fill: none; stroke: #bdb9ad; stroke-width: 1.4px; }
  #organograma .link.apagado { opacity: .2; }
  #organograma .toggle circle { fill: #fff; stroke: #9a968b; stroke-width: 1.2px; cursor: pointer; }
  #organograma .toggle text { font-size: 10px; fill: var(--muted); text-anchor: middle; dominant-baseline: central; pointer-events: none; font-family: var(--font); font-weight: 600; }

  /* resumo por área */
  #organograma #resumo {
    position: absolute; top: 16px; left: 16px; width: 460px; max-width: calc(100vw - 32px); max-height: calc(100% - 32px);
    overflow-y: auto; background: var(--panel); border: 1px solid var(--line); border-radius: 12px;
    box-shadow: 0 8px 28px rgba(0,0,0,.10); padding: 16px 18px 12px; display: none;
  }
  #organograma #resumo.aberto { display: block; }
  #organograma #resumo h2 { margin: 0; font-size: 15px; }
  #organograma #resumo .desc { margin: 3px 0 12px; font-size: 11.5px; color: var(--muted); }
  #organograma #resumo .fechar { position: absolute; top: 8px; right: 10px; border: 0; background: none; font-size: 20px; cursor: pointer; color: var(--muted); }
  #organograma .area { display: grid; grid-template-columns: 1fr auto; gap: 2px 10px; padding: 7px 6px; border-radius: 8px; cursor: pointer; }
  #organograma .area:hover { background: #f4f3ee; }
  #organograma .area .nm { font-size: 12.5px; font-weight: 600; }
  #organograma .area .nm small { font-weight: 400; color: var(--muted); }
  #organograma .area .vl { font-size: 12.5px; font-weight: 700; text-align: right; font-variant-numeric: tabular-nums; }
  #organograma .area .vl small { font-weight: 400; color: var(--muted); margin-left: 4px; }
  #organograma .area .trilho { grid-column: 1 / -1; height: 8px; border-radius: 4px; background: #eeece6; overflow: hidden; }
  #organograma .area .barra { height: 100%; border-radius: 4px; background: var(--divisao); }
  #organograma .area .det { grid-column: 1 / -1; font-size: 11px; color: var(--muted); }
  #organograma .area.total { cursor: default; border-top: 1px solid var(--line); margin-top: 6px; padding-top: 10px; border-radius: 0; }
  #organograma .area.total:hover { background: none; }
  #organograma #resumo h3 { font-size: 11.5px; text-transform: uppercase; letter-spacing: .06em; color: var(--muted); margin: 16px 0 6px; font-weight: 650; }
  #organograma table.apoio { width: 100%; border-collapse: collapse; font-size: 12px; }
  #organograma table.apoio td { padding: 5px 4px; border-bottom: 1px solid #f0eee8; vertical-align: top; }
  #organograma table.apoio td.n { text-align: right; font-weight: 700; font-variant-numeric: tabular-nums; white-space: nowrap; }
  #organograma table.apoio small { color: var(--muted); }
  #organograma table.apoio.off { opacity: .5; }
  #organograma table.apoio tr { cursor: pointer; }
  #organograma table.apoio tr:hover td { background: #f4f3ee; }

  @media print {
    #organograma .org-topo .ferramentas, #organograma .toggle { display: none !important; }
  }

  #organograma {
    display: grid; grid-template-rows: auto 1fr; height: 75vh; min-height: 420px;
    background: var(--bg); color: var(--ink); font-family: var(--font);
    border: 1px solid var(--line); border-radius: 10px; overflow: hidden;
  }
  #organograma .titulo h1 { color: var(--ink); }
  #organograma-vazio { padding: 40px; text-align: center; color: #6b6f78; }
</style>
@endsection

@section('content')
@if (empty($dados['nos']))
  <div id="organograma-vazio">
    <h4>Nenhum setor na base local.</h4>
    <p>Rode <code>php artisan organograma:atualizar</code> para copiar os dados do replicado.</p>
  </div>
@else
<div id="organograma">
<header class="org-topo">
  <div class="titulo">
    <h1>Organograma {{ $sigla }} · {{ $modos[$modo]['titulo'] }} <small style="font-weight:400;color:var(--muted)">· Unidade {{ $codund }}</small></h1>
    <p id="sub"></p>
  </div>
  <div class="stats">
    <button class="stat" id="stTotal" title="Mostrar todos"><b id="nTotal">–</b><span>{{ ['funcionarios' => 'setores ativos', 'docentes' => 'departamentos', 'estagiarios' => 'setores com estagiários'][$modo] }}</span></button>
    <button class="stat" id="stCom" @if ($modo === 'estagiarios') style="display:none" @endif title="Destacar setores com chefe"><b id="nCom">–</b><span>com chefe</span></button>
    <button class="stat alerta" id="stSem" @if ($modo !== 'funcionarios') style="display:none" @endif title="Destacar setores sem chefe"><b id="nSem">–</b><span>sem chefe</span></button>
    <div class="stat soma" @if ($modo !== 'funcionarios') style="display:none" @endif title="Soma das % de gratificação (Anexos II e III) de toda a unidade"><b id="nSoma">–</b><span>Σ % unidade</span></div>
    <div class="stat" title="{{ $modos[$modo]['titulo'] }} da unidade"><b id="nPessoas">–</b><span>{{ ['funcionarios' => 'pessoas', 'docentes' => 'docentes', 'estagiarios' => 'estagiários'][$modo] }}</span></div>
  </div>
  <div class="ferramentas">
    <div class="busca">
      <input type="search" id="busca" placeholder="Buscar setor, sigla ou pessoa…" aria-label="Buscar">
    </div>
    <div class="opcoes" @if ($modo !== 'funcionarios') style="display:none" @endif role="group" aria-label="Opções de exibição">
      <label class="chk" title="Somar as funções de assessoria/apoio (Anexo III) nas %"><input type="checkbox" id="incluiApoio" checked><span id="lbApoio">somar apoio (Anexo III)</span></label>
      <label class="chk" title="Só visual: mostra ou esconde os Departamentos no desenho"><input type="checkbox" id="mostraDeptos"><span>secretarias</span></label>
      <label class="chk" title="Só visual: mostra ou esconde o ramo da Biblioteca no desenho"><input type="checkbox" id="mostraBib"><span>Biblioteca</span></label>
    </div>
    <div class="acoes">
      <button class="org-btn" id="btResumo" @if ($modo !== 'funcionarios') style="display:none" @endif aria-pressed="false">Resumo por área</button>
      <div class="grupo-btn" role="group" aria-label="Visualização">
        <button class="org-btn" id="btExpandir">Expandir tudo</button>
        <button class="org-btn" id="btRecolher">Recolher</button>
        <button class="org-btn" id="btAjustar">Ajustar à tela</button>
      </div>
    </div>
  </div>
</header>
<main class="org-mapa">
  <svg id="mapa"></svg>
  <div class="legenda" id="legenda" @if ($modo === 'docentes') style="display:none" @endif></div>
  <section id="resumo" aria-label="Resumo por grande área"></section>
  <div id="dica" role="tooltip"></div>
</main>
</div>
@endif
@endsection

@section('javascripts_bottom')
@parent
@if (!empty($dados['nos']))
{{-- caminho relativo ao <base href> do tema, como os assets do próprio tema (evita http atrás de proxy https) --}}
<script src="js/d3.min.js"></script>
<script>
  const DADOS = @json($dados);
  // funcionarios (principal, com as % de gratificação) · docentes · estagiarios (só a contagem de pessoas)
  const MODO = @json($modo), FUNC = MODO === "funcionarios";
  const URL_LISTA = @json(route('pessoas', [$modo === 'funcionarios' ? 'funcionarios' : $modo, '__SIGLA__']));
  const URL_SETOR = @json(route('setor', ['sigla' => '__SIGLA__']));
  const urlSetor = sigla => URL_SETOR.replace("__SIGLA__", encodeURIComponent(sigla));

  const CORES = {
    "Unidade": "var(--unidade)", "Divisão": "var(--divisao)", "Serviço": "var(--servico)",
    "Seção": "var(--secao)", "Setor": "var(--setor)", "Departamento de Ensino": "var(--depto)",
  };
  const ORDEM_TIPO = ["Unidade", "Divisão", "Serviço", "Seção", "Setor", "Departamento de Ensino"];
  let mostrarDeptos = !FUNC, mostrarBib = !FUNC;
  const DEPTO = "Departamento de Ensino";
  // fora do organograma de funcionários, só os ramos que têm alguém daquele vínculo
  // conta: entra nas somas e nos números do topo · visivel: aparece no desenho.
  // "mostrar secretarias" e "mostrar Biblioteca" são só visuais (deixam o desenho mais compacto): não mudam os números.
  const conta = n => n.ativo && (FUNC || n.pai === null || n.temGente);
  const visivel = n => conta(n) && (mostrarDeptos || n.tipo !== DEPTO) && (mostrarBib || !n.naBib);
  const cor = t => CORES[t] || "var(--outro)";
  const W = 200, H = 140, GX = 22, GY = 64;

  const porId = new Map(DADOS.nos.map(n => [n.id, n]));
  (() => {
    const bib = DADOS.nos.find(n => n.sigla.startsWith("SVBIBDC"));
    const marca = n => { n.naBib = true; DADOS.nos.filter(f => f.pai === n.id).forEach(marca); };
    if (bib) marca(bib);
  })();
  DADOS.nos.forEach(n => {
    // Departamento: chefe e vice são docentes e não aparecem; quem responde no card é a secretaria
    n.ehDepto = n.tipo === DEPTO;
    // no organograma de docentes, o departamento mostra o chefe (docente); nos outros, a secretaria
    n.secDepto = n.ehDepto && MODO !== "docentes";
    n.chefes = n.pessoas.filter(p => p.papel === (n.secDepto ? "secretario" : "chefe"));
    n.semChefe = n.ativo && n.chefes.length === 0;
  });


  const svg = d3.select("#mapa");
  const g = svg.append("g");
  const gLinks = g.append("g"), gNos = g.append("g");
  const zoom = d3.zoom().scaleExtent([0.15, 2.5]).on("zoom", e => g.attr("transform", e.transform));
  svg.call(zoom).on("dblclick.zoom", null);

  let mostrarInativos = false, filtro = null;
  const recolhidos = new Set();

  function montarArvore() {
    const nos = DADOS.nos.filter(visivel);
    const ids = new Set(nos.map(n => n.id));
    // setor ativo cujo pai está oculto/ausente: liga na raiz
    const raiz = nos.find(n => n.pai === null && n.tipo === "Unidade") || nos.find(n => n.pai === null);
    const linhas = nos.map(n => ({ ...n, paiEf: n === raiz ? null : (ids.has(n.pai) ? n.pai : raiz.id) }));
    const h = d3.stratify().id(d => d.id).parentId(d => d.paiEf)(linhas);
    h.sort((a, b) =>
      (b.data.ativo - a.data.ativo) ||
      (ORDEM_TIPO.indexOf(a.data.tipo) - ORDEM_TIPO.indexOf(b.data.tipo)) ||
      ((b.height > 0) - (a.height > 0)) ||
      a.data.sigla.localeCompare(b.data.sigla, "pt"));
    h.each(d => { if (d.children && recolhidos.has(d.data.id)) { d._children = d.children; d.children = null; } });
    return h;
  }

  let incluirApoio = true;
  const fmtPct = v => v.toLocaleString("pt-BR", { maximumFractionDigits: 1 }) + "%";
  const filhosDe = new Map();
  DADOS.nos.forEach(n => { if (n.pai !== null) { if (!filhosDe.has(n.pai)) filhosDe.set(n.pai, []); filhosDe.get(n.pai).push(n); } });
  const marcaGente = n => (n.temGente = (filhosDe.get(n.id) || []).map(marcaGente).some(Boolean) || n.equipe.length > 0);
  DADOS.nos.filter(n => n.pai === null).forEach(marcaGente);
  function calcular() {
    const visita = n => {
      const somadas = n.pessoas.filter(p => p.conta && (p.anexo === "II" || incluirApoio));
      n.propChefia = somadas.filter(p => p.anexo === "II").reduce((s, p) => s + p.pct, 0);
      n.propApoio = somadas.filter(p => p.anexo === "III").reduce((s, p) => s + p.pct, 0);
      n.ramoChefia = n.propChefia; n.ramoApoio = n.propApoio;
      (filhosDe.get(n.id) || []).filter(conta).forEach(f => { visita(f); n.ramoChefia += f.ramoChefia; n.ramoApoio += f.ramoApoio; });
      n.proprio = n.propChefia + n.propApoio; n.ramo = n.ramoChefia + n.ramoApoio;
    };
    DADOS.nos.filter(n => n.pai === null).forEach(visita);
    const raiz = DADOS.nos.find(n => n.pai === null && n.tipo === "Unidade");
    document.getElementById("nSoma").textContent = fmtPct(raiz ? raiz.ramo : 0);
  }

  function areas() {
    const raiz = DADOS.nos.find(n => n.pai === null && n.tipo === "Unidade");
    const kids = (filhosDe.get(raiz.id) || []).filter(conta);
    const lista = [];
    // Diretoria: a chefia própria numa linha; a secretaria (assessoria/apoio, Anexo III, lotada na Diretoria) em outra
    if (raiz.propChefia) lista.push({ nome: "Diretoria (próprio)", sub: "chefia lotada na própria Diretoria", chefia: raiz.propChefia, apoio: 0, ids: [raiz.id] });
    const secDir = raiz.pessoas.filter(p => p.anexo === "III" && p.conta);
    if (secDir.length) lista.push({
      nome: "Secretaria da Diretoria",
      sub: secDir.map(p => p.nome.split(" ")[0]).join(", ") + (incluirApoio ? "" : " · não somado"),
      chefia: 0, apoio: raiz.propApoio, ids: [raiz.id] });
    const deptos = kids.filter(n => n.tipo === "Departamento de Ensino");
    kids.filter(n => n.tipo !== "Departamento de Ensino").forEach(n =>
      lista.push({ nome: n.nome, sub: n.sigla + (visivel(n) ? "" : " · oculto no organograma"), chefia: n.ramoChefia, apoio: n.ramoApoio, ids: [n.id], bib: n.naBib }));
    if (deptos.length) lista.push({
      nome: "Departamentos de Ensino", sub: `${deptos.length} departamentos${mostrarDeptos ? "" : " · ocultos no organograma"}`,
      chefia: deptos.reduce((s, n) => s + n.ramoChefia, 0), apoio: deptos.reduce((s, n) => s + n.ramoApoio, 0), ids: deptos.map(n => n.id) });
    lista.forEach(a => a.total = a.chefia + a.apoio);
    lista.sort((a, b) => b.total - a.total || a.nome.localeCompare(b.nome, "pt"));
    return { lista, total: raiz.ramo };
  }
  function desenharResumo() {
    const { lista, total } = areas();
    const max = Math.max(...lista.map(a => a.total), 1);
    const pctTot = v => total ? (v / total * 100).toLocaleString("pt-BR", { maximumFractionDigits: 1 }) + "%" : "–";
    const el = document.getElementById("resumo");
    el.innerHTML = `
      <button class="fechar" aria-label="Fechar resumo">×</button>
      <h2>Consumo por grande área</h2>
      <p class="desc">Soma das % de gratificação (do Reitor) de cada área e de tudo abaixo dela · ${incluirApoio ? "chefia (Anexo II) + apoio (Anexo III)" : "só chefia (Anexo II)"} · entre parênteses, a fatia do total da unidade</p>
      ${lista.map((a, i) => `
        <div class="area" data-i="${i}" title="Clique para localizar no organograma">
          <span class="nm">${esc(a.nome)} <small>${esc(a.sub)}</small></span>
          <span class="vl">${fmtPct(a.total)}<small>(${pctTot(a.total)})</small></span>
          <div class="trilho"><div class="barra" style="width:${(a.total / max * 100).toFixed(1)}%"></div></div>
          ${incluirApoio && a.apoio ? `<span class="det">chefia ${fmtPct(a.chefia)} + apoio ${fmtPct(a.apoio)}</span>` : ""}
        </div>`).join("")}
      <div class="area total"><span class="nm">Total da unidade <small>todos os setores ativos</small></span><span class="vl">${fmtPct(total)}<small>(100%)</small></span></div>
      ${tabelaApoio()}`;
    el.querySelector(".fechar").onclick = () => alternarResumo(false);
    el.querySelectorAll("table.apoio tr[data-set]").forEach(tr => tr.onclick = () => {
      const id = +tr.dataset.set, n = porId.get(id);
      revelar([id]);
      localizar([id]);
    });
    el.querySelectorAll(".area[data-i]").forEach(row => row.onclick = () => {
      const a = lista[+row.dataset.i];
      revelar(a.ids);
      localizar(a.ids);
    });
  }
  // liga "mostrar secretarias"/"mostrar Biblioteca" se algum setor a localizar estiver oculto no desenho
  function revelar(ids) {
    const nos = ids.map(id => porId.get(id));
    let muda = false;
    if (!mostrarDeptos && nos.some(n => n.tipo === DEPTO)) { mostrarDeptos = document.getElementById("mostraDeptos").checked = true; muda = true; }
    if (!mostrarBib && nos.some(n => n.naBib)) { mostrarBib = document.getElementById("mostraBib").checked = true; muda = true; }
    if (muda) atualizarTudo();
  }
  function tabelaApoio() {
    // secretárias de departamento (Sec Depto Ens Usp) ficam fora desta lista
    const linhas = [];
    DADOS.nos.filter(conta).forEach(n => n.pessoas.filter(p => p.anexo === "III" && !/^sec\s+depto\s+ens\s+usp/i.test((p.funcao || "").trim())).forEach(p => linhas.push({ p, n })));
    if (!linhas.length) return "";
    linhas.sort((a, b) => b.p.pct - a.p.pct || a.p.nome.localeCompare(b.p.nome, "pt"));
    const soma = linhas.filter(l => l.p.conta).reduce((s, l) => s + l.p.pct, 0);
    return `<h3>Assessoria / apoio (Anexo III) · ${linhas.length} ${linhas.length === 1 ? "pessoa" : "pessoas"}${incluirApoio ? "" : " · não somado"}</h3>
      <table class="apoio ${incluirApoio ? "" : "off"}">${linhas.map(({ p, n }) => `
        <tr data-set="${n.id}" title="Clique para localizar o setor"><td><b>${esc(p.nome)}</b><br><small>${esc(p.funcao)} · nível ${String(p.nivel).padStart(2, "0")}</small></td>
        <td><small>${esc(n.sigla)}</small></td>
        <td class="n">${fmtPct(p.pct)}${p.conta ? "" : "<br><small>mesma vaga</small>"}</td></tr>`).join("")}
        <tr><td><b>Soma</b></td><td></td><td class="n">${fmtPct(soma)}</td></tr>
      </table>`;
  }
  function alternarResumo(abrir) {
    const el = document.getElementById("resumo");
    abrir = abrir ?? !el.classList.contains("aberto");
    el.classList.toggle("aberto", abrir);
    document.getElementById("btResumo").setAttribute("aria-pressed", abrir);
  }
  function localizar(ids) {
    const alvo = new Set();
    const marca = id => { alvo.add(id); (filhosDe.get(id) || []).forEach(f => marca(f.id)); };
    ids.forEach(marca);
    gNos.selectAll("g.node").classed("apagado", d => !alvo.has(d.data.id)).classed("realce", false);
    gLinks.selectAll("path.link").classed("apagado", d => !alvo.has(d.target.data.id));
  }

  function estatisticas() {
    const todos = DADOS.nos.filter(conta);
    // no de docentes, os números são dos departamentos (a Diretoria fica de fora da contagem)
    // no de estagiários, só os setores que têm estagiário (sem os que só ligam um ramo)
    const at = MODO === "docentes" ? todos.filter(n => n.tipo === DEPTO)
             : MODO === "estagiarios" ? todos.filter(n => n.equipe.length > 0) : todos;
    document.getElementById("nTotal").textContent = at.length;
    document.getElementById("nCom").textContent = at.filter(n => !n.semChefe).length;
    document.getElementById("nSem").textContent = at.filter(n => n.semChefe).length;
    document.getElementById("nPessoas").textContent = todos.reduce((s, n) => s + n.equipe.length, 0);
    // "sem chefe" some no de docentes se todos os departamentos têm chefe
    if (MODO === "docentes") document.getElementById("stSem").style.display = at.some(n => n.semChefe) ? "" : "none";
  }

  // vice no card: só no organograma de docentes (Vice Ch Depart, Vice Dir…)
  function linhaVice(n) {
    if (MODO !== "docentes" || !n.ativo) return "";
    const v = n.pessoas.filter(p => p.papel === "vice");
    if (!v.length) return "";
    return `<div class="vice" title="${esc(v.map(p => p.nome + " · " + p.funcao).join("\n"))}"><small>Vice:</small> ${esc(v[0].nome)}${v.length > 1 ? ` <small>+${v.length - 1}</small>` : ""}</div>`;
  }
  function linhaChefe(n) {
    if (!n.ativo) return `Desativado em ${fmtData(n.desativado) || "—"}`;
    if (!n.chefes.length) return n.secDepto ? "⚠ Sem secretaria designada" : "⚠ Sem chefe designado";
    const c = n.chefes[0];
    const extra = n.chefes.length > 1 ? ` <small>+${n.chefes.length - 1}</small>` : "";
    const pill = c.pct != null ? `<span class="pct" title="${esc(c.funcao)} · nível ${String(c.nivel).padStart(2, "0")}">${fmtPct(c.pct)}</span>` : "";
    return `<span class="nm">${esc(c.nome)}${extra}</span>${pill}`;
  }
  const VINCULOS = [["Servidor", "serv."], ["Docente", "doc."], ["Estagiário", "estag."]];
  const porVinculo = n => VINCULOS.map(([v, ab]) => ({ v, ab, lista: n.equipe.filter(p => p.vinculo === v) })).filter(g => g.lista.length);
  function linhaEquipe(n) {
    if (!n.ativo) return "";
    if (!n.equipe.length) return FUNC ? `<div class="equipe vazia">👥 ninguém lotado</div>` : "";
    const det = porVinculo(n).map(g => `${g.lista.length} ${g.ab}`).join(" · ");
    return `<div class="equipe" data-id="${n.id}">👥 <b>${n.equipe.length}</b> <small>${n.equipe.length === 1 ? "pessoa" : "pessoas"} · ${det}</small></div>`;
  }
  // dica ao passar o mouse sobre a linha de pessoas do card
  const dica = document.getElementById("dica");
  function mostrarDica(e, n) {
    const MAX = 25;
    let resto = MAX;
    dica.innerHTML = `<h4>${esc(n.sigla)} · ${n.equipe.length} ${n.equipe.length === 1 ? "pessoa" : "pessoas"}</h4>` +
      porVinculo(n).map(g => {
        const mostra = g.lista.slice(0, Math.max(resto, 0)); resto -= mostra.length;
        return mostra.length ? `<div class="vinc">${esc(g.v)} (${g.lista.length})</div>` +
          mostra.map(p => `<div class="p">${esc(p.nome)}${p.funcao ? ` <small>· ${esc(p.funcao)}</small>` : ""}</div>`).join("") : "";
      }).join("") +
      (n.equipe.length > MAX ? `<div class="vinc">+${n.equipe.length - MAX} · clique no setor para ver todos</div>` : "");
    dica.style.display = "block";
    moverDica(e);
  }
  function moverDica(e) {
    const r = dica.getBoundingClientRect();
    let x = e.clientX + 14, y = e.clientY + 14;
    if (x + r.width > window.innerWidth - 8) x = e.clientX - r.width - 14;
    if (y + r.height > window.innerHeight - 8) y = Math.max(8, window.innerHeight - r.height - 8);
    dica.style.left = x + "px"; dica.style.top = y + "px";
  }
  document.getElementById("mapa").addEventListener("mouseover", e => {
    const el = e.target.closest(".equipe[data-id]");
    if (el) mostrarDica(e, porId.get(+el.dataset.id));
  });
  document.getElementById("mapa").addEventListener("mousedown", () => { dica.style.display = "none"; });
  document.getElementById("mapa").addEventListener("mousemove", e => { if (dica.style.display === "block") moverDica(e); });
  document.getElementById("mapa").addEventListener("mouseout", e => {
    const el = e.target.closest(".equipe[data-id]");
    if (el && !el.contains(e.relatedTarget)) dica.style.display = "none";
  });
  function linhaRamo(d) {
    if (!FUNC) return "";
    const n = d.data;
    if (!n.ativo) return "";
    const temFilhos = (filhosDe.get(n.id) || []).some(visivel);
    const qtApoio = n.pessoas.filter(p => p.papel === "apoio" && p.conta).length;
    const esq = qtApoio ? (incluirApoio ? `<span class="pct apoio" title="Assessoria/apoio (Anexo III)">apoio ${qtApoio}× · ${fmtPct(n.propApoio)}</span>`
                                        : `<span style="text-decoration:line-through" title="Anexo III não somado">apoio ${qtApoio}×</span>`)
                        : `<span>próprio ${fmtPct(n.proprio)}</span>`;
    if (temFilhos) return `<div class="ramo">${esq}<span>Σ ramo <b>${fmtPct(n.ramo)}</b></span></div>`;
    return `<div class="ramo"><span></span><span>Σ <b>${fmtPct(n.proprio)}</b></span></div>`;
  }
  const esc = s => String(s ?? "").replace(/[&<>"]/g, c => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;" }[c]));
  const fmtData = s => s ? s.split("-").reverse().join("/") : "";

  const MAXCOL = 6, GCOL = 30, STUB = 18;
  // largura máxima de uma linha (cabem 4 caixas); passou disso, os seguintes descem para a linha de baixo
  const LARG_MAX = 4 * W + 3 * GX, TR = 12;
  // layout de organograma: irmãos lado a lado (empilhar sugere subordinação).
  // A Diretoria e os setores logo abaixo dela ficam alinhados numa linha só. Daí para baixo, irmãos
  // que não cabem em LARG_MAX quebram em novas linhas, ligadas ao pai por um tronco à esquerda:
  // ramos diferentes não precisam estar alinhados entre si, e o desenho cresce na vertical.
  function layout(d) {
    const kids = d.children || [];
    d.linhas = null;
    if (!kids.length) { d.w = W; d.h = H; return; }
    // só os Departamentos sob a Diretoria vão empilhados em colunas, para compactar;
    // no de docentes eles são o assunto e ficam lado a lado
    const empilha = k => !k.children && d.depth === 0 && MODO !== "docentes" && k.data.tipo === DEPTO;
    const itens = [];
    let col = null, tipoAnt = null;
    kids.forEach(k => {
      if (empilha(k)) {
        if (!col || col.itens.length >= MAXCOL || k.data.tipo !== tipoAnt) { col = { itens: [], w: W + STUB }; itens.push(col); }
        col.itens.push(k); tipoAnt = k.data.tipo;
        col.h = col.itens.length * (H + GCOL) - GCOL;
        k.w = W; k.h = H; k.linhas = null;
        return;
      }
      layout(k);
      itens.push({ sub: k, w: k.w, h: k.h, folha: !k.children });
    });
    // os setores logo abaixo da Diretoria ficam todos alinhados numa linha só; a quebra vale dos níveis abaixo
    const lim = d.depth === 0 ? Infinity : LARG_MAX;
    // folhas irmãs consecutivas ficam juntas, quebrando em linhas de até LARG_MAX
    const grupos = [];
    itens.forEach(it => {
      const ult = grupos[grupos.length - 1];
      if (it.folha && ult && ult.folha && ult.w + GX + it.w <= lim) { ult.itens.push(it); ult.w += GX + it.w; }
      else grupos.push({ folha: !!it.folha, itens: [it], w: it.w });
    });
    const cap = Math.max(lim, ...grupos.map(gr => gr.w));
    const linhas = [];
    let lin = null;
    grupos.forEach(gr => {
      if (!lin || lin.w + GX + gr.w > cap) { lin = { itens: [], w: -GX, h: 0 }; linhas.push(lin); }
      lin.itens.push(...gr.itens); lin.w += GX + gr.w;
      lin.h = Math.max(lin.h, ...gr.itens.map(it => it.h));
    });
    d.linhas = linhas;
    d.larg = Math.max(...linhas.map(l => l.w));
    d.w = Math.max(W, d.larg + (linhas.length > 1 ? 2 * TR : 0));
    d.h = H + linhas.reduce((s, l) => s + GY + l.h, 0);
  }
  function posicionar(d, x, y) {
    d.x = x; d.y = y;
    if (!d.linhas) return;
    const varias = d.linhas.length > 1, x0 = x - d.larg / 2;
    d.troncoX = x0 - TR;
    let yl = y + H + GY;
    d.linhas.forEach((lin, r) => {
      // uma linha só: centrada sob o pai · várias: alinhadas à esquerda, junto ao tronco
      let cur = varias ? x0 : x - lin.w / 2;
      lin.itens.forEach(it => {
        if (it.sub) { posicionar(it.sub, cur + it.w / 2, yl); it.sub.via = null; it.sub.linha = r; it.sub.yBus = yl - GY / 2; }
        else it.itens.forEach((k, i) => {
          k.y = yl + i * (H + GCOL); k.x = cur + STUB + W / 2; k.via = cur + 6;
          k.linha = r; k.yBus = yl - GY / 2;
        });
        cur += it.w + GX;
      });
      yl += lin.h + GY;
    });
  }
  function caminho(l) {
    const s = l.source, t = l.target, y1 = s.y + H;
    const ini = t.linha > 0
      ? `M${s.x},${y1}V${y1 + GY / 2}H${s.troncoX}V${t.yBus}`
      : `M${s.x},${y1}V${t.yBus}`;
    if (t.via == null) return `${ini}H${t.x}V${t.y}`;
    return `${ini}H${t.via}V${t.y + H / 2}H${t.x - W / 2}`;
  }

  function render(anima = true) {
    const raiz = montarArvore();
    layout(raiz); posicionar(raiz, 0, 0);
    const t = svg.transition().duration(anima ? 350 : 0);

    const links = gLinks.selectAll("path.link").data(raiz.links(), d => d.target.data.id);
    links.exit().remove();
    links.enter().append("path").attr("class", "link").attr("d", caminho)
      .merge(links)
      .transition(t)
      .attr("d", caminho);

    const nos = gNos.selectAll("g.node").data(raiz.descendants(), d => d.data.id);
    nos.exit().remove();
    const ent = nos.enter().append("g").attr("class", "node")
      .attr("transform", d => `translate(${d.x},${d.y})`);
    ent.append("foreignObject").attr("x", -W / 2).attr("y", 0).attr("width", W).attr("height", H)
      .append("xhtml:div").attr("class", "org-card")
      // funcionários: página do setor · docentes/estagiários: a lista deles no setor
      .on("click", (e, d) => { window.location.href = FUNC ? urlSetor(d.data.sigla) : URL_LISTA.replace("__SIGLA__", encodeURIComponent(d.data.sigla)); });
    const tg = ent.append("g").attr("class", "toggle").attr("transform", `translate(0,${H + 11})`)
      .on("click", (e, d) => {
        const id = d.data.id;
        recolhidos.has(id) ? recolhidos.delete(id) : recolhidos.add(id);
        render();
      });
    tg.append("circle").attr("r", 9);
    tg.append("text");

    const todos = ent.merge(nos);
    todos.transition(t).attr("transform", d => `translate(${d.x},${d.y})`);
    todos.select(".org-card")
      .attr("class", d => "org-card" + (d.data.semChefe ? " sem" : "") + (!d.data.ativo ? " inativo" : ""))
      .style("--cor", d => cor(d.data.tipo))
      .html(d => `
        <div class="topo"><span class="sigla">${esc(d.data.sigla)}</span><span class="tipo">${esc(d.data.tipo === "Departamento de Ensino" ? "Depto. Ensino" : d.data.tipo)}</span></div>
        <div class="nome" title="${esc(d.data.nome)}">${esc(d.data.nome)}</div>
        <div class="chefe">${linhaChefe(d.data)}</div>
        ${d.data.ativo && d.data.chefes.length ? `<div class="fnc" title="${esc(d.data.chefes[0].funcao)}">${esc(d.data.chefes[0].funcao)}</div>` : ""}
        ${linhaVice(d.data)}
        ${linhaEquipe(d.data)}
        ${linhaRamo(d)}`);
    todos.select(".toggle").style("display", d => (d.children || d._children) ? null : "none");
    todos.select(".toggle text").text(d => d._children ? `+${d._children.length}` : "−");

    aplicarFiltro();
    return raiz;
  }

  function aplicarFiltro() {
    const termo = document.getElementById("busca").value.trim().toLocaleLowerCase("pt");
    const norm = s => (s || "").normalize("NFD").replace(/[̀-ͯ]/g, "").toLocaleLowerCase("pt");
    const tq = norm(termo);
    const casa = n => {
      if (tq) return [n.sigla, n.nome, ...n.pessoas.map(p => p.nome), ...n.equipe.map(p => p.nome), String(n.id)].some(s => norm(s).includes(tq));
      if (filtro === "sem") return n.semChefe;
      if (filtro === "com") return n.ativo && !n.semChefe;
      return null;
    };
    const ativoFiltro = tq || filtro;
    gNos.selectAll("g.node")
      .classed("apagado", d => ativoFiltro && !casa(d.data))
      .classed("realce", d => !!(tq && casa(d.data)));
    gLinks.selectAll("path.link").classed("apagado", !!ativoFiltro);
    ["stCom", "stSem", "stTotal"].forEach(id => document.getElementById(id).setAttribute("aria-pressed",
      (id === "stSem" && filtro === "sem") || (id === "stCom" && filtro === "com") ? "true" : "false"));
  }

  // modo "largura" (padrão): ocupa toda a largura, alinhado no topo · modo "tela": cabe inteiro na tela
  function ajustar(dur = 500, modo = "largura") {
    const box = g.node().getBBox();
    const { width, height } = svg.node().getBoundingClientRect();
    if (!box.width) return;
    const k = modo === "tela"
      ? Math.min(width / (box.width + 80), height / (box.height + 80), 1.1)
      : Math.min(width / (box.width + 40), 2.5);
    const tx = width / 2 - k * (box.x + box.width / 2);
    const ty = modo === "tela" || k * box.height + 40 <= height
      ? (height - k * box.height) / 2 - k * box.y
      : 20 - k * box.y;
    svg.transition().duration(dur).call(zoom.transform, d3.zoomIdentity.translate(tx, ty).scale(k));
  }

  function atualizarRotulos() {
    document.getElementById("legenda").innerHTML =
      ORDEM_TIPO.filter(t => mostrarDeptos || t !== DEPTO).map(t => `<span><i style="background:${cor(t)}"></i>${t}</span>`).join("") +
      `<span class="semchefe"><i></i>Sem chefe designado</span>`;
    document.getElementById("sub").textContent = `Dados de ${DADOS.gerado}`;
    const nos = DADOS.nos.filter(conta);
    const qt = nos.reduce((s, n) => s + n.pessoas.filter(p => p.anexo === "III" && p.conta).length, 0);
    const sets = nos.filter(n => n.pessoas.some(p => p.anexo === "III")).map(n => n.sigla);
    const lista = sets.length > 4 ? sets.slice(0, 3).join(", ") + ` e mais ${sets.length - 3}` : sets.join(", ");
    document.getElementById("lbApoio").textContent =
      `somar apoio (Anexo III) · ${qt}`;
    document.getElementById("lbApoio").parentElement.title = `Assessoria/apoio: ${qt} ${qt === 1 ? "função" : "funções"}${sets.length ? " em " + lista : ""} · lista no painel Resumo por área`;
  }
  function atualizarTudo() { calcular(); atualizarRotulos(); estatisticas(); render(false); desenharResumo(); }

  // eventos
  document.getElementById("busca").addEventListener("input", aplicarFiltro);
  document.getElementById("incluiApoio").addEventListener("change", e => {
    incluirApoio = e.target.checked; atualizarTudo();
    const comApoio = new Set(DADOS.nos.filter(n => n.pessoas.some(p => p.anexo === "III")).map(n => n.id));
    gNos.selectAll("g.node").classed("realce", d => comApoio.has(d.data.id));
    setTimeout(aplicarFiltro, 1800);
  });
  document.getElementById("mostraBib").addEventListener("change", e => {
    mostrarBib = e.target.checked;
    atualizarTudo(); setTimeout(ajustar, 50);
  });
  document.getElementById("mostraDeptos").addEventListener("change", e => {
    mostrarDeptos = e.target.checked;
    atualizarTudo(); setTimeout(ajustar, 50);
  });
  document.getElementById("btExpandir").onclick = () => { recolhidos.clear(); render(); setTimeout(ajustar, 380); };
  document.getElementById("btRecolher").onclick = () => {
    DADOS.nos.forEach(n => { if (n.pai !== null) recolhidos.add(n.id); });
    render(); setTimeout(ajustar, 380);
  };
  document.getElementById("btResumo").onclick = () => alternarResumo();
  document.getElementById("btAjustar").onclick = () => ajustar(500, "tela");
  document.getElementById("stSem").onclick = () => { filtro = filtro === "sem" ? null : "sem"; aplicarFiltro(); };
  document.getElementById("stCom").onclick = () => { filtro = filtro === "com" ? null : "com"; aplicarFiltro(); };
  document.getElementById("stTotal").onclick = () => { filtro = null; document.getElementById("busca").value = ""; aplicarFiltro(); };
  function dimensionar() {
    const el = document.getElementById("organograma");
    el.style.height = Math.max(420, window.innerHeight - el.getBoundingClientRect().top - window.scrollY - 30) + "px";
  }
  // docentes: árvore larga e rasa, cabe melhor inteira na tela
  const MODO_AJUSTE = MODO === "docentes" ? "tela" : "largura";
  window.addEventListener("resize", () => { dimensionar(); ajustar(0, MODO_AJUSTE); });

  dimensionar();
  calcular();
  atualizarRotulos();
  desenharResumo();
  estatisticas();
  render(false);
  ajustar(0, MODO_AJUSTE);
</script>
@endif
@endsection
