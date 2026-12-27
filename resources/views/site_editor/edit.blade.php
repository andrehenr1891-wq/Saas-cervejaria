@extends('layouts.painel')
@section('title', 'Construtor do Site, Hospedagem & Domínio')
@section('content')
<style>
.site-tabs{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:16px}
.site-tab{background:var(--bo-surface-alt);color:var(--bo-text);border:1px solid var(--bo-border);padding:9px 14px;border-radius:8px;cursor:pointer;font-size:.86rem;font-weight:700}
.site-tab.active{background:#08C6D1;color:#07172E;border-color:#08C6D1}
.site-panel{display:none}
.site-panel.active{display:block}
.media-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:14px;margin-top:14px}
.media-item{background:var(--bo-surface-alt);border:1px solid var(--bo-border);border-radius:10px;padding:12px;display:flex;flex-direction:column;gap:8px}
.badge-cat{display:inline-block;padding:2px 8px;border-radius:999px;font-size:.75rem;background:var(--bo-cyan-soft);color:var(--bo-cyan)}
.progress-bar{height:10px;background:var(--bo-surface-alt);border-radius:999px;overflow:hidden;border:1px solid var(--bo-border);margin:.5rem 0}
.progress-fill{height:100%;background:#08C6D1;transition:width .25s}
.check-list{display:flex;flex-wrap:wrap;gap:10px;font-size:.82rem;margin-top:.5rem}
.check-pill{padding:4px 10px;border-radius:999px;border:1px solid var(--bo-border)}
.check-pill.ok{background:rgba(16,185,129,.12);border-color:#10b981;color:#047857;font-weight:700}
</style>

<div class="card" style="margin-bottom:16px;">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
        <div>
            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                <h3 style="margin:0;">Checklist de Publicação — {{ $progresso }}% concluído</h3>
                <span class="badge" style="{{ $site->ativo ? 'background:#dcfce7;color:#166534;' : '' }}">
                    {{ $site->ativo ? 'No Ar (Publicado)' : 'Rascunho' }}
                </span>
            </div>
            <p class="muted" style="margin:.25rem 0 0;">Endereço gratuito: <a href="/s/{{ $site->slug }}" target="_blank"><code>{{ url('/s/' . $site->slug) }}</code></a> · Modelo: <strong>{{ ucfirst($site->modelo) }}</strong></p>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a href="/s/{{ $site->slug }}" target="_blank" class="btn-secondary" style="text-decoration:none;padding:8px 14px;border-radius:8px;font-weight:700;">Ver Site no Ar</a>
            <form method="POST" action="/site/editor/publicar" style="margin:0;">
                @csrf
                <button type="submit">{{ $site->ativo ? 'Colocar em Rascunho' : 'Publicar Site Agora' }}</button>
            </form>
        </div>
    </div>
    <div class="progress-bar"><div class="progress-fill" style="width:{{ $progresso }}%;"></div></div>
    <div class="check-list">
        <span class="check-pill {{ $checklist['identidade'] ? 'ok' : '' }}">{{ $checklist['identidade'] ? '✓' : '○' }} 1. Identidade &amp; Boas-vindas</span>
        <span class="check-pill {{ $checklist['banners_historia'] ? 'ok' : '' }}">{{ $checklist['banners_historia'] ? '✓' : '○' }} 2. Banners &amp; História</span>
        <span class="check-pill {{ $checklist['catalogo_eventos'] ? 'ok' : '' }}">{{ $checklist['catalogo_eventos'] ? '✓' : '○' }} 3. Cervejas &amp; Eventos</span>
        <span class="check-pill {{ $checklist['contato_seo'] ? 'ok' : '' }}">{{ $checklist['contato_seo'] ? '✓' : '○' }} 4. WhatsApp &amp; Contato</span>
        <span class="check-pill {{ $checklist['publicado'] ? 'ok' : '' }}">{{ $checklist['publicado'] ? '✓' : '○' }} 5. Site Publicado</span>
    </div>
</div>

<div class="site-tabs" role="tablist">
    <button type="button" class="site-tab active" onclick="openSiteTab('tab-identidade', this)">1. Identidade &amp; Tema</button>
    <button type="button" class="site-tab" onclick="openSiteTab('tab-banners', this)">2. Banners &amp; História ({{ $banners->count() }})</button>
    <button type="button" class="site-tab" onclick="openSiteTab('tab-catalogo', this)">3. Cervejas, Eventos &amp; PDVs ({{ $produtos->count() }})</button>
    <button type="button" class="site-tab" onclick="openSiteTab('tab-seo', this)">4. WhatsApp, Redes &amp; SEO</button>
    <button type="button" class="site-tab" onclick="openSiteTab('tab-hospedagem', this)">5. Hospedagem, Domínio &amp; Publicar</button>
</div>

<div id="tab-identidade" class="site-panel active">
    <div class="card">
        <h3>Passo 1 — Identidade Visual, Tema e Textos Principais</h3>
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
                <div><label>Cor Primária</label><input type="color" name="cor_primaria" value="{{ $site->config['cor_primaria'] ?? '#08C6D1' }}"></div>
                <div><label>Cor Secundária</label><input type="color" name="cor_secundaria" value="{{ $site->config['cor_secundaria'] ?? '#FFAE22' }}"></div>
                <div><label>Cor de Fundo</label><input type="color" name="cor_fundo" value="{{ $site->config['cor_fundo'] ?? '#07172E' }}"></div>
                <div><label>Logo (PNG/JPG/WEBP)</label><input type="file" name="logo" accept="image/png,image/jpeg,image/webp"></div>
                <div><label>Foto de Capa (PNG/JPG/WEBP)</label><input type="file" name="foto_capa" accept="image/png,image/jpeg,image/webp"></div>
            </div>
            <label>Texto da Página Inicial</label><textarea name="texto_inicio" rows="3">{{ $site->config['texto_inicio'] ?? '' }}</textarea>
            <label>Sobre a Cervejaria</label><textarea name="texto_sobre" rows="3">{{ $site->config['texto_sobre'] ?? '' }}</textarea>
            <label>Eventos e Chopeiras</label><textarea name="texto_eventos" rows="3">{{ $site->config['texto_eventos'] ?? '' }}</textarea>
            <label>Observação Geral de Pontos de Venda</label><textarea name="pontos_venda" rows="2">{{ $site->config['pontos_venda'] ?? '' }}</textarea>
            <input type="hidden" name="whatsapp" value="{{ $site->config['whatsapp'] ?? '' }}">
            <input type="hidden" name="email_contato" value="{{ $site->config['email_contato'] ?? '' }}">
            <input type="hidden" name="instagram" value="{{ $site->config['instagram'] ?? '' }}">
            <input type="hidden" name="facebook" value="{{ $site->config['facebook'] ?? '' }}">
            <input type="hidden" name="horario_funcionamento" value="{{ $site->config['horario_funcionamento'] ?? '' }}">
            <input type="hidden" name="seo_titulo" value="{{ $site->config['seo_titulo'] ?? '' }}">
            <input type="hidden" name="seo_descricao" value="{{ $site->config['seo_descricao'] ?? '' }}">
            @if(!empty($site->config['whatsapp_flutuante']))<input type="hidden" name="whatsapp_flutuante" value="1">@endif
            <button type="submit">Salvar Identidade &amp; Avançar</button>
        </form>
    </div>
</div>

<div id="tab-banners" class="site-panel">
    <div class="card" style="margin-bottom:16px;">
        <h3>Passo 2A — Banners Hero (Carrossel da Capa)</h3>
        <form method="POST" action="/site/banners" enctype="multipart/form-data">
            @csrf
            <div class="grid">
                <div><label>Título do Banner</label><input type="text" name="titulo" placeholder="Chope artesanal para seu evento"></div>
                <div><label>Subtítulo</label><input type="text" name="subtitulo" placeholder="Barris de 30L e 50L com chopeira elétrica"></div>
                <div><label>Texto do Botão (CTA)</label><input type="text" name="cta_texto" placeholder="Pedir Orçamento"></div>
                <div><label>Link do Botão</label><input type="text" name="cta_url" placeholder="/orcamento"></div>
                <div><label>Ordem</label><input type="number" name="ordem" value="0" min="0"></div>
                <div><label>Imagem (PNG/JPG/WEBP, máx 4MB)</label><input type="file" name="imagem" accept="image/png,image/jpeg,image/webp" required></div>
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
                        @csrf @method('DELETE')
                        <button type="submit" class="btn-danger" style="width:100%">Excluir Banner</button>
                    </form>
                </div>
            @empty
                <p class="muted">Nenhum banner cadastrado ainda.</p>
            @endforelse
        </div>
    </div>

    <div class="card">
        <h3>Passo 2B — Galeria da Cervejaria &amp; Eventos ({{ $galerias->count() }})</h3>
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
                <div><label>Título</label><input type="text" name="titulo" placeholder="Sala de Brassagem"></div>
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
                        @csrf @method('DELETE')
                        <button type="submit" class="btn-danger" style="width:100%">Excluir Foto</button>
                    </form>
                </div>
            @empty
                <p class="muted">Nenhuma foto na galeria ainda.</p>
            @endforelse
        </div>
    </div>
</div>

<div id="tab-catalogo" class="site-panel">
    <div class="card" style="margin-bottom:16px;">
        <h3>Passo 3A — Catálogo Cervejeiro no Site</h3>
        @forelse($produtos as $p)
            <form method="POST" action="/site/produtos/{{ $p->id }}" enctype="multipart/form-data" style="border:1px solid var(--bo-border);border-radius:10px;padding:12px;margin-bottom:12px">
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

    <div class="card" style="margin-bottom:16px">
        <h3>Passo 3B — Pontos de Venda ({{ $pontosVenda->count() }})</h3>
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
                        @csrf @method('DELETE')
                        <button type="submit" class="btn-danger" style="width:100%">Remover</button>
                    </form>
                </div>
            @endforeach
        </div>
    </div>

    <div class="card">
        <h3>Passo 3C — Depoimentos de Clientes ({{ $depoimentos->count() }})</h3>
        <form method="POST" action="/site/depoimentos">
            @csrf
            <div class="grid">
                <div><label>Nome do Cliente</label><input type="text" name="autor" required placeholder="Mariana &amp; Lucas"></div>
                <div><label>Tipo de Evento</label><input type="text" name="tipo_evento" placeholder="Casamento"></div>
                <div><label>Nota (1 a 5)</label><input type="number" name="nota" min="1" max="5" value="5"></div>
            </div>
            <label>Depoimento</label><textarea name="texto" rows="2" required placeholder="Chope gelado o evento inteiro!"></textarea>
            <button type="submit">Adicionar Depoimento</button>
        </form>
        <div class="media-grid">
            @foreach($depoimentos as $dep)
                <div class="media-item">
                    <strong>{{ $dep->autor }} ({{ $dep->nota }}/5 ★)</strong>
                    <span class="muted">{{ $dep->tipo_evento }}</span>
                    <p style="margin:0;font-size:.875rem">"{{ $dep->texto }}"</p>
                    <form method="POST" action="/site/depoimentos/{{ $dep->id }}">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn-danger" style="width:100%">Remover</button>
                    </form>
                </div>
            @endforeach
        </div>
    </div>
</div>

<div id="tab-seo" class="site-panel">
    <div class="card">
        <h3>Passo 4 — Atendimento, WhatsApp, Redes Sociais &amp; SEO</h3>
        <form method="POST" action="/site/editor" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="titulo" value="{{ $site->titulo }}">
            <input type="hidden" name="modelo" value="{{ $site->modelo }}">
            <input type="hidden" name="texto_inicio" value="{{ $site->config['texto_inicio'] ?? '' }}">
            <input type="hidden" name="texto_sobre" value="{{ $site->config['texto_sobre'] ?? '' }}">
            <input type="hidden" name="texto_eventos" value="{{ $site->config['texto_eventos'] ?? '' }}">
            <input type="hidden" name="pontos_venda" value="{{ $site->config['pontos_venda'] ?? '' }}">
            <div class="grid">
                <div><label>WhatsApp</label><input type="text" name="whatsapp" value="{{ $site->config['whatsapp'] ?? '' }}" placeholder="31999999999"></div>
                <div><label>E-mail de Contato</label><input type="email" name="email_contato" value="{{ $site->config['email_contato'] ?? '' }}"></div>
                <div><label>Instagram</label><input type="text" name="instagram" value="{{ $site->config['instagram'] ?? '' }}" placeholder="@cervejaria"></div>
                <div><label>Facebook</label><input type="text" name="facebook" value="{{ $site->config['facebook'] ?? '' }}"></div>
                <div><label>Horário de Funcionamento</label><input type="text" name="horario_funcionamento" value="{{ $site->config['horario_funcionamento'] ?? '' }}"></div>
                <div><label>Imagem SEO (og:image)</label><input type="file" name="og_image" accept="image/png,image/jpeg,image/webp"></div>
                <div><label>SEO — Título</label><input type="text" name="seo_titulo" value="{{ $site->config['seo_titulo'] ?? '' }}"></div>
                <div><label>SEO — Descrição</label><input type="text" name="seo_descricao" value="{{ $site->config['seo_descricao'] ?? '' }}"></div>
            </div>
            <label style="display:flex;align-items:center;gap:8px;margin:.75rem 0;">
                <input type="checkbox" name="whatsapp_flutuante" value="1" @checked(!empty($site->config['whatsapp_flutuante'])) style="width:auto;margin:0">
                Exibir botão flutuante de WhatsApp no site
            </label>
            <button type="submit">Salvar Contatos &amp; SEO</button>
        </form>
    </div>
</div>

<div id="tab-hospedagem" class="site-panel">
    <div class="grid">
        <div class="card">
            <h3>Passo 5A — Hospedagem Instantânea na Plataforma</h3>
            <p class="muted">Seu site já está hospedado com SSL automático no endereço abaixo:</p>
            <p><a href="/s/{{ $site->slug }}" target="_blank"><code>{{ url('/s/' . $site->slug) }}</code></a></p>
            <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:10px;">
                <a href="/s/{{ $site->slug }}" target="_blank" class="btn-secondary" style="text-decoration:none;padding:8px 14px;border-radius:8px;font-weight:700;">Testar Acesso ao Vivo</a>
                <form method="POST" action="/site/editor/publicar" style="margin:0;">
                    @csrf
                    <button type="submit">{{ $site->ativo ? 'Pausar Site (Rascunho)' : 'Publicar Site Agora' }}</button>
                </form>
            </div>
        </div>

        <div class="card">
            <h3>Passo 5B — Conectar Domínio Próprio</h3>
            <form method="POST" action="/dominios">
                @csrf
                <label>Domínio (ex.: www.suacervejaria.com.br)</label>
                <input type="text" name="host" required placeholder="www.suacervejaria.com.br">
                <button type="submit">Adicionar Domínio</button>
            </form>
            <p class="muted" style="font-size:.82rem;margin-top:10px;">
                <strong>Guia rápido (Registro.br / Cloudflare):</strong> Crie um registro <code>CNAME</code> apontando para <code>{{ parse_url(url('/'), PHP_URL_HOST) ?: config('saas.dominio_plataforma') }}</code> e o registro <code>TXT</code> abaixo para validar a propriedade.
            </p>
        </div>
    </div>

    <div class="card" style="margin-top:16px;">
        <h3>Domínios Conectados ({{ $dominios->count() }})</h3>
        <table>
            <thead><tr><th>Host</th><th>Registro TXT</th><th>Status / SSL</th><th>Ações</th></tr></thead>
            <tbody>
            @forelse($dominios as $dom)
                <tr>
                    <td><strong>{{ $dom->host }}</strong></td>
                    <td><code>_brewops-verify={{ $dom->token_verificacao }}</code></td>
                    <td><span class="badge">{{ $dom->verificado ? 'Verificado · SSL Ativo' : 'Aguardando DNS' }}</span></td>
                    <td style="display:flex;gap:.35rem;flex-wrap:wrap;">
                        <form method="POST" action="/dominios/{{ $dom->id }}/verificar">
                            @csrf
                            <button type="submit" class="btn-secondary">Verificar DNS</button>
                        </form>
                        @if($dom->verificado)
                            <a href="https://{{ $dom->host }}" target="_blank" class="btn-secondary" style="text-decoration:none;padding:6px 10px;border-radius:6px;">Testar Domínio</a>
                        @endif
                        <form method="POST" action="/dominios/{{ $dom->id }}" onsubmit="return confirm('Remover domínio {{ $dom->host }}?');">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn-danger">Excluir</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4">Nenhum domínio próprio conectado ainda.</td></tr>
            @endforelse
            </tbody>
        </table>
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
