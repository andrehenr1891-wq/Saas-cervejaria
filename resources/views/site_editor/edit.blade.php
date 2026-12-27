@extends('layouts.painel')
@section('title', 'Editor Avançado do Site da Cervejaria')
@section('content')
<style>
.site-tabs{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:16px}
.site-tab{background:var(--bo-surface-alt);color:var(--bo-text);border:1px solid var(--bo-border);padding:8px 14px;border-radius:8px;cursor:pointer;font-size:.875rem;font-weight:600}
.site-tab.active{background:#08C6D1;color:#07172E;border-color:#08C6D1}
.site-panel{display:none}
.site-panel.active{display:block}
.media-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:14px;margin-top:14px}
.media-item{background:var(--bo-surface-alt);border:1px solid var(--bo-border);border-radius:10px;padding:12px;display:flex;flex-direction:column;gap:8px}
.badge-cat{display:inline-block;padding:2px 8px;border-radius:999px;font-size:.75rem;background:var(--bo-cyan-soft);color:var(--bo-cyan)}
</style>

<div class="card" style="margin-bottom:16px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px">
    <div>
        <strong>Slug público:</strong> <code>{{ $site->slug }}</code>
        <span class="muted" style="margin-left:10px">Modelo atual: <strong>{{ ucfirst($site->modelo) }}</strong></span>
    </div>
    <div style="display:flex;gap:8px">
        <a href="/dominios/painel" class="btn-sec" style="text-decoration:none;padding:8px 12px;border-radius:8px;border:1px solid #334155;color:#f8fafc">Configurar Domínio Próprio</a>
    </div>
</div>

<div class="site-tabs" role="tablist">
    <button type="button" class="site-tab active" onclick="openSiteTab('tab-identidade', this)">1. Identidade &amp; Textos</button>
    <button type="button" class="site-tab" onclick="openSiteTab('tab-banners', this)">2. Banners Hero ({{ $banners->count() }})</button>
    <button type="button" class="site-tab" onclick="openSiteTab('tab-galerias', this)">3. Fábrica &amp; Eventos ({{ $galerias->count() }})</button>
    <button type="button" class="site-tab" onclick="openSiteTab('tab-catalogo', this)">4. Catálogo Cervejeiro ({{ $produtos->count() }})</button>
    <button type="button" class="site-tab" onclick="openSiteTab('tab-pdv', this)">5. Pontos de Venda &amp; Depoimentos</button>
</div>

<div id="tab-identidade" class="site-panel active">
    <div class="card">
        <h3>Identidade Visual, Textos, Redes e SEO</h3>
        <form method="POST" action="/site/editor" enctype="multipart/form-data">
            @csrf
            <div class="grid">
                <div><label>Título da Cervejaria</label><input type="text" name="titulo" value="{{ old('titulo', $site->titulo) }}" required></div>
                <div>
                    <label>Modelo Visual</label>
                    <select name="modelo">
                        @foreach($modelos as $m)
                            <option value="{{ $m }}" @selected($site->modelo === $m)>{{ ucfirst($m) }}</option>
                        @endforeach
                    </select>
                </div>
                <div><label>Cor Primária</label><input type="color" name="cor_primaria" value="{{ $site->config['cor_primaria'] ?? '#b45309' }}"></div>
                <div><label>Cor Secundária</label><input type="color" name="cor_secundaria" value="{{ $site->config['cor_secundaria'] ?? '#1e293b' }}"></div>
                <div><label>Cor de Fundo</label><input type="color" name="cor_fundo" value="{{ $site->config['cor_fundo'] ?? '#0f172a' }}"></div>
                <div><label>Logo (PNG/JPG/WEBP)</label><input type="file" name="logo" accept="image/png,image/jpeg,image/webp"></div>
                <div><label>Foto de Capa (PNG/JPG/WEBP)</label><input type="file" name="foto_capa" accept="image/png,image/jpeg,image/webp"></div>
                <div><label>Imagem SEO (og:image)</label><input type="file" name="og_image" accept="image/png,image/jpeg,image/webp"></div>
                <div><label>WhatsApp (somente números ou +55)</label><input type="text" name="whatsapp" value="{{ $site->config['whatsapp'] ?? '' }}" placeholder="31999999999"></div>
                <div><label>E-mail de Contato</label><input type="email" name="email_contato" value="{{ $site->config['email_contato'] ?? '' }}"></div>
                <div><label>Instagram (@usuario ou URL)</label><input type="text" name="instagram" value="{{ $site->config['instagram'] ?? '' }}" placeholder="@cervejaria"></div>
                <div><label>Facebook (URL)</label><input type="text" name="facebook" value="{{ $site->config['facebook'] ?? '' }}"></div>
                <div><label>Horário de Funcionamento</label><input type="text" name="horario_funcionamento" value="{{ $site->config['horario_funcionamento'] ?? '' }}" placeholder="Ter a Sáb, 14h às 22h"></div>
                <div style="display:flex;align-items:center;gap:8px;padding-top:22px">
                    <input type="checkbox" id="whatsapp_flutuante" name="whatsapp_flutuante" value="1" @checked(!empty($site->config['whatsapp_flutuante'])) style="width:auto">
                    <label for="whatsapp_flutuante" style="margin:0">Exibir botão flutuante de WhatsApp no site</label>
                </div>
            </div>
            <label>Texto da Página Inicial</label><textarea name="texto_inicio" rows="3">{{ $site->config['texto_inicio'] ?? '' }}</textarea>
            <label>Sobre a Cervejaria</label><textarea name="texto_sobre" rows="3">{{ $site->config['texto_sobre'] ?? '' }}</textarea>
            <label>Eventos e Chopeiras</label><textarea name="texto_eventos" rows="3">{{ $site->config['texto_eventos'] ?? '' }}</textarea>
            <label>Observação Geral de Pontos de Venda</label><textarea name="pontos_venda" rows="2">{{ $site->config['pontos_venda'] ?? '' }}</textarea>
            <div class="grid">
                <div><label>SEO — Título</label><input type="text" name="seo_titulo" value="{{ $site->config['seo_titulo'] ?? '' }}"></div>
                <div><label>SEO — Descrição</label><input type="text" name="seo_descricao" value="{{ $site->config['seo_descricao'] ?? '' }}"></div>
            </div>
            <button type="submit">Salvar Identidade &amp; Configurações</button>
        </form>
    </div>
