@extends('layouts.painel')
@section('title', 'Engenharia do Equipamento ESP32 (Exclusivo Super Admin)')
@section('content')
<div class="card" style="border-left:4px solid #08C6D1;margin-bottom:1rem;">
    <h3 style="margin:0;">Projeto Oficial da Chopeira Inteligente LughBier (ESP32)</h3>
    <p class="muted" style="margin:.25rem 0 0;">Área restrita à equipe da plataforma (Super Admin). Contém lista de peças (BOM), esquema de placa, pinagem, integração com máquina de cartão/PIX e gerador de firmware <code>.ino</code>.</p>
</div>

<div class="grid" style="margin-bottom:1rem;">
    <div class="card">
        <h3>1. Lista de Materiais (BOM)</h3>
        <ul>
            <li><strong>Microcontrolador:</strong> ESP32-WROOM-32 (Wi-Fi/BLE).</li>
            <li><strong>Sensor de Fluxo Alimentício:</strong> YF-S201 ou YF-B1 (Hall 5V, engate 3/8" ou 1/2").</li>
            <li><strong>Válvula Solenoide 12V NF:</strong> Corpo inox/polímero grau alimentício (fecha automaticamente sem energia).</li>
            <li><strong>Potência &amp; Proteção:</strong> MOSFET <code>IRLZ44N</code> (ou Relé 5V optoacoplado) + Diodo Flyback <code>1N4007</code> em paralelo na bobina 12V.</li>
            <li><strong>Divisor Resistivo (5V → 3.3V):</strong> <code>10kΩ + 20kΩ</code> no fio de sinal do sensor Hall para proteger o GPIO do ESP32.</li>
            <li><strong>Alimentação &amp; Gabinete:</strong> Fonte 12V 2A + Buck <code>LM2596</code> (5V) + Caixa IP65 contra condensação.</li>
            <li><strong>Opcional Display/RFID:</strong> OLED <code>SSD1306</code> I2C + Leitor RFID <code>MFRC522</code> SPI.</li>
        </ul>
    </div>

    <div class="card">
        <h3>2. Pinagem Oficial (Pinout ESP32)</h3>
        <table>
            <thead><tr><th>Componente</th><th>Pino ESP32</th><th>Observação</th></tr></thead>
            <tbody>
                <tr><td>Sensor Fluxo (Sinal)</td><td><code>GPIO {{ $params['pino_sensor'] }}</code></td><td>Usar divisor 5V → 3.3V + <code>IRAM_ATTR</code></td></tr>
                <tr><td>Solenoide 12V (Relé/MOSFET)</td><td><code>GPIO {{ $params['pino_valvula'] }}</code></td><td>Diodo <code>1N4007</code> obrigatório na bobina</td></tr>
                <tr><td>Display OLED SSD1306</td><td><code>GPIO 21 / 22</code></td><td>I2C SDA / SCL</td></tr>
                <tr><td>Leitor RFID RC522</td><td><code>GPIO 5, 18, 19, 23</code></td><td>Barramento SPI (comandas pré-pagas)</td></tr>
                <tr><td>LED Status</td><td><code>GPIO 2</code></td><td>Pisca quando aguardando Wi-Fi</td></tr>
            </tbody>
        </table>
    </div>
</div>

<div class="card" style="margin-bottom:1rem;">
    <h3>3. Integração com Máquina de Cartão (SmartPOS / TEF) e PIX</h3>
    <div class="grid">
        <div>
            <strong>A) PIX Dinâmico (QR na Torneira / OLED)</strong>
            <p class="muted">Cliente escaneia <code>/autoatendimento/{codigo}</code>, paga via gateway (Asaas / Mercado Pago / Pagar.me), webhook libera o ESP32 em <code>GET /api/iot/v1/status</code>.</p>
        </div>
        <div>
            <strong>B) SmartPOS (Moderninha Smart / Point Smart / Stone)</strong>
            <p class="muted">Arquitetura Cloud-to-Cloud: o app na maquininha Android aprova crédito/débito e envia confirmação à LughBier, liberando a válvula remotamente.</p>
        </div>
        <div>
            <strong>C) Cartão / Pulseira RFID (<code>MFRC522</code>)</strong>
            <p class="muted">Cliente carrega saldo na maquininha do caixa; na torneira, aproxima o cartão RFID para liberar e debitar por ml servido.</p>
        </div>
    </div>
</div>

<div class="card" style="margin-bottom:1rem;">
    <h3>4. Gerador Interativo de Firmware ESP32 (<code>.ino</code>)</h3>
    <form method="POST" action="/admin/iot-hardware/firmware">
        @csrf
        <div class="grid">
            <div><label>SSID Wi-Fi</label><input type="text" name="ssid" value="{{ $params['ssid'] }}" required></div>
            <div><label>Senha Wi-Fi</label><input type="text" name="wifi_pass" value="{{ $params['wifi_pass'] }}" required></div>
            <div><label>URL Base API IoT</label><input type="url" name="api_base" value="{{ $params['api_base'] }}" required></div>
            <div><label>X-Device-Token</label><input type="text" name="device_token" value="{{ $params['device_token'] }}" required></div>
            <div><label>Pino Sensor (GPIO)</label><input type="number" name="pino_sensor" value="{{ $params['pino_sensor'] }}" required></div>
            <div><label>Pino Válvula (GPIO)</label><input type="number" name="pino_valvula" value="{{ $params['pino_valvula'] }}" required></div>
        </div>
        <div style="display:flex;gap:.5rem;flex-wrap:wrap;">
            <button type="submit">Atualizar Código na Tela</button>
            <button type="submit" name="baixar" value="1" class="btn-secondary">Baixar Arquivo .ino</button>
        </div>
    </form>
</div>

<div class="card">
    <h3>5. Código Firmware Gerado</h3>
    <pre style="background:#07172E;color:#E2E8F0;padding:1rem;border-radius:10px;overflow-x:auto;font-size:.8rem;"><code>{{ $firmwareCodigo }}</code></pre>
</div>
@endsection
