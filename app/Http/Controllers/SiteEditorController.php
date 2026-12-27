<?php

namespace App\Http\Controllers;

use App\Models\SiteConfig;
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

        return view('site_editor.edit', [
            'site' => $site,
            'modelos' => self::MODELOS,
        ]);
    }

    public function update(Request $request)
    {
        $dados = $request->validate([
            'titulo' => ['required', 'string', 'max:150'],
            'modelo' => ['required', 'in:classico,artesanal,moderno'],
            'cor_primaria' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'cor_secundaria' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'texto_inicio' => ['nullable', 'string', 'max:2000'],
            'texto_sobre' => ['nullable', 'string', 'max:5000'],
            'texto_eventos' => ['nullable', 'string', 'max:3000'],
            'pontos_venda' => ['nullable', 'string', 'max:3000'],
            'whatsapp' => ['nullable', 'string', 'max:30'],
            'email_contato' => ['nullable', 'email', 'max:120'],
            'seo_titulo' => ['nullable', 'string', 'max:160'],
            'seo_descricao' => ['nullable', 'string', 'max:300'],
            'logo' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'foto_capa' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
        ]);

        $site = SiteConfig::firstOrFail();
        $cfg = $site->config ?? [];

        if ($request->hasFile('logo')) {
            $cfg['logo_path'] = TenantStorage::put('site', $request->file('logo'));
        }
        if ($request->hasFile('foto_capa')) {
            $cfg['capa_path'] = TenantStorage::put('site', $request->file('foto_capa'));
        }

        foreach ([
            'cor_primaria', 'cor_secundaria', 'texto_inicio', 'texto_sobre',
            'texto_eventos', 'pontos_venda', 'whatsapp', 'email_contato',
            'seo_titulo', 'seo_descricao',
        ] as $campo) {
            if (array_key_exists($campo, $dados)) {
                $cfg[$campo] = $dados[$campo];
            }
        }

        $site->titulo = $dados['titulo'];
        $site->modelo = $dados['modelo'];
        $site->config = $cfg;
        $site->save();

        return redirect()->route('site.editor.edit')->with('flash_sucesso', 'Site atualizado com sucesso.');
    }
}
