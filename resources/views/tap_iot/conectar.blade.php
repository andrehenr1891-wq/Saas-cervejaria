@extends('layouts.painel')
@section('title', 'Conectar Wi-Fi & Equipamento (ESP32)')
@section('content')
<div class="grid" style="margin-bottom:1rem;">
    <div class="card">
        <h3>Passo 1 — Ligar e Acessar a Rede da Chopeira</h3>
        <p class="muted">1. Ligue a chopeira ESP32 na tomada. Se ainda não estiver no Wi-Fi (ou segure o botão Config por 3s), ela criará a rede <code>LUGHBIER-TAP-XXXX</code>.</p>
        <p class="muted">2. Conecte seu celular nessa rede Wi-Fi e acesse <code>http://192.168.4.1</code>.</p>
    </div>

    <div class="card">
        <h3>Passo 2 — Informar Wi-Fi da Cervejaria/Evento &amp; Parear</h3>
        <p class="muted">No portal da chopeira (<code>192.168.4.1</code>), escolha o Wi-Fi do taproom (e opcionalmente um Wi-Fi 4G backup para eventos) e digite o <strong>Código de Pareamento (6 dígitos)</strong> gerado abaixo.</p>
    </div>
</div>

<div class="card">
    <h3>Meus Equipamentos ESP32 ({{ $dispositivos->count() }})</h3>
    <table>
        <thead><tr><th>Equipamento</th><th>Status / Sinal Wi-Fi</th><th>Código Pareamento</th><th>Auto-Calibração (Passo 3)</th></tr></thead>
        <tbody>
        @forelse($dispositivos as $d)
            @php $online = $d->ultimo_heartbeat_em && $d->ultimo_heartbeat_em->gt(now()->subSeconds(30)); @endphp
            <tr>
                <td>
                    <strong>{{ $d->nome }}</strong><br>
                    <small class="muted"><code>{{ $d->codigo_hardware }}</code> · {{ $d->pulsos_por_litro }} pulsos/L</small>
                </td>
                <td>
                    <span class="badge" style="{{ $online ? 'background:#dcfce7;color:#166534;' : '' }}">{{ $online ? 'ONLINE' : 'AGUARDANDO WI-FI' }}</span><br>
                    <small class="muted">
                        Sinal: {{ $d->rssi_wifi ? $d->rssi_wifi . ' dBm' : '-' }} · IP: {{ $d->ip_local ?: '-' }}
                    </small>
                </td>
                <td>
                    @if($d->codigo_pareamento && $d->pareamento_expira_em && $d->pareamento_expira_em->isFuture())
                        <div style="font-size:1.15rem;font-weight:800;letter-spacing:.1em;color:#08C6D1;">{{ $d->codigo_pareamento }}</div>
                        <small class="muted">Expira {{ $d->pareamento_expira_em->diffForHumans() }}</small>
                    @endif
                    <form method="POST" action="/tap-iot/{{ $d->id }}/codigo-pareamento" style="margin-top:.3rem;">
                        @csrf
                        <button type="submit" class="btn-secondary">Gerar Código 6 Dígitos</button>
                    </form>
                </td>
                <td>
                    <form method="POST" action="/tap-iot/{{ $d->id }}/calibrar" style="display:flex;gap:.3rem;flex-wrap:wrap;align-items:center;">
                        @csrf
                        <input type="number" name="pulsos_medidos" placeholder="Pulsos" min="1" style="width:80px;margin:0;padding:.25rem;">
                        <input type="number" step="1" name="ml_real_medido" value="500" min="50" required placeholder="ml real" style="width:80px;margin:0;padding:.25rem;">
                        <button type="submit">Calibrar</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="4">Cadastre seu equipamento primeiro em <a href="/tap-iot">Chopeira ESP32 &amp; IoT</a>.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