</div>

<div id="tab-banners" class="site-panel">
    <div class="card">
        <h3>Adicionar Banner Hero (Carrossel)</h3>
        <form method="POST" action="/site/banners" enctype="multipart/form-data">
            @csrf
            <div class="grid">
                <div><label>Título do Banner</label><input type="text" name="titulo" placeholder="Chope artesanal para seu evento"></div>
                <div><label>Subtítulo</label><input type="text" name="subtitulo" placeholder="Barris de 30L e 50L com chopeira elétrica"></div>
                <div><label>Texto do Botão (CTA)</label><input type="text" name="cta_texto" placeholder="Pedir Orçamento"></div>
                <div><label>Link do Botão (ex: /orcamento)</label><input type="text" name="cta_url" placeholder="/orcamento"></div>
                <div><label>Ordem</label><input type="number" name="ordem" value="0" min="0"></div>
                <div><label>Imagem do Banner (PNG/JPG/WEBP, máx 4MB)</label><input type="file" name="imagem" accept="image/png,image/jpeg,image/webp" required></div>
            </div>
            <button type="submit">Adicionar Banner</button>
        </form>

        <div class="media-grid">
            @forelse($banners as $b)
                <div class="media-item">
                    <strong>{{ $b->titulo ?: 'Banner #' . $b->id }}</strong>
                    <span class="muted">{{ $b->subtitulo }}</span>
                    <span class="badge-cat">Ordem: {{ $b->ordem }} | {{ $b->ativo ? 'Ativo' : 'Inativo' }}</span>
                    <form method="POST" action="/site/banners/{{ $b->id }}" onsubmit="return confirm('Excluir este banner?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" style="background:#dc2626;width:100%">Excluir Banner</button>
                    </form>
                </div>
            @empty
                <p class="muted">Nenhum banner cadastrado ainda.</p>
            @endforelse
        </div>
    </div>
</div>

<div id="tab-galerias" class="site-panel">
    <div class="card">
        <h3>Galeria da Cervejaria &amp; Eventos Realizados</h3>
        <form method="POST" action="/site/galerias" enctype="multipart/form-data">
            @csrf
            <div class="grid">
                <div>
                    <label>Categoria</label>
                    <select name="categoria" required>
                        <option value="cervejaria">Cervejaria (Fábrica, Tanques, Taproom)</option>
                        <option value="evento">Eventos Realizados (Casamentos, Festas)</option>
                    </select>
                </div>
                <div><label>Título</label><input type="text" name="titulo" placeholder="Sala de Brassagem / Casamento Serra"></div>
                <div><label>Descrição curta</label><input type="text" name="descricao" placeholder="200L de Pilsen e IPA servidos"></div>
                <div><label>Ordem</label><input type="number" name="ordem" value="0" min="0"></div>
                <div><label>Foto (PNG/JPG/WEBP, máx 4MB)</label><input type="file" name="imagem" accept="image/png,image/jpeg,image/webp" required></div>
            </div>
            <button type="submit">Adicionar Foto na Galeria</button>
        </form>

        <div class="media-grid">
            @forelse($galerias as $g)
                <div class="media-item">
                    <span class="badge-cat">{{ $g->categoria === 'evento' ? 'Evento' : 'Cervejaria' }}</span>
                    <strong>{{ $g->titulo ?: 'Foto #' . $g->id }}</strong>
                    <span class="muted">{{ $g->descricao }}</span>
                    <form method="POST" action="/site/galerias/{{ $g->id }}" onsubmit="return confirm('Excluir esta foto?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" style="background:#dc2626;width:100%">Excluir Foto</button>
                    </form>
                </div>
            @empty
                <p class="muted">Nenhuma foto na galeria ainda.</p>
            @endforelse
        </div>
    </div>
</div>

