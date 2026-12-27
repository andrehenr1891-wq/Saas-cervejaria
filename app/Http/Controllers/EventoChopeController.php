<?php

namespace App\Http\Controllers;

use App\Models\Barril;
use App\Models\Chopeira;
use App\Models\Lote;
use App\Models\ManutencaoChopeira;
use App\Models\PedidoEvento;
use App\Services\EventoChopeService;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Dompdf\Dompdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class EventoChopeController extends Controller
{
    public function __construct(private readonly EventoChopeService $service)
    {
    }

    public function criarPedido(Request $request): JsonResponse
    {
        $dados = $request->validate([
            'cliente_nome' => ['required', 'string', 'max:150'],
            'cliente_telefone' => ['nullable', 'string', 'max:30'],
            'cliente_email' => ['nullable', 'email', 'max:120'],
            'data_evento' => ['required', 'date'],
            'data_retirada_prevista' => ['nullable', 'date'],
            'endereco_evento' => ['nullable', 'string', 'max:255'],
            'litros_solicitados' => ['required', 'numeric', 'min:1'],
            'valor_total' => ['nullable', 'numeric', 'min:0'],
            'custo_estimado' => ['nullable', 'numeric', 'min:0'],
            'observacoes' => ['nullable', 'string'],
        ]);

        $pedido = PedidoEvento::create(array_merge($dados, [
            'codigo_publico' => 'EV-' . strtoupper(Str::random(6)),
            'token_aprovacao' => Str::random(40),
            'status' => isset($dados['valor_total']) ? 'orcado' : 'solicitado',
        ]));

        if (!$request->wantsJson()) {
            return back()->with('flash_sucesso', 'Pedido de evento criado: ' . $pedido->codigo_publico);
        }

        return response()->json($pedido, 201);
    }

    public function encherBarril(Request $request, int $barrilId): JsonResponse
    {
        $request->validate(['lote_id' => ['required', 'integer']]);
        $barril = Barril::findOrFail($barrilId);
        $lote = Lote::findOrFail((int) $request->input('lote_id'));

        try {
            $atualizado = $this->service->encherBarril($barril, $lote);
        } catch (\DomainException $e) {
            if (!$request->wantsJson()) {
                return back()->withErrors(['barril' => $e->getMessage()]);
            }
            throw $e;
        }

        if (!$request->wantsJson()) {
            return back()->with('flash_sucesso', "Barril {$atualizado->codigo} cheio com lote {$lote->codigo_lote}.");
        }

        return response()->json($atualizado);
    }

    public function reservar(Request $request, int $pedidoId): JsonResponse
    {
        $dados = $request->validate([
            'tipo_ativo' => ['required', 'in:barril,chopeira'],
            'ativo_id' => ['required', 'integer'],
            'data_inicio' => ['required', 'date'],
            'data_fim' => ['required', 'date', 'after_or_equal:data_inicio'],
        ]);

        $pedido = PedidoEvento::findOrFail($pedidoId);
        try {
            $reserva = $this->service->reservarAtivo(
                $pedido,
                $dados['tipo_ativo'],
                (int) $dados['ativo_id'],
                $dados['data_inicio'],
                $dados['data_fim']
            );
        } catch (\DomainException $e) {
            if (!$request->wantsJson()) {
                return back()->withErrors(['reserva' => $e->getMessage()]);
            }
            throw $e;
        }

        if (!$request->wantsJson()) {
            return back()->with('flash_sucesso', "Ativo reservado para o pedido {$pedido->codigo_publico}.");
        }

        return response()->json($reserva, 201);
    }

    public function ativosFora(): JsonResponse
    {
        return response()->json($this->service->ativosFora());
    }

    public function resultado(int $pedidoId): JsonResponse
    {
        $pedido = PedidoEvento::findOrFail($pedidoId);
        return response()->json($this->service->resultadoEvento($pedido));
    }

    public function propostaPdf(int $pedidoId)
    {
        $pedido = PedidoEvento::findOrFail($pedidoId);
        $html = view('eventos.proposta_pdf', compact('pedido'))->render();

        $dompdf = new Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4');
        $dompdf->render();

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="proposta-' . $pedido->codigo_publico . '.pdf"',
        ]);
    }

    public function whatsappLink(int $pedidoId): JsonResponse
    {
        $pedido = PedidoEvento::findOrFail($pedidoId);
        $fone = preg_replace('/\D/', '', (string) $pedido->cliente_telefone);
        $linkAprovacao = url('/proposta/' . $pedido->token_aprovacao);
        $texto = "Olá {$pedido->cliente_nome}! Segue a proposta {$pedido->codigo_publico} para o evento em {$pedido->data_evento->format('d/m/Y')} (R$ "
            . number_format($pedido->valor_total, 2, ',', '.') . "). Aprove aqui: {$linkAprovacao}";

        return response()->json([
            'whatsapp_url' => 'https://api.whatsapp.com/send?phone=' . $fone . '&text=' . rawurlencode($texto),
        ]);
    }

    public function qrCode(string $tipo, int $id)
    {
        $ativo = $tipo === 'barril' ? Barril::findOrFail($id) : Chopeira::findOrFail($id);
        $url = url('/eventos/qr/' . $ativo->codigo);

        $writer = new Writer(new ImageRenderer(new RendererStyle(220), new SvgImageBackEnd()));

        return response($writer->writeString($url), 200, [
            'Content-Type' => 'image/svg+xml',
        ]);
    }

    public function entregas()
    {
        $pedidos = PedidoEvento::with('reservas')
            ->whereIn('status', ['aprovado', 'em_entrega', 'entregue'])
            ->orderBy('data_evento')
            ->get();

        return view('eventos.entregas', compact('pedidos'));
    }

    public function agenda()
    {
        $itens = collect();

        foreach (PedidoEvento::whereNotIn('status', ['cancelado', 'finalizado'])->orderBy('data_evento')->get() as $p) {
            $itens->push([
                'data' => $p->data_evento->toDateString(),
                'tipo' => 'Evento',
                'descricao' => "{$p->codigo_publico} — {$p->cliente_nome} ({$p->litros_solicitados}L)",
                'detalhe' => ucfirst($p->status),
            ]);
            if ($p->data_retirada_prevista) {
                $itens->push([
                    'data' => $p->data_retirada_prevista->toDateString(),
                    'tipo' => 'Retirada',
                    'descricao' => "Recolhimento {$p->codigo_publico} — {$p->cliente_nome}",
                    'detalhe' => 'Previsto',
                ]);
            }
        }

        foreach (Lote::whereNotNull('data_validade')->where('volume_disponivel_litros', '>', 0)->get() as $l) {
            $itens->push([
                'data' => $l->data_validade->toDateString(),
                'tipo' => 'Validade Lote',
                'descricao' => "Lote {$l->codigo_lote} ({$l->volume_disponivel_litros}L disponíveis)",
                'detalhe' => $l->data_validade->isPast() ? 'Vencido' : 'Ativo',
            ]);
        }

        foreach (ManutencaoChopeira::whereNotNull('proxima_manutencao')->get() as $m) {
            $itens->push([
                'data' => $m->proxima_manutencao->toDateString(),
                'tipo' => 'Manutenção Chopeira',
                'descricao' => "Chopeira #{$m->chopeira_id} — {$m->descricao}",
                'detalhe' => ucfirst($m->tipo),
            ]);
        }

        $itens = $itens->sortBy('data')->values();

        return view('eventos.agenda', compact('itens'));
    }
}
