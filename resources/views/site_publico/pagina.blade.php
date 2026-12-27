<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $cfg['seo_titulo'] ?? $site->titulo }}</title>
    <meta name="description" content="{{ $cfg['seo_descricao'] ?? ($site->titulo . ' — Cervejas artesanais e chope para eventos.') }}">
    <meta property="og:title" content="{{ $cfg['seo_titulo'] ?? $site->titulo }}">
    <meta property="og:description" content="{{ $cfg['seo_descricao'] ?? $site->titulo }}">
    <style>
        :root {
            --primaria: {{ $cfg['cor_primaria'] ?? '#b45309' }};
            --secundaria: {{ $cfg['cor_secundaria'] ?? '#1e293b' }};
            --fundo: {{ $site->modelo === 'moderno' ? '#0f172a' : ($site->modelo === 'artesanal' ? '#fefce8' : '#ffffff') }};
            --texto: {{ $site->modelo === 'moderno' ? '#f8fafc' : '#1e293b' }};
        }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, -apple-system, sans-serif; background: var(--fundo); color: var(--texto); line-height: 1.6; }
        header { background: var(--secundaria); color: #fff; padding: 1rem; }
        .nav-wrap { max-width: 1100px; margin: 0 auto; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem; }
        nav { display: flex; flex-wrap: wrap; gap: .75rem; }
        nav a { color: #fff; text-decoration: none; font-size: .9rem; font-weight: 500; }
        main { max-width: 1100px; margin: 0 auto; padding: 1.5rem 1rem 4rem; }
        .hero { padding: 2rem 1.5rem; border-radius: 10px; background: var(--primaria); color: #fff; margin-bottom: 1.5rem; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem; }
        .card { border: 1px solid rgba(148,163,184,.3); border-radius: 8px; padding: 1rem; }
        input, textarea { width: 100%; padding: .65rem; margin: .4rem 0 .9rem; border: 1px solid #cbd5e1; border-radius: 6px; }
        button { background: var(--primaria); color: #fff; border: 0; padding: .75rem 1.25rem; border-radius: 6px; font-weight: 700; cursor: pointer; }
        footer { background: var(--secundaria); color: #e2e8f0; padding: 1.5rem 1rem; font-size: .85rem; text-align: center; }
        .gate, .lgpd { position: fixed; left: 0; right: 0; z-index: 50; }
        .gate { inset: 0; background: rgba(15,23,42,.92); display: flex; align-items: center; justify-content: center; padding: 1rem; }
        .gate-box { background: #fff; color: #0f172a; max-width: 420px; width: 100%; padding: 1.75rem; border-radius: 10px; text-align: center; }
        .lgpd { bottom: 0; background: #0f172a; color: #f8fafc; padding: .85rem 1rem; display: flex; flex-wrap: wrap; align-items: center; justify-content: center; gap: 1rem; font-size: .85rem; }
        .alert-ok { background: #dcfce7; color: #166534; padding: .75rem; border-radius: 6px; margin-bottom: 1rem; }
    </style>
</head>
<body data-modelo="{{ $site->modelo }}">
<header>
    <div class="nav-wrap">
        <strong>{{ $site->titulo }}</strong>
        <nav>
            <a href="{{ url('/') }}">Início</a>
            <a href="{{ url('/sobre') }}">Sobre</a>
            <a href="{{ url('/cervejas') }}">Cervejas</a>
            <a href="{{ url('/chopes') }}">Chopes</a>
            <a href="{{ url('/eventos') }}">Eventos</a>
            <a href="{{ url('/orcamento') }}">Orçamento</a>
            <a href="{{ url('/pontos-de-venda') }}">Pontos de Venda</a>
            <a href="{{ url('/contato') }}">Contato</a>
            <a href="{{ url('/privacidade') }}">Privacidade</a>
        </nav>
    </div>
</header>

<main>
    @if(session('flash_sucesso'))
        <div class="alert-ok">{{ session('flash_sucesso') }}</div>
    @endif

    @if($pagina === 'inicio')
        <section class="hero">
            <h1>{{ $site->titulo }}</h1>
            <p>{{ $cfg['texto_inicio'] ?? 'Cervejas artesanais frescas, barris e chopeiras para o seu evento.' }}</p>
            <a href="{{ url('/orcamento') }}" style="color:#fff;font-weight:700;">Pedir Orçamento →</a>
        </section>
    @elseif($pagina === 'sobre')
        <h1>Sobre Nós</h1>
        <p>{{ $cfg['texto_sobre'] ?? 'Conheça nossa história e produção artesanal.' }}</p>
    @elseif($pagina === 'cervejas' || $pagina === 'chopes')
        <h1>{{ $pagina === 'cervejas' ? 'Nossas Cervejas' : 'Nossos Chopes' }}</h1>
        <div class="grid">
            @forelse($produtos ?? [] as $prod)
                <div class="card">
                    <h3>{{ $prod->nome }}</h3>
                    <p>{{ $prod->descricao ?? '' }}</p>
                </div>
            @empty
                <p>Catálogo em atualização.</p>
            @endforelse
        </div>
    @elseif($pagina === 'eventos')
        <h1>Chope para Eventos</h1>
        <p>{{ $cfg['texto_eventos'] ?? 'Atendemos festas, casamentos e eventos corporativos com barris e chopeiras.' }}</p>
        <a href="{{ url('/orcamento') }}"><button type="button">Solicitar Orçamento</button></a>
    @elseif($pagina === 'orcamento')
        <h1>Pedido de Orçamento</h1>
        <form method="POST" action="{{ url('/orcamento') }}">
            @csrf
            <label>Nome</label><input type="text" name="nome" required>
            <label>E-mail</label><input type="email" name="email" required>
            <label>Telefone / WhatsApp</label><input type="text" name="telefone">
            <label>Data do Evento</label><input type="date" name="data_evento">
            <label>Público Estimado (pessoas)</label><input type="number" id="pub-est" name="publico_estimado" min="1" oninput="calcOrc()">
            <div id="pub-sug" style="font-size:.88rem;font-weight:700;color:var(--primaria);margin-bottom:.75rem;"></div>
            <label>Detalhes do Pedido</label><textarea name="mensagem" rows="4" required></textarea>
            <button type="submit">Enviar Pedido de Orçamento</button>
        </form>
        <script>
        function calcOrc() {
            const p = Number(document.getElementById('pub-est').value || 0);
            if (p > 0) {
                const l = Math.ceil(p * 1.5);
                document.getElementById('pub-sug').textContent = `Sugestão estimada para 5h de evento: ~${l} litros de chope (${Math.ceil(l / 50)} barris de 50L).`;
            }
        }
        </script>
    @elseif($pagina === 'pontos_de_venda')
        <h1>Pontos de Venda</h1>
        <p>{{ $cfg['pontos_venda'] ?? 'Consulte nossos parceiros e pontos de venda autorizados.' }}</p>
    @elseif($pagina === 'contato')
        <h1>Contato</h1>
        <form method="POST" action="{{ url('/contato') }}">
            @csrf
            <label>Nome</label><input type="text" name="nome" required>
            <label>E-mail</label><input type="email" name="email" required>
            <label>Telefone</label><input type="text" name="telefone">
            <label>Mensagem</label><textarea name="mensagem" rows="4" required></textarea>
            <button type="submit">Enviar Mensagem</button>
        </form>
    @elseif($pagina === 'privacidade')
        <h1>Política de Privacidade (LGPD)</h1>
        <p>Os dados informados nos formulários de orçamento e contato são utilizados exclusivamente pela {{ $site->titulo }} para atendimento da sua solicitação, em conformidade com a Lei Geral de Proteção de Dados (Lei nº 13.709/2018).</p>
    @endif
</main>

<footer>
    <p><strong>Beba com moderação.</strong> Venda e consumo proibidos para menores de 18 anos.</p>
    <p>{{ $site->titulo }} · <a href="{{ url('/privacidade') }}" style="color:#cbd5e1;">Política de Privacidade</a></p>
</footer>

<div id="age-gate" class="gate" style="display:none;">
    <div class="gate-box">
        <h2>Você tem 18 anos ou mais?</h2>
        <p>O conteúdo deste site é destinado exclusivamente a maiores de 18 anos.</p>
        <button type="button" onclick="localStorage.setItem('maior_18','1');document.getElementById('age-gate').style.display='none';">Sim, sou maior de 18 anos</button>
    </div>
</div>
<div id="lgpd-banner" class="lgpd" style="display:none;">
    <span>Utilizamos cookies essenciais para funcionamento do site. Veja nossa <a href="{{ url('/privacidade') }}" style="color:#fbbf24;">Política de Privacidade</a>.</span>
    <button type="button" onclick="localStorage.setItem('lgpd_ok','1');document.getElementById('lgpd-banner').style.display='none';">Aceitar</button>
</div>
<script>
    if (!localStorage.getItem('maior_18')) document.getElementById('age-gate').style.display = 'flex';
    if (!localStorage.getItem('lgpd_ok')) document.getElementById('lgpd-banner').style.display = 'flex';
</script>
</body>
</html>
