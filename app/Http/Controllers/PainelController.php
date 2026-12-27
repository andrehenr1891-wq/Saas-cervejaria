<?php

namespace App\Http\Controllers;

use App\Models\Barril;
use App\Models\Chopeira;
use App\Models\Cliente;
use App\Models\Dominio;
use App\Models\Empresa;
use App\Models\FichaTecnicaCerveja;
use App\Models\GatewayConfig;
use App\Models\Lote;
use App\Models\OrdemProducao;
use App\Models\PedidoEvento;
use App\Models\Plano;
use App\Models\Produto;
use App\Models\Revendedor;
use App\Models\TabelaPrecoRevenda;
use App\Services\CervejariaOnboardingService;
use Illuminate\Http\Request;

class PainelController extends Controller
{
    public function admin()
    {
        $usr = session('user_logged');
        if (!$usr || empty($usr['super'])) {
            abort(403, 'Acesso restrito ao Super Admin.');
        }

        return view('admin.index', [
            'empresas' => Empresa::orderByDesc('id')->get(),
            'planos' => Plano::orderBy('valor')->get(),
            'gateways' => GatewayConfig::all(),
        ]);
    }

    public function adminCriarCervejaria(Request $request, CervejariaOnboardingService $onboarding)
    {
        $usr = session('user_logged');
        if (!$usr || empty($usr['super'])) {
            abort(403);
        }

        $dados = $request->validate([
            'razao_social' => ['required', 'string', 'max:150'],
            'nome_fantasia' => ['nullable', 'string', 'max:150'],
            'cpf_cnpj' => ['required', 'string', 'max:20'],
            'email' => ['required', 'email', 'max:120'],
            'dono_nome' => ['required', 'string', 'max:120'],
            'dono_login' => ['required', 'string', 'max:60', 'unique:usuarios,login'],
            'dono_senha' => ['required', 'string', 'min:8'],
            'plano_slug' => ['required', 'in:vitrine,eventos,completo'],
        ]);

        $onboarding->registrar(array_merge($dados, ['cidade_id' => 1]));

        return back()->with('flash_sucesso', 'Cervejaria cadastrada com dono, perfis, plano e site inicial!');
    }

    public function clientes()
    {
        return view('clientes.painel', ['clientes' => Cliente::orderByDesc('id')->get()]);
    }

    public function criarCliente(Request $request)
    {
        $dados = $request->validate([
            'razao_social' => ['required', 'string', 'max:150'],
            'nome_fantasia' => ['nullable', 'string', 'max:150'],
            'cpf_cnpj' => ['nullable', 'string', 'max:20'],
            'rua' => ['nullable', 'string', 'max:150'],
            'numero' => ['nullable', 'string', 'max:20'],
            'bairro' => ['nullable', 'string', 'max:100'],
            'cep' => ['nullable', 'string', 'max:15'],
        ]);

        Cliente::create(array_merge($dados, ['cidade_id' => 1, 'consumidor_final' => 1, 'contribuinte' => 0]));
        return back()->with('flash_sucesso', 'Cliente cadastrado com sucesso.');
    }

    public function produtos()
    {
        return view('produtos.painel', ['produtos' => Produto::orderByDesc('id')->get()]);
    }

    public function criarProduto(Request $request)
    {
        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:150'],
            'descricao' => ['nullable', 'string'],
            'valor_venda' => ['required', 'numeric', 'min:0'],
        ]);

        Produto::create(array_merge($dados, ['inativo' => 0]));
        return back()->with('flash_sucesso', 'Produto cadastrado com sucesso.');
    }

    public function dominios()
    {
        return view('dominios.painel', ['dominios' => Dominio::orderByDesc('principal')->get()]);
    }

    public function eventos()
    {
        return view('eventos.painel', [
            'pedidos' => PedidoEvento::orderByDesc('id')->get(),
            'barris' => Barril::all(),
            'chopeiras' => Chopeira::all(),
            'lotes' => Lote::all(),
        ]);
    }

    public function producao()
    {
        return view('producao.painel', [
            'fichas' => FichaTecnicaCerveja::all(),
            'ordens' => OrdemProducao::orderByDesc('id')->get(),
        ]);
    }

    public function revendedores()
    {
        return view('revendedor.painel', [
            'revendedores' => Revendedor::all(),
            'tabelas' => TabelaPrecoRevenda::all(),
        ]);
    }
}
