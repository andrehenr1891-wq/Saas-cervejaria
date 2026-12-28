<?php

namespace App\Http\Controllers;

use App\Models\AgendaCompromisso;
use App\Models\Empresa;
use App\Models\Lote;
use App\Models\Produto;
use App\Models\Scopes\TenantScope;
use App\Models\SiteBanner;
use App\Models\SiteConfig;
use App\Models\SiteDepoimento;
use App\Models\SiteGaleria;
use App\Models\SitePontoVenda;
use App\Models\SiteSolicitacao;
use App\Models\TenantAlerta;
use App\Support\TenantContext;
use App\Support\TenantStorage;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Schema;

class PublicSiteController extends Controller
{
    private function siteData(): array
    {
        $site = SiteConfig::where('ativo', true)->first();
        if (!$site) {
            abort(404);
        }

        return [
            'site' => $site,
            'cfg' => $site->config ?? [],
            'banners' => SiteBanner::where('ativo', true)->orderBy('ordem')->orderBy('id')->get(),
            'galeriasCervejaria' => SiteGaleria::where('categoria', 'cervejaria')->orderBy('ordem')->orderBy('id')->get(),
            'galeriasEventos' => SiteGaleria::where('categoria', 'evento')->orderBy('ordem')->orderBy('id')->get(),
            'pontosVenda' => SitePontoVenda::where('ativo', true)->orderBy('id')->get(),
            'depoimentos' => SiteDepoimento::where('ativo', true)->orderBy('id')->get(),
            'destaques' => Produto::where('inativo', false)->where('destaque', true)->limit(6)->get(),
        ];
    }

    public function inicio()
    {
        return view('site_publico.pagina', array_merge($this->siteData(), ['pagina' => 'inicio']));
    }

    public function sobre()
    {
        return view('site_publico.pagina', array_merge($this->siteData(), ['pagina' => 'sobre']));
    }

    public function cervejas()
    {
        $produtos = Produto::where('inativo', false)->limit(50)->get();
        return view('site_publico.pagina', array_merge($this->siteData(), ['pagina' => 'cervejas', 'produtos' => $produtos]));
    }

    public function chopes()
    {
        $produtos = Produto::where('inativo', false)->limit(50)->get();
        return view('site_publico.pagina', array_merge($this->siteData(), ['pagina' => 'chopes', 'produtos' => $produtos]));
    }

    public function eventos()
    {
        return view('site_publico.pagina', array_merge($this->siteData(), ['pagina' => 'eventos']));
    }

    public function orcamento()
    {
        return view('site_publico.pagina', array_merge($this->siteData(), ['pagina' => 'orcamento']));
    }

