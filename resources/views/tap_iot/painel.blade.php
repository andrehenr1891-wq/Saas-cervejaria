@extends('layouts.painel')
@section('title', 'Chopeira Inteligente ESP32 & Autoatendimento')
@section('content')
<div class="card" style="margin-bottom:1rem;">
    <h3>Cadastrar Equipamento ESP32</h3>
    <form method="POST" action="/tap-iot">
        @csrf
        <div class="grid">
            <div><label>Código Hardware</label><input type="text" name="codigo_hardware" required placeholder="ESP32-TAP-01"></div>
            <div><label>Nome / Torneira</label><input type="text" name="nome" required placeholder="Torneira 1 — IPA"></div>
            <div><label>Pulsos por Litro (Calibração)</label><input type="number" step="0.01" name="pulsos_por_litro" value="450" required></div>
            <div><label>Preço por 100ml (R$)</label><input type="number" step="0.01" name="preco_por_100ml" value="3.50" required></div>
            <div>
                <label>Modo de Cobrança</label>
                <select name="modo_cobranca">
                    <option value="pix_prepago">PIX Pré-Pago (QR na Torneira)</option>
                    <option value="cartao_pospago">Cartão Pós-Pago / SmartPOS</option>
                    <option value="comanda_rfid">Comanda / Liberação Manual</option>
                </select>
            </div>
            <div>
                <label>Lote Vinculado</label>
                <select name="lote_id">
                    <option value="">Nenhum</option>
                    @foreach($lotes as $lt)
                        <option value="{{ $lt->id }}">{{ $lt->codigo_lote }} — {{ $lt->estilo }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <button type="submit">Cadastrar ESP32 &amp; Gerar Token</button>
    </form>
</div>

<div class="card" style="margin-bottom:1rem;">
    <h3>Equipamentos ESP32 Conectados ({{ $dispositivos->count() }})</h3>
    <table>
        <thead><tr><th>Hardware</th><th>Nome</th><th>Calibração / Preço</th><th>Válvula</th><th>Autoatendimento</th><th>Ações</th></tr></thead>
        <tbody>
        @forelse($dispositivos as $d)
            <tr>
                <td><strong>{{ $d->codigo_hardware }}</strong><br><small class="muted">{{ $d->ultimo_heartbeat_em ? 'Online ' . $d->ultimo_heartbeat_em->diffForHumans() : 'Sem heartbeat' }}</small></td>
                <td>{{ $d->nome }}</td>
                <td>{{ $d->pulsos_por_litro }} p/L · R$ {{ number_format($d->preco_por_100ml, 2, ',', '.') }}/100ml</td>
                <td><span class="badge">{{ $d->valvula_aberta ? 'ABERTA (' . $d->limite_ml_autorizado . 'ml)' : 'FECHADA' }}</span></td>
                <td><a href="/autoatendimento/{{ $d->codigo_hardware }}" target="_blank">Abrir QR / Autoatendimento</a></td>
                <td style="display:flex;gap:.3rem;flex-wrap:wrap;">
                    <form method="POST" action="/tap-iot/{{ $d->id }}/liberar" style="display:flex;gap:.2rem;">
                        @csrf
                        <input type="number" name="ml_autorizados" value="500" min="50" style="width:65px;margin:0;padding:.2rem;">
                        <button type="submit" class="btn-secondary">Liberar</button>
                    </form>
                    <form method="POST" action="/tap-iot/{{ $d->id }}/bloquear">
                        @csrf
                        <button type="submit" class="btn-danger">Fechar</button>
                    </form>
                    <form method="POST" action="/tap-iot/{{ $d->id }}/rotacionar-token">
                        @csrf
                        <button type="submit" class="btn-secondary">Novo Token</button>
                    </form>
                    <form method="POST" action="/tap-iot/{{ $d->id }}" onsubmit="return confirm('Excluir dispositivo?');">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn-danger">Excluir</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="6">Nenhum equipamento ESP32 cadastrado ainda.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="card" style="margin-bottom:1rem;">
    <h3>Sessões de Consumo Recentes ({{ $sessoes->count() }})</h3>
    <table>
        <thead><tr><th>Sessão</th><th>Dispositivo</th><th>Método</th><th>Volume</th><th>Valor</th><th>Status</th></tr></thead>
        <tbody>
        @forelse($sessoes as $s)
            <tr>
                <td><code>{{ $s->codigo_sessao }}</code></td>
                <td>{{ $s->dispositivo?->nome ?? '-' }}</td>
                <td>{{ strtoupper($s->metodo_pagamento) }}</td>
                <td>{{ $s->ml_consumidos }} / {{ $s->ml_autorizados }} ml</td>
                <td>R$ {{ number_format($s->valor_cobrado, 2, ',', '.') }}</td>
                <td><span class="badge">{{ $s->status }}</span></td>
            </tr>
        @empty
            <tr><td colspan="6">Nenhuma sessão registrada.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="card">
    <h3>Firmware Base ESP32 (Arduino C++ — Sensor Hall + Solenoide 12V)</h3>
    <pre style="background:#0B1320;color:#E2E8F0;padding:1rem;border-radius:10px;overflow-x:auto;font-size:.8rem;"><code>// Maltaris Smart Tap ESP32 Sketch
#include &lt;WiFi.h&gt;
#include &lt;HTTPClient.h&gt;

const char* API_BASE = "{{ url('/api/iot/v1') }}";
const char* DEVICE_TOKEN = "COLE_SEU_X_DEVICE_TOKEN_AQUI";
const int FLOW_PIN = 27;
const int RELAY_PIN = 26;

volatile long pulsos = 0;
void IRAM_ATTR contarPulso() { pulsos++; }

void setup() {
  pinMode(FLOW_PIN, INPUT_PULLUP);
  pinMode(RELAY_PIN, OUTPUT);
  digitalWrite(RELAY_PIN, LOW);
  attachInterrupt(digitalPinToInterrupt(FLOW_PIN), contarPulso, FALLING);
}
// Polling GET /api/iot/v1/status com header X-Device-Token; ao liberar, aciona RELAY_PIN
// e envia POST /api/iot/v1/consumo com codigo_sessao, pulsos e finalizar=true ao atingir limite_ml.</code></pre>
</div>
@endsection
