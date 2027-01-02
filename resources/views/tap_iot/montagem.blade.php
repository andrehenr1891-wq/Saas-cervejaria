@extends('layouts.painel')
@section('title', 'Montagem & Firmware Personalizado ESP32')
@section('content')
@include('components.enterprise_iot_disclaimer', ['compact' => true])
@if(!$selecionado)
    <div class="card">
        <h3>Nenhum equipamento cadastrado</h3>
        <p class="muted">Cadastre primeiro sua chopeira ESP32 em <a href="/tap-iot">Chopeira ESP32 &amp; IoT</a> para gerar seu guia de montagem e firmware personalizado.</p>
    </div>
@else
@php
    $hw = $selecionado->hardware_config ?? [];
    $sensorMod = $hw['sensor_modelo'] ?? 'yf_s201';
    $acionamento = $hw['acionamento'] ?? 'mosfet_irlz44n';
    $usarOled = !empty($hw['usar_oled']);
    $usarRfid = !empty($hw['usar_rfid']);
    $pinoSensor = (int) ($hw['pino_sensor'] ?? 27);
    $pinoValvula = (int) ($hw['pino_valvula'] ?? 26);
@endphp

<div class="card" style="margin-bottom:1rem;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.75rem;">
    <div>
        <h3 style="margin:0;">Estúdio de Montagem — {{ $selecionado->nome }}</h3>
        <p class="muted" style="margin:.25rem 0 0;">Configure suas peças, veja a ligação exata dos fios e envie a configuração para o ESP32 via USB ou baixe o <code>.ino</code>.</p>
    </div>
    <form method="GET" action="/tap-iot/montagem" style="display:flex;gap:.4rem;align-items:center;">
        <select name="dispositivo_id" onchange="this.form.submit()" style="margin:0;width:220px;">
            @foreach($dispositivos as $d)
                <option value="{{ $d->id }}" @selected($d->id === $selecionado->id)>{{ $d->nome }} ({{ $d->codigo_hardware }})</option>
            @endforeach
        </select>
    </form>
</div>

<div class="grid" style="margin-bottom:1rem;">
    <div class="card">
        <h3>Etapa 1 — Selecionar Peças &amp; Pinos</h3>
        <form method="POST" action="/tap-iot/{{ $selecionado->id }}/montagem">
            @csrf
            <label>Modelo do Sensor de Fluxo</label>
            <select name="sensor_modelo">
                @foreach($sensores as $chave => $info)
                    <option value="{{ $chave }}" @selected($sensorMod === $chave)>{{ $info['nome'] }} ({{ $info['pulsos'] }} p/L)</option>
                @endforeach
            </select>
            <label>Acionamento da Solenoide 12V</label>
            <select name="acionamento">
                <option value="mosfet_irlz44n" @selected($acionamento === 'mosfet_irlz44n')>MOSFET IRLZ44N + Diodo 1N4007</option>
                <option value="rele_5v" @selected($acionamento === 'rele_5v')>Módulo Relé 5V Optoacoplado + Diodo 1N4007</option>
            </select>
            <div class="grid">
                <div><label>Pino Sensor (GPIO)</label><input type="number" name="pino_sensor" value="{{ $pinoSensor }}" min="1" max="39" required></div>
                <div><label>Pino Solenoide (GPIO)</label><input type="number" name="pino_valvula" value="{{ $pinoValvula }}" min="1" max="39" required></div>
                <div>
                    <label>Modo de Cobrança</label>
                    <select name="modo_cobranca">
                        <option value="pix_prepago" @selected($selecionado->modo_cobranca === 'pix_prepago')>PIX Pré-Pago</option>
                        <option value="cartao_pospago" @selected($selecionado->modo_cobranca === 'cartao_pospago')>Cartão Pós-Pago</option>
                        <option value="comanda_rfid" @selected($selecionado->modo_cobranca === 'comanda_rfid')>Comanda / RFID</option>
                    </select>
                </div>
                <div><label>Preço / 100ml (R$)</label><input type="number" step="0.01" name="preco_por_100ml" value="{{ $selecionado->preco_por_100ml }}" required></div>
            </div>
            <label style="display:flex;align-items:center;gap:8px;margin:.35rem 0;">
                <input type="checkbox" name="usar_oled" value="1" @checked($usarOled) style="width:auto;margin:0;"> Incluir Display OLED SSD1306 (I2C)
            </label>
            <label style="display:flex;align-items:center;gap:8px;margin:.35rem 0 .85rem;">
                <input type="checkbox" name="usar_rfid" value="1" @checked($usarRfid) style="width:auto;margin:0;"> Incluir Leitor RFID MFRC522 (SPI)
            </label>
            <button type="submit">Salvar Configuração &amp; Atualizar Guia</button>
        </form>
    </div>

    <div class="card">
        <h3>Etapa 2 — Guia de Ligação dos Fios (Personalizado)</h3>
        <table>
            <thead><tr><th>Peça</th><th>Ligação no ESP32</th><th>Atenção</th></tr></thead>
            <tbody>
                <tr><td>Sensor {{ $sensores[$sensorMod]['nome'] ?? $sensorMod }}</td><td>Sinal → <code>GPIO {{ $pinoSensor }}</code></td><td>Usar divisor 10kΩ + 20kΩ (5V → 3.3V)</td></tr>
                <tr><td>{{ $acionamento === 'rele_5v' ? 'Relé 5V' : 'MOSFET IRLZ44N' }} + Solenoide 12V</td><td>Controle → <code>GPIO {{ $pinoValvula }}</code></td><td>Diodo <code>1N4007</code> em paralelo na bobina 12V</td></tr>
                @if($usarOled)
                    <tr><td>Display OLED SSD1306</td><td>SDA → <code>GPIO 21</code> / SCL → <code>GPIO 22</code></td><td>Alimentar em 3.3V</td></tr>
                @endif
                @if($usarRfid)
                    <tr><td>Leitor RFID MFRC522</td><td>SDA <code>5</code> / SCK <code>18</code> / MOSI <code>23</code> / MISO <code>19</code></td><td>Alimentar em 3.3V (nunca 5V!)</td></tr>
                @endif
            </tbody>
        </table>
        <p class="muted" style="margin-top:.75rem;">Alterações de preço, calibração e pinos são sincronizadas sem fio automaticamente quando o ESP32 estiver online.</p>
    </div>