    public function enviarOrcamento(Request $request)
    {
        $this->siteData();
        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:120'],
            'telefone' => ['nullable', 'string', 'max:30'],
            'data_evento' => ['nullable', 'date'],
            'publico_estimado' => ['nullable', 'integer', 'min:1'],
            'mensagem' => ['required', 'string', 'max:2000'],
        ]);

        $solicitacao = SiteSolicitacao::create(array_merge($dados, ['tipo' => 'orcamento']));

        if (Schema::hasTable('tenant_alertas')) {
            TenantAlerta::create([
                'categoria' => 'pedido_site',
                'titulo' => "Novo pedido de orçamento no site: {$dados['nome']}",
                'mensagem' => mb_substr($dados['mensagem'], 0, 200),
                'nivel' => 'urgente',
                'url_destino' => '/site/solicitacoes',
                'lido' => false,
            ]);
        }

        if (!empty($dados['data_evento']) && Schema::hasTable('agenda_compromissos')) {
            AgendaCompromisso::create([
                'titulo' => "Orçamento Site: {$dados['nome']}",
                'tipo' => 'comercial',
                'data_hora_inicio' => $dados['data_evento'] . ' 09:00:00',
                'prioridade' => 'alta',
                'status' => 'pendente',
                'observacoes' => $dados['mensagem'],
                'referencia_tipo' => 'site_solicitacao',
                'referencia_id' => $solicitacao->id,
            ]);
        }

        return back()->with('flash_sucesso', 'Pedido de orçamento enviado! Em breve entraremos em contato.');
    }

    public function pontosDeVenda()
    {
        return view('site_publico.pagina', array_merge($this->siteData(), ['pagina' => 'pontos_de_venda']));
    }

    public function contato()
    {
        return view('site_publico.pagina', array_merge($this->siteData(), ['pagina' => 'contato']));
    }

    public function enviarContato(Request $request)
    {
        $this->siteData();
        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:120'],
            'telefone' => ['nullable', 'string', 'max:30'],
            'mensagem' => ['required', 'string', 'max:2000'],
        ]);

        SiteSolicitacao::create(array_merge($dados, ['tipo' => 'contato']));

        if (Schema::hasTable('tenant_alertas')) {
            TenantAlerta::create([
                'categoria' => 'pedido_site',
                'titulo' => "Novo contato no site: {$dados['nome']}",
                'mensagem' => mb_substr($dados['mensagem'], 0, 200),
                'nivel' => 'atencao',
                'url_destino' => '/site/solicitacoes',
                'lido' => false,
            ]);
        }

        return back()->with('flash_sucesso', 'Mensagem enviada com sucesso!');
    }

    public function privacidade()
    {
        return view('site_publico.pagina', array_merge($this->siteData(), ['pagina' => 'privacidade']));
    }

    public function robots(Request $request): Response
    {
        $this->siteData();
        $sitemapUrl = $request->getSchemeAndHttpHost() . '/sitemap.xml';
        return response("User-agent: *\nAllow: /\nSitemap: {$sitemapUrl}\n", 200, ['Content-Type' => 'text/plain']);
    }

    public function sitemap(Request $request): Response
    {
        $this->siteData();
        $base = $request->getSchemeAndHttpHost();
        $rotas = ['/', '/sobre', '/cervejas', '/chopes', '/eventos', '/orcamento', '/pontos-de-venda', '/contato', '/privacidade'];
        $urls = array_map(fn ($r) => "<url><loc>{$base}{$r}</loc></url>", $rotas);

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'
            . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'
            . implode('', $urls)
            . '</urlset>';

        return response($xml, 200, ['Content-Type' => 'application/xml']);
    }

    public function midia(string $folder, string $filename)
    {
        if ($folder !== 'site' || !app(TenantContext::class)->hasTenant()) {
            abort(404);
        }

        $safeName = basename($filename);
        if ($safeName === '' || $safeName === '.' || $safeName === '..') {
            abort(404);
        }

        $relativePath = 'site/' . $safeName;
        if (!TenantStorage::exists($relativePath)) {
            abort(404);
        }

        return TenantStorage::response($relativePath);
    }

    public function previewPorSlug(string $slug, string $pagina = 'inicio')
    {
        $site = SiteConfig::withoutGlobalScope(TenantScope::class)->where('slug', $slug)->firstOrFail();
        $donoLogado = (int) (session('user_logged')['empresa'] ?? 0) === (int) $site->empresa_id;

        if (!$site->ativo && !$donoLogado) {
            abort(404);
        }

        $paginasPermitidas = ['inicio', 'sobre', 'cervejas', 'chopes', 'eventos', 'orcamento', 'pontos-de-venda', 'contato', 'privacidade'];
        if (!in_array($pagina, $paginasPermitidas, true)) {
            abort(404);
        }

        $paginaView = $pagina === 'pontos-de-venda' ? 'pontos_de_venda' : $pagina;

        return app(TenantContext::class)->runAs((int) $site->empresa_id, function () use ($site, $paginaView) {
            $data = [
                'site' => $site,
                'cfg' => $site->config ?? [],
                'banners' => SiteBanner::where('ativo', true)->orderBy('ordem')->orderBy('id')->get(),
                'galeriasCervejaria' => SiteGaleria::where('categoria', 'cervejaria')->orderBy('ordem')->orderBy('id')->get(),
                'galeriasEventos' => SiteGaleria::where('categoria', 'evento')->orderBy('ordem')->orderBy('id')->get(),
                'pontosVenda' => SitePontoVenda::where('ativo', true)->orderBy('id')->get(),
                'depoimentos' => SiteDepoimento::where('ativo', true)->orderBy('id')->get(),
                'destaques' => Produto::where('inativo', false)->where('destaque', true)->limit(6)->get(),
                'produtos' => Produto::where('inativo', false)->limit(50)->get(),
                'pagina' => $paginaView,
            ];

            return view('site_publico.pagina', $data);
        });
    }

    public function rastreioLote(string $codigoLote)
    {
        $lote = Lote::withoutGlobalScope(TenantScope::class)
            ->where('codigo_lote', $codigoLote)
            ->firstOrFail();

        $empresa = Empresa::find($lote->empresa_id);
        $site = SiteConfig::withoutGlobalScope(TenantScope::class)
            ->where('empresa_id', $lote->empresa_id)
            ->first();

        return view('site_publico.rastreio', compact('lote', 'empresa', 'site'));
    }
}
