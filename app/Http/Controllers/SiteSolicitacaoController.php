<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\PedidoEvento;
use App\Models\SiteSolicitacao;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SiteSolicitacaoController extends Controller
{
    public function index(Request $request)
    {
        $query = SiteSolicitacao::query()->orderByDesc('id');

        if ($request->filled('tipo') && in_array($request->string('tipo')->toString(), ['orcamento', 'contato'], true)) {
            $query->where('tipo', $request->string('tipo')->toString());
        }
        if ($request->filled('status') && in_array($request->string('status')->toString(), ['novo', 'em_atendimento', 'convertido', 'arquivado'], true)) {
            $query->where('status', $request->string('status')->toString());
        }

        return view('site_editor.solicitacoes', [
            'solicitacoes' => $query->paginate(20)->withQueryString(),
        ]);
    }

    public function atualizarStatus(Request $request, int $id)
    {
        $dados = $request->validate([
            'status' => ['required', 'in:novo,em_atendimento,convertido,arquivado'],
        ]);

        $solicitacao = SiteSolicitacao::findOrFail($id);
        $solicitacao->status = $dados['status'];
        $solicitacao->save();

        return redirect()->route('site.solicitacoes.index')->with('flash_sucesso', 'Status do lead atualizado.');
    }

    public function converterPedido(Request $request, int $id)
    {
        $solicitacao = SiteSolicitacao::findOrFail($id);

        if ($solicitacao->pedido_evento_id) {
            return redirect()->route('eventos.painel')->with('flash_sucesso', 'Este orçamento já foi convertido em pedido.');
        }

        $dados = $request->validate([
            'valor_total' => ['nullable', 'numeric', 'min:0'],
        ]);

        $cliente = Cliente::where('razao_social', $solicitacao->nome)->first();
        if (!$cliente) {
            $cliente = Cliente::create([
                'razao_social' => $solicitacao->nome,
                'nome_fantasia' => $solicitacao->nome,
                'cidade_id' => 1,
                'consumidor_final' => true,
                'contribuinte' => false,
            ]);
        }

        $litros = $solicitacao->publico_estimado
            ? (float) ceil($solicitacao->publico_estimado * 1.5)
            : 50.0;

        $pedido = PedidoEvento::create([
            'site_solicitacao_id' => $solicitacao->id,
            'cliente_id' => $cliente->id,
            'cliente_nome' => $solicitacao->nome,
            'cliente_telefone' => $solicitacao->telefone,
            'cliente_email' => $solicitacao->email,
            'codigo_publico' => 'EV-' . strtoupper(Str::random(6)),
            'token_aprovacao' => Str::random(32),
            'status' => 'orcamento',
            'data_evento' => $solicitacao->data_evento ?? now()->addDays(7)->toDateString(),
            'litros_solicitados' => $litros,
            'valor_total' => (float) ($dados['valor_total'] ?? 0),
            'observacoes' => $solicitacao->mensagem,
        ]);

        $solicitacao->status = 'convertido';
        $solicitacao->pedido_evento_id = $pedido->id;
        $solicitacao->save();

        AuditService::registrar(
            'site_solicitacao.convertida',
            session('user_logged')['id'] ?? null,
            $solicitacao->empresa_id,
            'site_solicitacoes',
            $solicitacao->id,
            [
                'pedido_evento_id' => $pedido->id,
                'cliente_id' => $cliente->id,
            ]
        );

        return redirect()->route('eventos.painel')->with('flash_sucesso', "Lead convertido no Pedido {$pedido->codigo_publico}!");
    }
}