<div id="tab-catalogo" class="site-panel">
    <div class="card">
        <h3>Detalhes Cervejeiros dos Produtos no Site</h3>
        <p class="muted">Enriqueça os produtos já cadastrados com foto, estilo, ABV, IBU, harmonização e destaque.</p>
        @forelse($produtos as $p)
            <form method="POST" action="/site/produtos/{{ $p->id }}" enctype="multipart/form-data" style="border:1px solid #334155;border-radius:10px;padding:12px;margin-bottom:12px">
                @csrf
                <strong>{{ $p->nome }}</strong> <span class="muted">(R$ {{ number_format((float) $p->valor_venda, 2, ',', '.') }})</span>
                <div class="grid" style="margin-top:8px">
                    <div><label>Estilo</label><input type="text" name="estilo" value="{{ $p->estilo }}" placeholder="American IPA"></div>
                    <div><label>ABV (%)</label><input type="number" step="0.1" name="abv" value="{{ $p->abv }}" placeholder="6.5"></div>
                    <div><label>IBU</label><input type="number" name="ibu" value="{{ $p->ibu }}" placeholder="55"></div>
                    <div><label>Harmonização</label><input type="text" name="harmonizacao" value="{{ $p->harmonizacao }}" placeholder="Hambúrguer artesanal"></div>
                    <div><label>Foto do Rótulo/Copo</label><input type="file" name="imagem" accept="image/png,image/jpeg,image/webp"></div>
                    <div style="display:flex;align-items:center;gap:8px;padding-top:22px">
                        <input type="checkbox" name="destaque" value="1" @checked($p->destaque) style="width:auto">
                        <label style="margin:0">Destacar na página inicial</label>
                    </div>
                </div>
                <button type="submit">Atualizar Produto no Site</button>
            </form>
        @empty
            <p class="muted">Cadastre produtos primeiro em <a href="/produtos/painel">Produtos</a>.</p>
        @endforelse
    </div>
</div>

<div id="tab-pdv" class="site-panel">
    <div class="card" style="margin-bottom:16px">
        <h3>Pontos de Venda (Bares, Empórios e Taprooms)</h3>
        <form method="POST" action="/site/pontos-venda">
            @csrf
            <div class="grid">
                <div><label>Nome do Local</label><input type="text" name="nome" required placeholder="Empório da Serra"></div>
                <div><label>Endereço</label><input type="text" name="endereco" required placeholder="Rua Principal, 120"></div>
                <div><label>Cidade / UF</label><input type="text" name="cidade_uf" placeholder="Caeté - MG"></div>
                <div><label>Horário</label><input type="text" name="horario" placeholder="Qua a Dom, 16h às 23h"></div>
                <div><label>Link Google Maps</label><input type="url" name="maps_url" placeholder="https://maps.google.com/..."></div>
            </div>
            <button type="submit">Adicionar Ponto de Venda</button>
        </form>
        <div class="media-grid">
            @foreach($pontosVenda as $pdv)
                <div class="media-item">
                    <strong>{{ $pdv->nome }}</strong>
                    <span class="muted">{{ $pdv->endereco }} {{ $pdv->cidade_uf ? '— ' . $pdv->cidade_uf : '' }}</span>
                    <span class="muted">{{ $pdv->horario }}</span>
                    <form method="POST" action="/site/pontos-venda/{{ $pdv->id }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" style="background:#dc2626;width:100%">Remover</button>
                    </form>
                </div>
            @endforeach
        </div>
    </div>

    <div class="card">
        <h3>Depoimentos de Clientes e Organizadores de Eventos</h3>
        <form method="POST" action="/site/depoimentos">
            @csrf
            <div class="grid">
                <div><label>Nome do Cliente</label><input type="text" name="autor" required placeholder="Mariana &amp; Lucas"></div>
                <div><label>Tipo de Evento</label><input type="text" name="tipo_evento" placeholder="Casamento"></div>
                <div><label>Nota (1 a 5)</label><input type="number" name="nota" min="1" max="5" value="5"></div>
            </div>
            <label>Depoimento</label><textarea name="texto" rows="2" required placeholder="Chope gelado o evento inteiro, entrega pontual!"></textarea>
            <button type="submit">Adicionar Depoimento</button>
        </form>
        <div class="media-grid">
            @foreach($depoimentos as $dep)
                <div class="media-item">
                    <strong>{{ $dep->autor }} ({{ $dep->nota }}/5 ★)</strong>
                    <span class="muted">{{ $dep->tipo_evento }}</span>
                    <p style="margin:0;font-size:.875rem">"{{ $dep->texto }}"</p>
                    <form method="POST" action="/site/depoimentos/{{ $dep->id }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" style="background:#dc2626;width:100%">Remover</button>
                    </form>
                </div>
            @endforeach
        </div>
    </div>
</div>

<script>
function openSiteTab(id, btn) {
    document.querySelectorAll('.site-panel').forEach(el => el.classList.remove('active'));
    document.querySelectorAll('.site-tab').forEach(el => el.classList.remove('active'));
    document.getElementById(id).classList.add('active');
    btn.classList.add('active');
}
</script>
@endsection
