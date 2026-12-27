<?php

namespace App\Http\Controllers;

use App\Models\ContaPagar;
use App\Models\ContaReceber;
use App\Services\DreService;
use Dompdf\Dompdf;
use Illuminate\Http\Request;

class FinanceiroController extends Controller
{
    public function index(Request $request, DreService $dre)
    {
        $status = $request->query('status', '');
        $periodo = (string) $request->query('periodo', '30d');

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
        $aVencer = ContaPagar::where('status', 0)
            ->whereDate('data_vencimento', '<=', now()->addDays(7)->toDateString())
            ->count();

        return view('financeiro.painel', [
            'receber' => $receber,
            'pagar' => $pagar,
            'status' => $status,
            'periodo' => $periodo,
            'dre' => $dre->calcularDre($periodo),
            'aVencer' => $aVencer,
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

    public function editarReceber(Request $request, int $id)
    {
        $conta = ContaReceber::findOrFail($id);
        $dados = $request->validate([
            'referencia' => ['required', 'string', 'max:150'],
            'valor_integral' => ['required', 'numeric', 'min:0.01'],
            'data_vencimento' => ['required', 'date'],
        ]);
        $conta->update($dados);
        return back()->with('flash_sucesso', 'Conta a receber atualizada.');
    }

    public function excluirReceber(int $id)
    {
        ContaReceber::findOrFail($id)->delete();
        return back()->with('flash_sucesso', 'Conta a receber excluída.');
    }

    public function editarPagar(Request $request, int $id)
    {
        $conta = ContaPagar::findOrFail($id);
        $dados = $request->validate([
            'referencia' => ['required', 'string', 'max:150'],
            'valor_integral' => ['required', 'numeric', 'min:0.01'],
            'data_vencimento' => ['required', 'date'],
        ]);
        $conta->update($dados);
        return back()->with('flash_sucesso', 'Conta a pagar atualizada.');
    }

    public function excluirPagar(int $id)
    {
        ContaPagar::findOrFail($id)->delete();
        return back()->with('flash_sucesso', 'Conta a pagar excluída.');
    }

    public function conciliar(Request $request, DreService $dre)
    {
        $request->validate(['extrato' => ['required', 'file', 'mimes:csv,txt,ofx', 'max:2048']]);
        $res = $dre->conciliarExtrato($request->file('extrato'));
        return back()->with('flash_sucesso', "{$res['importados']} lançamento(s) conciliado(s) com sucesso.");
    }

    public function exportarCsv(Request $request, DreService $dre)
    {
        $dados = $dre->calcularDre((string) $request->query('periodo', '30d'));
        $linhas = ["Indicador;Valor (BRL)"];
        foreach ($dados as $k => $v) {
            if ($k !== 'periodo') {
                $linhas[] = "{$k};" . number_format((float) $v, 2, '.', '');
            }
        }
        return response(implode("\n", $linhas), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="dre-cervejaria.csv"',
        ]);
    }

    public function exportarPdf(Request $request, DreService $dre)
    {
        $dados = $dre->calcularDre((string) $request->query('periodo', '30d'));
        $rows = '';
        foreach ($dados as $k => $v) {
            if ($k !== 'periodo') {
                $rows .= '<tr><td>' . e($k) . '</td><td>R$ ' . number_format((float) $v, 2, ',', '.') . '</td></tr>';
            }
        }
        $html = '<html><body style="font-family:DejaVu Sans,sans-serif;"><h1>DRE Gerencial (' . e($dados['periodo']) . ')</h1><table border="1" cellpadding="6" cellspacing="0" width="100%">' . $rows . '</table></body></html>';
        $dompdf = new Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4');
        $dompdf->render();

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="dre-cervejaria.pdf"',
        ]);
    }
}
