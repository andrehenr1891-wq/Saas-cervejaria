<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $cfg['seo_titulo'] ?? $site->titulo }}</title>
    <meta name="description" content="{{ $cfg['seo_descricao'] ?? ($site->titulo . ' — Cervejas artesanais e chope para eventos.') }}">
    <meta property="og:title" content="{{ $cfg['seo_titulo'] ?? $site->titulo }}">
    <meta property="og:description" content="{{ $cfg['seo_descricao'] ?? $site->titulo }}">
    @if(!empty($cfg['og_image_path']))
        <meta property="og:image" content="{{ url('/midia/' . $cfg['og_image_path']) }}">
    @endif
    <style>
        :root {
            --primaria: {{ $cfg['cor_primaria'] ?? '#b45309' }};
            --secundaria: {{ $cfg['cor_secundaria'] ?? '#1e293b' }};
            --fundo: {{ $cfg['cor_fundo'] ?? ($site->modelo === 'moderno' ? '#0f172a' : ($site->modelo === 'artesanal' ? '#fefce8' : '#ffffff')) }};
            --texto: {{ $site->modelo === 'moderno' ? '#f8fafc' : '#1e293b' }};
            --card-bg: {{ $site->modelo === 'moderno' ? 'rgba(30,41,59,.7)' : 'rgba(255,255,255,.85)' }};
        }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, -apple-system, sans-serif; background: var(--fundo); color: var(--texto); line-height: 1.6; }
        header { background: var(--secundaria); color: #fff; padding: 1rem; position: sticky; top: 0; z-index: 30; }
        .nav-wrap { max-width: 1140px; margin: 0 auto; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem; }
        .brand { display: flex; align-items: center; gap: .6rem; color: #fff; text-decoration: none; font-weight: 800; font-size: 1.15rem; }
        .brand img { height: 38px; width: auto; border-radius: 6px; object-fit: contain; }
        nav { display: flex; flex-wrap: wrap; gap: .85rem; }
        nav a { color: #fff; text-decoration: none; font-size: .9rem; font-weight: 500; }
        nav a:hover { text-decoration: underline; }
        main { max-width: 1140px; margin: 0 auto; padding: 1.5rem 1rem 5rem; }
        .hero { padding: 2.5rem 1.75rem; border-radius: 14px; background: var(--primaria); color: #fff; margin-bottom: 2rem; position: relative; overflow: hidden; }
        .carousel { position: relative; border-radius: 14px; overflow: hidden; margin-bottom: 2rem; background: var(--secundaria); color: #fff; }
        .slide { display: none; position: relative; min-height: 320px; }
        .slide.active { display: block; }
        .slide img { width: 100%; height: 360px; object-fit: cover; display: block; filter: brightness(.55); }
        .slide-caption { position: absolute; inset: 0; display: flex; flex-direction: column; justify-content: center; padding: 2rem; max-width: 680px; }
        .slide-caption h1, .slide-caption h2 { margin: 0 0 .5rem; font-size: clamp(1.6rem, 3vw, 2.5rem); }
        .carousel-nav { position: absolute; bottom: 12px; right: 16px; display: flex; gap: 8px; }
        .carousel-nav button { background: rgba(15,23,42,.75); color: #fff; border: 1px solid rgba(255,255,255,.3); padding: .35rem .7rem; border-radius: 6px; cursor: pointer; }
        .section-title { margin: 2rem 0 1rem; font-size: 1.5rem; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1.15rem; }
        .card { border: 1px solid rgba(148,163,184,.3); background: var(--card-bg); border-radius: 12px; padding: 1rem; overflow: hidden; }
        .card img { width: 100%; height: 180px; object-fit: cover; border-radius: 8px; margin-bottom: .75rem; cursor: pointer; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: .75rem; font-weight: 700; background: var(--primaria); color: #fff; margin-right: 4px; }
        .muted { opacity: .8; font-size: .9rem; }
        input, textarea { width: 100%; padding: .65rem; margin: .4rem 0 .9rem; border: 1px solid #cbd5e1; border-radius: 6px; }
        button, .btn { display: inline-block; background: var(--primaria); color: #fff; border: 0; padding: .7rem 1.2rem; border-radius: 8px; font-weight: 700; cursor: pointer; text-decoration: none; }
        footer { background: var(--secundaria); color: #e2e8f0; padding: 2rem 1rem; font-size: .88rem; text-align: center; }
        .gate, .lgpd, .lightbox { position: fixed; left: 0; right: 0; z-index: 50; }
        .gate, .lightbox { inset: 0; background: rgba(15,23,42,.92); display: flex; align-items: center; justify-content: center; padding: 1rem; }
        .gate-box { background: #fff; color: #0f172a; max-width: 420px; width: 100%; padding: 1.75rem; border-radius: 10px; text-align: center; }
        .lightbox img { max-width: 92vw; max-height: 85vh; border-radius: 10px; }
        .lgpd { bottom: 0; background: #0f172a; color: #f8fafc; padding: .85rem 1rem; display: flex; flex-wrap: wrap; align-items: center; justify-content: center; gap: 1rem; font-size: .85rem; }
        .alert-ok { background: #dcfce7; color: #166534; padding: .75rem; border-radius: 6px; margin-bottom: 1rem; }
        .whats-float { position: fixed; right: 18px; bottom: 64px; z-index: 40; background: #16a34a; color: #fff; padding: .75rem 1.1rem; border-radius: 999px; font-weight: 700; text-decoration: none; box-shadow: 0 8px 20px rgba(0,0,0,.3); }
    </style>
</head>
<body data-modelo="{{ $site->modelo }}">
<header>
    <div class="nav-wrap">
        <a href="{{ url('/') }}" class="brand">
            @if(!empty($cfg['logo_path']))
                <img src="{{ url('/midia/' . $cfg['logo_path']) }}" alt="{{ $site->titulo }}">
            @endif
            <span>{{ $site->titulo }}</span>
        </a>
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
        @if(($banners ?? collect())->count() > 0)
            <section class="carousel" aria-label="Destaques">
                @foreach($banners as $idx => $b)
                    <div class="slide {{ $idx === 0 ? 'active' : '' }}">
                        <img src="{{ url('/midia/' . $b->imagem_path) }}" alt="{{ $b->titulo ?? $site->titulo }}">
                        <div class="slide-caption">
                            @if($b->titulo)<h1>{{ $b->titulo }}</h1>@endif
                            @if($b->subtitulo)<p>{{ $b->subtitulo }}</p>@endif
                            @if($b->cta_texto)
                                <div><a class="btn" href="{{ url($b->cta_url ?: '/orcamento') }}">{{ $b->cta_texto }}</a></div>
                            @endif
                        </div>
                    </div>
                @endforeach
                @if($banners->count() > 1)
                    <div class="carousel-nav">
                        <button type="button" onclick="moveSlide(-1)">‹</button>
                        <button type="button" onclick="moveSlide(1)">›</button>
                    </div>
                @endif
            </section>
        @else
            <section class="hero">
                <h1>{{ $site->titulo }}</h1>
                <p>{{ $cfg['texto_inicio'] ?? 'Cervejas artesanais frescas, barris e chopeiras para o seu evento.' }}</p>
                <a class="btn" style="background:var(--secundaria)" href="{{ url('/orcamento') }}">Pedir Orçamento →</a>
            </section>
        @endif

        @if(($destaques ?? collect())->count() > 0)
            <h2 class="section-title">Rótulos em Destaque</h2>
            <div class="grid">
                @foreach($destaques as $prod)
                    <div class="card">
                        @if($prod->imagem_path)
                            <img src="{{ url('/midia/' . $prod->imagem_path) }}" alt="{{ $prod->nome }}" onclick="openLightbox(this.src)">
                        @endif
                        <h3>{{ $prod->nome }}</h3>
                        <div>
                            @if($prod->estilo)<span class="badge">{{ $prod->estilo }}</span>@endif
                            @if($prod->abv)<span class="badge">{{ $prod->abv }}% ABV</span>@endif
                            @if($prod->ibu)<span class="badge">{{ $prod->ibu }} IBU</span>@endif
                        </div>
                        <p class="muted">{{ $prod->harmonizacao ? 'Harmoniza com: ' . $prod->harmonizacao : ($prod->descricao ?? '') }}</p>
                    </div>
                @endforeach
            </div>
        @endif

        @if(($galeriasCervejaria ?? collect())->count() > 0)
            <h2 class="section-title">Nossa Fábrica &amp; Taproom</h2>
            <div class="grid">
                @foreach($galeriasCervejaria->take(4) as $g)
                    <div class="card">
                        <img src="{{ url('/midia/' . $g->imagem_path) }}" alt="{{ $g->titulo ?? 'Cervejaria' }}" onclick="openLightbox(this.src)">
                        @if($g->titulo)<strong>{{ $g->titulo }}</strong>@endif
                        @if($g->descricao)<p class="muted">{{ $g->descricao }}</p>@endif
                    </div>
                @endforeach
            </div>
        @endif

        @if(($galeriasEventos ?? collect())->count() > 0)
            <h2 class="section-title">Eventos Atendidos</h2>
            <div class="grid">
                @foreach($galeriasEventos->take(4) as $g)
                    <div class="card">
                        <img src="{{ url('/midia/' . $g->imagem_path) }}" alt="{{ $g->titulo ?? 'Evento' }}" onclick="openLightbox(this.src)">
                        @if($g->titulo)<strong>{{ $g->titulo }}</strong>@endif
                        @if($g->descricao)<p class="muted">{{ $g->descricao }}</p>@endif
                    </div>
                @endforeach
            </div>
        @endif

        @if(($depoimentos ?? collect())->count() > 0)
            <h2 class="section-title">O que dizem nossos clientes</h2>
            <div class="grid">
                @foreach($depoimentos as $dep)
                    <div class="card">
                        <strong>{{ $dep->autor }}</strong>
                        <span class="muted">{{ $dep->tipo_evento ? ' · ' . $dep->tipo_evento : '' }}</span>
                        <div style="color:#f59e0b;margin:.25rem 0">{{ str_repeat('★', (int) $dep->nota) }}</div>
                        <p>"{{ $dep->texto }}"</p>
                    </div>
                @endforeach
            </div>
        @endif

    @elseif($pagina === 'sobre')
        <h1>Sobre Nós</h1>
        <p>{{ $cfg['texto_sobre'] ?? 'Conheça nossa história e produção artesanal.' }}</p>
        @if(($galeriasCervejaria ?? collect())->count() > 0)
            <h2 class="section-title">Galeria da Cervejaria</h2>
            <div class="grid">
                @foreach($galeriasCervejaria as $g)
                    <div class="card">
                        <img src="{{ url('/midia/' . $g->imagem_path) }}" alt="{{ $g->titulo ?? 'Cervejaria' }}" onclick="openLightbox(this.src)">
                        @if($g->titulo)<strong>{{ $g->titulo }}</strong>@endif
                        @if($g->descricao)<p class="muted">{{ $g->descricao }}</p>@endif
                    </div>
                @endforeach
            </div>
        @endif

    @elseif($pagina === 'cervejas' || $pagina === 'chopes')
        <h1>{{ $pagina === 'cervejas' ? 'Nossas Cervejas' : 'Nossos Chopes' }}</h1>
        <div class="grid">
            @forelse($produtos ?? [] as $prod)
                <div class="card">
                    @if($prod->imagem_path)
                        <img src="{{ url('/midia/' . $prod->imagem_path) }}" alt="{{ $prod->nome }}" onclick="openLightbox(this.src)">
                    @endif
                    <h3>{{ $prod->nome }}</h3>
                    <div>
                        @if($prod->estilo)<span class="badge">{{ $prod->estilo }}</span>@endif
                        @if($prod->abv)<span class="badge">{{ $prod->abv }}% ABV</span>@endif
                        @if($prod->ibu)<span class="badge">{{ $prod->ibu }} IBU</span>@endif
                    </div>
                    <p>{{ $prod->descricao ?? '' }}</p>
                    @if($prod->harmonizacao)
                        <p class="muted"><strong>Harmonização:</strong> {{ $prod->harmonizacao }}</p>
                    @endif
                    <a class="btn" href="{{ url('/orcamento') }}">Pedir para Evento</a>
                </div>
            @empty
                <p>Catálogo em atualização.</p>
            @endforelse
        </div>

    @elseif($pagina === 'eventos')
        <h1>Chope para Eventos</h1>
        <p>{{ $cfg['texto_eventos'] ?? 'Atendemos festas, casamentos e eventos corporativos com barris de 30L e 50L, chopeiras elétricas e suporte completo.' }}</p>
        <p><a class="btn" href="{{ url('/orcamento') }}">Calcular Chope e Solicitar Orçamento</a></p>
        @if(($galeriasEventos ?? collect())->count() > 0)
            <h2 class="section-title">Galeria de Eventos</h2>
            <div class="grid">
                @foreach($galeriasEventos as $g)
                    <div class="card">
                        <img src="{{ url('/midia/' . $g->imagem_path) }}" alt="{{ $g->titulo ?? 'Evento' }}" onclick="openLightbox(this.src)">
                        @if($g->titulo)<strong>{{ $g->titulo }}</strong>@endif
                        @if($g->descricao)<p class="muted">{{ $g->descricao }}</p>@endif
                    </div>
                @endforeach
            </div>
        @endif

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
        @if(!empty($cfg['pontos_venda']))
            <p>{{ $cfg['pontos_venda'] }}</p>
        @endif
        <div class="grid">
            @forelse($pontosVenda ?? [] as $pdv)
                <div class="card">
                    <h3>{{ $pdv->nome }}</h3>
                    <p>{{ $pdv->endereco }}{{ $pdv->cidade_uf ? ' — ' . $pdv->cidade_uf : '' }}</p>
                    @if($pdv->horario)<p class="muted">Horário: {{ $pdv->horario }}</p>@endif
                    @if($pdv->maps_url)
                        <a class="btn" href="{{ $pdv->maps_url }}" target="_blank" rel="noopener">Ver no Mapa</a>
                    @endif
                </div>
            @empty
                @if(empty($cfg['pontos_venda']))
                    <p>Consulte nossos parceiros e pontos de venda autorizados.</p>
                @endif
            @endforelse
        </div>

    @elseif($pagina === 'contato')
        <h1>Contato</h1>
        @if(!empty($cfg['horario_funcionamento']))
            <p class="muted"><strong>Horário de Funcionamento:</strong> {{ $cfg['horario_funcionamento'] }}</p>
        @endif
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

@if(!empty($cfg['whatsapp_flutuante']) && !empty($cfg['whatsapp']))
    @php $whatsDigits = preg_replace('/\D+/', '', $cfg['whatsapp']); @endphp
    @if($whatsDigits)
        <a class="whats-float" href="https://wa.me/{{ $whatsDigits }}" target="_blank" rel="noopener">WhatsApp</a>
    @endif
@endif

<footer>
    <p><strong>Beba com moderação.</strong> Venda e consumo proibidos para menores de 18 anos.</p>
    <p>
        {{ $site->titulo }}
        @if(!empty($cfg['horario_funcionamento'])) · {{ $cfg['horario_funcionamento'] }} @endif
        @if(!empty($cfg['instagram'])) · Instagram: {{ $cfg['instagram'] }} @endif
        · <a href="{{ url('/privacidade') }}" style="color:#cbd5e1;">Política de Privacidade</a>
    </p>
</footer>

<div id="lightbox" class="lightbox" style="display:none;" onclick="this.style.display='none'">
    <img id="lightbox-img" src="" alt="Visualização ampliada">
</div>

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
    let slideIdx = 0;
    function moveSlide(step) {
        const slides = document.querySelectorAll('.slide');
        if (!slides.length) return;
        slides[slideIdx].classList.remove('active');
        slideIdx = (slideIdx + step + slides.length) % slides.length;
        slides[slideIdx].classList.add('active');
    }
    function openLightbox(src) {
        document.getElementById('lightbox-img').src = src;
        document.getElementById('lightbox').style.display = 'flex';
    }
</script>
</body>
</html>