</div>

<div class="card" style="margin-bottom:1rem;">
    <h3>Etapa 3 — Enviar Configuração via USB ou Baixar Firmware (<code>.ino</code>)</h3>
    <form method="POST" action="/tap-iot/{{ $selecionado->id }}/firmware">
        @csrf
        <div class="grid">
            <div><label>SSID Wi-Fi (Opcional)</label><input type="text" id="usb_ssid" name="ssid" placeholder="Wi-Fi do Taproom"></div>
            <div><label>Senha Wi-Fi</label><input type="text" id="usb_pass" name="wifi_pass" placeholder="Senha do Wi-Fi"></div>
            <div><label>X-Device-Token (ou deixe vazio para gerar novo)</label><input type="text" id="usb_token" name="device_token" placeholder="iot_..."></div>
        </div>
        <div style="display:flex;gap:.5rem;flex-wrap:wrap;margin-top:.5rem;">
            <button type="submit" name="gerar_novo_token" value="1">Baixar Firmware Personalizado (.ino)</button>
            <button type="button" class="btn-secondary" onclick="enviarConfigViaUsb()">Enviar Wi-Fi/Token via USB (Chrome/Edge)</button>
            <button type="button" class="btn-secondary" onclick="verificarOnline({{ $selecionado->id }})">Verificar Equipamento Online</button>
        </div>
    </form>
    <div id="usb-log" style="margin-top:.75rem;font-family:monospace;font-size:.82rem;color:#08C6D1;"></div>
</div>

<div class="card">
    <h3>Prévia do Firmware Personalizado (<code>{{ $selecionado->codigo_hardware }}</code>)</h3>
    <pre style="background:#07172E;color:#E2E8F0;padding:1rem;border-radius:10px;overflow-x:auto;font-size:.8rem;"><code>{{ $firmwareCodigo }}</code></pre>
</div>

<script>
async function enviarConfigViaUsb() {
    const log = document.getElementById('usb-log');
    if (!('serial' in navigator)) {
        log.textContent = 'Web Serial API não suportada neste navegador. Use Chrome/Edge no computador ou baixe o arquivo .ino.';
        return;
    }
    try {
        const port = await navigator.serial.requestPort();
        await port.open({ baudRate: 115200 });
        const writer = port.writable.getWriter();
        const payload = JSON.stringify({
            ssid: document.getElementById('usb_ssid').value,
            wifi_pass: document.getElementById('usb_pass').value,
            device_token: document.getElementById('usb_token').value
        }) + '\n';
        await writer.write(new TextEncoder().encode(payload));
        writer.releaseLock();
        await port.close();
        log.textContent = 'Configuração enviada via USB com sucesso! O ESP32 está reiniciando para conectar.';
    } catch (e) {
        log.textContent = 'Falha ao enviar via USB: ' + e.message;
    }
}
async function verificarOnline(id) {
    const log = document.getElementById('usb-log');
    const r = await fetch('/tap-iot/' + id + '/ping-status');
    const d = await r.json();
    log.textContent = d.online
        ? 'ONLINE! IP: ' + (d.ip_local || '-') + ' | Sinal: ' + (d.rssi_wifi || '-') + ' dBm'
        : 'Equipamento ainda offline. Aguardando conexão Wi-Fi.';
}
</script>
@endif
@endsection
