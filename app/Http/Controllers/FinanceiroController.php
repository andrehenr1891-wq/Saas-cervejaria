<?php

namespace App\Http\Controllers;

use App\Models\ContaPagar;
use App\Models\ContaReceber;
use Illuminate\Http\Request;

class FinanceiroController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status', '');

        $receber = ContaReceber::when($status !== '', fn ($q) => $q->where('status', (int) $status))
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'rec_page')
            ->withQueryString();

        $pagar = ContaPagar::when($status !== '', fn ($q) => $q->where('status', (int) $status))
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'pag_page')
            ->withQueryString();

        $totalReceberAberto = (float) ContaReceber::where('status', 0)->sum('valor_integral');
        $totalReceberPago = (float) ContaReceber::where('status', 1)->sum('valor_integral');
        $totalPagarAberto = (float) ContaPagar::where('status', 0)->sum('valor_integral');
        $totalPagarPago = (float) ContaPagar::where('status', 1)->sum('valor_integral');

        return view('financeiro.painel', [
            'receber' => $receber,
            'pagar' => $pagar,
            'status' => $status,
            'saldoRealizado' => $totalReceberPago - $totalPagarPago,
            'saldoPrevisto' => ($totalReceberPago + $totalReceberAberto) - ($totalPagarPago + $totalPagarAberto),
            'totalReceberAberto' => $totalReceberAberto,
            'totalPagarAberto' => $totalPagarAberto,
        ]);
    }

    public function criarReceber(Request $request)
    {
        $dados = $request->validate([
            'referencia' => ['required', 'string', 'max:150'],
            'valor_integral' => ['required', 'numeric', 'min:0.01'],
            'data_vencimento' => ['required', 'date'],
        ]);

        ContaReceber::create(array_merge($dados, ['status' => 0]));
        return back()->with('flash_sucesso', 'Conta a receber lançada.');
    }

    public function baixarReceber(int $id)
    {
        $conta = ContaReceber::findOrFail($id);
        $conta->status = 1;
        $conta->save();
        return back()->with('flash_sucesso', 'Recebimento confirmado.');
    }

    public function criarPagar(Request $request)
    {
        $dados = $request->validate([
            'referencia' => ['required', 'string', 'max:150'],
            'valor_integral' => ['required', 'numeric', 'min:0.01'],
            'data_vencimento' => ['required', 'date'],
        ]);

        ContaPagar::create(array_merge($dados, ['status' => 0]));
        return back()->with('flash_sucesso', 'Conta a pagar lançada.');
    }

    public function baixarPagar(int $id)
    {
        $conta = ContaPagar::findOrFail($id);
        $conta->status = 1;
        $conta->save();
        return back()->with('flash_sucesso', 'Pagamento confirmado.');
    }
}
