<?php

namespace App\Http\Controllers;

use App\Models\Barril;
use App\Models\Chopeira;
use App\Models\Dominio;
use App\Models\Empresa;
use App\Models\FichaTecnicaCerveja;
use App\Models\GatewayConfig;
use App\Models\Lote;
use App\Models\OrdemProducao;
use App\Models\PedidoEvento;
use App\Models\Plano;
use App\Models\Revendedor;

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
        ]);
    }
}
