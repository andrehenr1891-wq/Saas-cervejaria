<?php

namespace App\Http\Controllers;

use App\Models\Lote;
use App\Models\Scopes\TenantScope;
use App\Models\SiteConfig;
use App\Models\TaplistTorneira;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class TaplistController extends Controller
{
    public function index()
    {
        $torneiras = Schema::hasTable('taplist_torneiras')
            ? TaplistTorneira::orderBy('numero_torneira')->orderBy('id')->get()
            : collect();
        $lotes = Lote::where('status', 'ativo')->orderByDesc('id')->get();
        $site = SiteConfig::first();

        return view('taplist.painel', compact('torneiras', 'lotes', 'site'));
    }

    public function store(Request $request)
    {
        if (!Schema::hasTable('taplist_torneiras')) {
            return back()->withErrors(['taplist' => 'Tabela taplist_torneiras pendente de migração. Acesse /admin como Super Admin e clique em "Atualizar Banco (Migrações)".']);
        }

        $dados = $request->validate([
            'numero_torneira' => ['required', 'integer', 'min:1', 'max:99'],
            'nome_cerveja' => ['required', 'string', 'max:150'],
            'estilo' => ['required', 'string', 'max:100'],
            'abv' => ['nullable', 'numeric', 'min:0', 'max:30'],
            'ibu' => ['nullable', 'integer', 'min:0', 'max:200'],
            'preco_copo' => ['nullable', 'numeric', 'min:0'],
            'lote_id' => ['nullable', 'integer'],
            'status' => ['required', 'in:disponivel,ultimos_litros,esgotado'],
        ]);

        TaplistTorneira::create(array_merge($dados, ['ativo' => true]));

        return back()->with('flash_sucesso', 'Torneira adicionada à Taplist Digital.');
    }

    public function update(Request $request, int $id)
    {
        $torneira = TaplistTorneira::findOrFail($id);
        $dados = $request->validate([
            'numero_torneira' => ['required', 'integer', 'min:1', 'max:99'],
            'nome_cerveja' => ['required', 'string', 'max:150'],
            'estilo' => ['required', 'string', 'max:100'],
            'abv' => ['nullable', 'numeric', 'min:0', 'max:30'],
            'ibu' => ['nullable', 'integer', 'min:0', 'max:200'],
            'preco_copo' => ['nullable', 'numeric', 'min:0'],
            'status' => ['required', 'in:disponivel,ultimos_litros,esgotado'],
            'ativo' => ['nullable', 'boolean'],
        ]);

        $torneira->update(array_merge($dados, [
            'ativo' => $request->has('ativo') ? (bool) $dados['ativo'] : $torneira->ativo,
        ]));

        return back()->with('flash_sucesso', 'Torneira atualizada.');
    }

    public function destroy(int $id)
    {
        TaplistTorneira::findOrFail($id)->delete();
        return back()->with('flash_sucesso', 'Torneira removida.');
    }

    public function publico(string $slug)
    {
        $site = SiteConfig::withoutGlobalScope(TenantScope::class)->where('slug', $slug)->firstOrFail();

        return app(TenantContext::class)->runAs((int) $site->empresa_id, function () use ($site) {
            $torneiras = Schema::hasTable('taplist_torneiras')
                ? TaplistTorneira::where('ativo', true)->orderBy('numero_torneira')->get()
                : collect();
            $lotes = Lote::where('status', 'ativo')->orderByDesc('id')->get();

            return view('taplist.publico', compact('site', 'torneiras', 'lotes'));
        });
    }
}
