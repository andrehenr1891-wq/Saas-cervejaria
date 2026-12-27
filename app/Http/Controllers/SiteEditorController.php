<?php

namespace App\Http\Controllers;

use App\Models\Dominio;
use App\Models\Produto;
use App\Models\SiteBanner;
use App\Models\SiteConfig;
use App\Models\SiteDepoimento;
use App\Models\SiteGaleria;
use App\Models\SitePontoVenda;
use App\Support\TenantContext;
use App\Support\TenantStorage;
use Illuminate\Http\Request;

class SiteEditorController extends Controller
{
    public const MODELOS = ['classico', 'artesanal', 'moderno'];

    public function edit()
    {
        $empresaId = app(TenantContext::class)->empresaId();
        $site = SiteConfig::firstOrCreate(
            ['empresa_id' => $empresaId],
            ['slug' => 'cervejaria-' . $empresaId, 'titulo' => 'Minha Cervejaria', 'modelo' => 'classico', 'ativo' => true]
        );

        $banners = SiteBanner::orderBy('ordem')->orderBy('id')->get();
        $galerias = SiteGaleria::orderBy('ordem')->orderBy('id')->get();
        $pontosVenda = SitePontoVenda::orderBy('id')->get();
        $depoimentos = SiteDepoimento::orderBy('id')->get();
        $produtos = Produto::where('inativo', false)->orderByDesc('destaque')->orderBy('nome')->get();
        $dominios = Dominio::orderByDesc('principal')->orderByDesc('id')->get();

        $cfg = $site->config ?? [];
        $checklist = [
            'identidade' => !empty($site->titulo) && !empty($cfg['texto_inicio']),
            'banners_historia' => $banners->count() > 0 || !empty($cfg['texto_sobre']),
            'catalogo_eventos' => $produtos->count() > 0 || $galerias->count() > 0,
            'contato_seo' => !empty($cfg['whatsapp']) || !empty($cfg['email_contato']),
            'publicado' => (bool) $site->ativo,
        ];
        $concluidos = collect($checklist)->filter()->count();
        $progresso = (int) round(($concluidos / count($checklist)) * 100);

        return view('site_editor.edit', [
            'site' => $site,
            'modelos' => self::MODELOS,
            'banners' => $banners,
            'galerias' => $galerias,
            'pontosVenda' => $pontosVenda,
            'depoimentos' => $depoimentos,
            'produtos' => $produtos,
            'dominios' => $dominios,
            'checklist' => $checklist,
            'progresso' => $progresso,
        ]);
    }

    public function publicar()
    {
        $site = SiteConfig::firstOrFail();
        $site->ativo = !$site->ativo;
        $site->save();

        return redirect()->route('site.editor.edit')->with(
            'flash_sucesso',
            $site->ativo
                ? "Site publicado com sucesso! Acesse em /s/{$site->slug}."
                : 'Site colocado em modo rascunho.'
        );
    }

    public function update(Request $request)
    {
        $dados = $request->validate([
            'titulo' => ['required', 'string', 'max:150'],
            'modelo' => ['required', 'in:classico,artesanal,moderno'],
            'cor_primaria' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'cor_secundaria' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'cor_fundo' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'texto_inicio' => ['nullable', 'string', 'max:2000'],
            'texto_sobre' => ['nullable', 'string', 'max:5000'],
            'texto_eventos' => ['nullable', 'string', 'max:3000'],
            'pontos_venda' => ['nullable', 'string', 'max:3000'],
            'whatsapp' => ['nullable', 'string', 'max:30'],
            'whatsapp_flutuante' => ['nullable', 'boolean'],
            'instagram' => ['nullable', 'string', 'max:120'],
            'facebook' => ['nullable', 'string', 'max:120'],
            'horario_funcionamento' => ['nullable', 'string', 'max:200'],
            'email_contato' => ['nullable', 'email', 'max:120'],
            'seo_titulo' => ['nullable', 'string', 'max:160'],
            'seo_descricao' => ['nullable', 'string', 'max:300'],
            'logo' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'foto_capa' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
            'og_image' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
        ]);

        $site = SiteConfig::firstOrFail();
        $cfg = $site->config ?? [];

        if ($request->hasFile('logo')) {
            $cfg['logo_path'] = TenantStorage::put('site', $request->file('logo'));
        }
        if ($request->hasFile('foto_capa')) {
            $cfg['capa_path'] = TenantStorage::put('site', $request->file('foto_capa'));
        }
        if ($request->hasFile('og_image')) {
            $cfg['og_image_path'] = TenantStorage::put('site', $request->file('og_image'));
        }

        foreach ([
            'cor_primaria', 'cor_secundaria', 'cor_fundo', 'texto_inicio', 'texto_sobre',
            'texto_eventos', 'pontos_venda', 'whatsapp', 'instagram', 'facebook',
            'horario_funcionamento', 'email_contato', 'seo_titulo', 'seo_descricao',
        ] as $campo) {
            if (array_key_exists($campo, $dados)) {
                $cfg[$campo] = $dados[$campo];
            }
        }
        $cfg['whatsapp_flutuante'] = $request->boolean('whatsapp_flutuante');

        $site->titulo = $dados['titulo'];
        $site->modelo = $dados['modelo'];
        $site->config = $cfg;
        $site->save();

        return redirect()->route('site.editor.edit')->with('flash_sucesso', 'Site atualizado com sucesso.');
    }

    public function storeBanner(Request $request)
    {
        $dados = $request->validate([
            'titulo' => ['nullable', 'string', 'max:150'],
            'subtitulo' => ['nullable', 'string', 'max:255'],
            'cta_texto' => ['nullable', 'string', 'max:60'],
            'cta_url' => ['nullable', 'string', 'max:255'],
            'ordem' => ['nullable', 'integer', 'min:0'],
            'ativo' => ['nullable', 'boolean'],
            'imagem' => ['required', 'file', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
        ]);

        SiteBanner::create([
            'titulo' => $dados['titulo'] ?? null,
            'subtitulo' => $dados['subtitulo'] ?? null,
            'cta_texto' => $dados['cta_texto'] ?? null,
            'cta_url' => $dados['cta_url'] ?? null,
            'ordem' => $dados['ordem'] ?? 0,
            'ativo' => $request->has('ativo') ? $request->boolean('ativo') : true,
            'imagem_path' => TenantStorage::put('site', $request->file('imagem')),
        ]);

        return redirect()->route('site.editor.edit')->with('flash_sucesso', 'Banner adicionado ao site.');
    }

    public function deleteBanner(int $id)
    {
        $banner = SiteBanner::findOrFail($id);
        if ($banner->imagem_path) {
            TenantStorage::delete($banner->imagem_path);
        }
        $banner->delete();

        return redirect()->route('site.editor.edit')->with('flash_sucesso', 'Banner removido.');
    }

    public function storeGaleria(Request $request)
    {
        $dados = $request->validate([
            'categoria' => ['required', 'in:cervejaria,evento'],
            'titulo' => ['nullable', 'string', 'max:150'],
            'descricao' => ['nullable', 'string', 'max:500'],
            'ordem' => ['nullable', 'integer', 'min:0'],
            'imagem' => ['required', 'file', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
        ]);

        SiteGaleria::create([
            'categoria' => $dados['categoria'],
            'titulo' => $dados['titulo'] ?? null,
            'descricao' => $dados['descricao'] ?? null,
            'ordem' => $dados['ordem'] ?? 0,
            'imagem_path' => TenantStorage::put('site', $request->file('imagem')),
        ]);

        return redirect()->route('site.editor.edit')->with('flash_sucesso', 'Imagem adicionada à galeria.');
    }

    public function deleteGaleria(int $id)
    {
        $item = SiteGaleria::findOrFail($id);
        if ($item->imagem_path) {
            TenantStorage::delete($item->imagem_path);
        }
        $item->delete();

        return redirect()->route('site.editor.edit')->with('flash_sucesso', 'Imagem removida da galeria.');
    }

    public function storePontoVenda(Request $request)
    {
        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:150'],
            'endereco' => ['required', 'string', 'max:255'],
            'cidade_uf' => ['nullable', 'string', 'max:100'],
            'horario' => ['nullable', 'string', 'max:120'],
            'maps_url' => ['nullable', 'url', 'max:500'],
        ]);

        SitePontoVenda::create(array_merge($dados, ['ativo' => true]));

        return redirect()->route('site.editor.edit')->with('flash_sucesso', 'Ponto de venda adicionado.');
    }

    public function deletePontoVenda(int $id)
    {
        SitePontoVenda::findOrFail($id)->delete();
        return redirect()->route('site.editor.edit')->with('flash_sucesso', 'Ponto de venda removido.');
    }

    public function storeDepoimento(Request $request)
    {
        $dados = $request->validate([
            'autor' => ['required', 'string', 'max:120'],
            'tipo_evento' => ['nullable', 'string', 'max:100'],
            'texto' => ['required', 'string', 'max:1000'],
            'nota' => ['nullable', 'integer', 'min:1', 'max:5'],
        ]);

        SiteDepoimento::create(array_merge($dados, [
            'nota' => $dados['nota'] ?? 5,
            'ativo' => true,
        ]));

        return redirect()->route('site.editor.edit')->with('flash_sucesso', 'Depoimento adicionado.');
    }

    public function deleteDepoimento(int $id)
    {
        SiteDepoimento::findOrFail($id)->delete();
        return redirect()->route('site.editor.edit')->with('flash_sucesso', 'Depoimento removido.');
    }

    public function updateProdutoSite(Request $request, int $id)
    {
        $produto = Produto::findOrFail($id);
        $dados = $request->validate([
            'estilo' => ['nullable', 'string', 'max:80'],
            'abv' => ['nullable', 'numeric', 'min:0', 'max:30'],
            'ibu' => ['nullable', 'integer', 'min:0', 'max:200'],
            'harmonizacao' => ['nullable', 'string', 'max:255'],
            'destaque' => ['nullable', 'boolean'],
            'imagem' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
        ]);

        if ($request->hasFile('imagem')) {
            if ($produto->imagem_path) {
                TenantStorage::delete($produto->imagem_path);
            }
            $produto->imagem_path = TenantStorage::put('site', $request->file('imagem'));
        }

        $produto->estilo = $dados['estilo'] ?? $produto->estilo;
        $produto->abv = $dados['abv'] ?? $produto->abv;
        $produto->ibu = $dados['ibu'] ?? $produto->ibu;
        $produto->harmonizacao = $dados['harmonizacao'] ?? $produto->harmonizacao;
        $produto->destaque = $request->boolean('destaque');
        $produto->save();

        return redirect()->route('site.editor.edit')->with('flash_sucesso', 'Produto atualizado no catálogo do site.');
    }
}
