<?php

namespace App\Http\Controllers;

use App\Models\Esp32Dispositivo;
use App\Models\Esp32SessaoConsumo;
use App\Models\GatewayConfig;
use App\Models\Lote;
use App\Models\Scopes\TenantScope;
use App\Models\TaplistTorneira;
use App\Services\Esp32FirmwareService;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class TapIotController extends Controller
{
    public function index()
    {
        $dispositivos = Schema::hasTable('esp32_dispositivos')
            ? Esp32Dispositivo::orderByDesc('id')->get()
            : collect();
        $sessoes = Schema::hasTable('esp32_sessoes_consumo')
            ? Esp32SessaoConsumo::with('dispositivo')->orderByDesc('id')->limit(30)->get()
            : collect();
        $lotes = Lote::where('status', 'ativo')->orderByDesc('id')->get();
        $torneiras = Schema::hasTable('taplist_torneiras')
            ? TaplistTorneira::orderBy('numero_torneira')->get()
            : collect();

        return view('tap_iot.painel', compact('dispositivos', 'sessoes', 'lotes', 'torneiras'));
    }

    public function store(Request $request)
    {
        if (!Schema::hasTable('esp32_dispositivos')) {
            return back()->withErrors(['iot' => 'Tabela esp32_dispositivos pendente de migração. Acesse /admin como Super Admin e clique em "Atualizar Banco (Migrações)".']);
        }

        $dados = $request->validate([
            'codigo_hardware' => ['required', 'string', 'max:60', 'unique:esp32_dispositivos,codigo_hardware'],
            'nome' => ['required', 'string', 'max:120'],
            'pulsos_por_litro' => ['required', 'numeric', 'min:10'],
            'preco_por_100ml' => ['required', 'numeric', 'min:0'],
            'modo_cobranca' => ['required', 'in:pix_prepago,cartao_pospago,comanda_rfid'],
            'lote_id' => ['nullable', 'integer'],
            'torneira_id' => ['nullable', 'integer'],
        ]);

        $plainToken = 'iot_' . Str::random(36);
        Esp32Dispositivo::create(array_merge($dados, [
            'token_hash' => hash('sha256', $plainToken),
            'valvula_aberta' => false,
            'limite_ml_autorizado' => 0,
            'ativo' => true,
        ]));

        return back()->with('flash_sucesso', "ESP32 cadastrado! Copie o X-Device-Token (exibido uma vez): {$plainToken}");
    }

    public function update(Request $request, int $id)
    {
        $disp = Esp32Dispositivo::findOrFail($id);
        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:120'],
            'pulsos_por_litro' => ['required', 'numeric', 'min:10'],
            'preco_por_100ml' => ['required', 'numeric', 'min:0'],
            'modo_cobranca' => ['required', 'in:pix_prepago,cartao_pospago,comanda_rfid'],
            'lote_id' => ['nullable', 'integer'],
        ]);
        $disp->update($dados);

        return back()->with('flash_sucesso', 'Configuração do ESP32 atualizada.');
    }

    public function rotacionarToken(int $id)
    {
        $disp = Esp32Dispositivo::findOrFail($id);
        $plainToken = 'iot_' . Str::random(36);
        $disp->token_hash = hash('sha256', $plainToken);
        $disp->save();

        return back()->with('flash_sucesso', "Novo X-Device-Token gerado: {$plainToken}");
    }

    public function liberarManual(Request $request, int $id)
    {
        $disp = Esp32Dispositivo::findOrFail($id);
        $ml = max(50, (int) $request->input('ml_autorizados', 500));

        Esp32SessaoConsumo::create([
            'dispositivo_id' => $disp->id,
            'lote_id' => $disp->lote_id,
            'codigo_sessao' => 'MAN-' . strtoupper(Str::random(8)),
            'metodo_pagamento' => 'comanda',
            'ml_autorizados' => $ml,
            'status' => 'autorizada',
        ]);

        $disp->valvula_aberta = true;
        $disp->limite_ml_autorizado = $ml;
        $disp->save();

        return back()->with('flash_sucesso', "Válvula liberada manualmente para {$ml}ml.");
    }

    public function bloquearEmergencia(int $id)
    {
        $disp = Esp32Dispositivo::findOrFail($id);
        $disp->valvula_aberta = false;
        $disp->limite_ml_autorizado = 0;
        $disp->save();

        return back()->with('flash_sucesso', 'Válvula bloqueada com sucesso.');
    }

    public function destroy(int $id)
    {
        Esp32Dispositivo::findOrFail($id)->delete();
        return back()->with('flash_sucesso', 'Dispositivo ESP32 removido.');
    }

    public function autoatendimento(string $codigoHardware)
    {
        $disp = Esp32Dispositivo::withoutGlobalScope(TenantScope::class)
            ->where('codigo_hardware', $codigoHardware)
            ->where('ativo', true)
            ->firstOrFail();

        return view('tap_iot.autoatendimento', ['disp' => $disp, 'sessao' => null]);
    }

    public function iniciarAutoatendimento(Request $request, string $codigoHardware)
    {
        $disp = Esp32Dispositivo::withoutGlobalScope(TenantScope::class)
            ->where('codigo_hardware', $codigoHardware)
            ->where('ativo', true)
            ->firstOrFail();

        $dados = $request->validate([
            'metodo_pagamento' => ['required', 'in:pix,cartao'],
            'ml_autorizados' => ['nullable', 'integer', 'min:100', 'max:5000'],
        ]);

        $ml = (int) ($dados['ml_autorizados'] ?? 500);

        $sessao = app(TenantContext::class)->runAs((int) $disp->empresa_id, function () use ($disp, $dados, $ml) {
            $gateway = GatewayConfig::where('ativo', true)->first();
            $ehPix = $dados['metodo_pagamento'] === 'pix';
            $codigo = 'TAP-' . strtoupper(Str::random(8));
            $cobrancaId = 'tap_' . Str::random(14);

            $sess = Esp32SessaoConsumo::create([
                'dispositivo_id' => $disp->id,
                'lote_id' => $disp->lote_id,
                'codigo_sessao' => $codigo,
                'metodo_pagamento' => $dados['metodo_pagamento'],
                'ml_autorizados' => $ml,
                'valor_cobrado' => round(($ml / 100) * (float) $disp->preco_por_100ml, 2),
                'status' => $ehPix ? 'aguardando_pagamento' : 'autorizada',
                'gateway_provedor' => $gateway?->provedor,
                'gateway_cobranca_id' => $cobrancaId,
                'pix_qr_payload' => $ehPix ? "000201BREWOPS{$codigo}" : null,
            ]);

            if (!$ehPix) {
                $disp->valvula_aberta = true;
                $disp->limite_ml_autorizado = $ml;
                $disp->save();
            }

            return $sess;
        });

        return redirect()->route('tap_iot.sessao.status', ['codigoSessao' => $sessao->codigo_sessao]);
    }

    public function statusSessao(string $codigoSessao)
    {
        $sessao = Esp32SessaoConsumo::withoutGlobalScope(TenantScope::class)
            ->where('codigo_sessao', $codigoSessao)
            ->firstOrFail();
        $disp = Esp32Dispositivo::withoutGlobalScope(TenantScope::class)->findOrFail($sessao->dispositivo_id);

        return view('tap_iot.autoatendimento', compact('disp', 'sessao'));
    }

    public function conectar()
    {
        $dispositivos = Schema::hasTable('esp32_dispositivos')
            ? Esp32Dispositivo::orderByDesc('id')->get()
            : collect();

        return view('tap_iot.conectar', compact('dispositivos'));
    }

    public function gerarCodigoPareamento(int $id)
    {
        $disp = Esp32Dispositivo::findOrFail($id);
        $codigo = strtoupper(Str::random(6));
        $disp->codigo_pareamento = $codigo;
        $disp->pareamento_expira_em = now()->addMinutes(15);
        $disp->save();

        return back()->with('flash_sucesso', "Código de pareamento para {$disp->nome}: {$codigo} (válido por 15 min).");
    }

    public function pingStatus(int $id)
    {
        $disp = Esp32Dispositivo::findOrFail($id);
        $online = $disp->ultimo_heartbeat_em && $disp->ultimo_heartbeat_em->gt(now()->subSeconds(30));

        return response()->json([
            'online' => (bool) $online,
            'rssi_wifi' => $disp->rssi_wifi,
            'ip_local' => $disp->ip_local,
            'ultimo_heartbeat' => $disp->ultimo_heartbeat_em?->format('d/m/Y H:i:s'),
        ]);
    }

    public function calibrar(Request $request, int $id)
    {
        $disp = Esp32Dispositivo::findOrFail($id);
        $dados = $request->validate([
            'ml_real_medido' => ['required', 'numeric', 'min:50', 'max:5000'],
            'pulsos_medidos' => ['nullable', 'integer', 'min:1'],
        ]);

        $pulsos = $dados['pulsos_medidos'] ?? null;
        if (!$pulsos) {
            $ultima = Esp32SessaoConsumo::where('dispositivo_id', $disp->id)
                ->where('pulsos_registrados', '>', 0)
                ->orderByDesc('id')
                ->first();
            $pulsos = $ultima ? $ultima->pulsos_registrados : (int) round((float) $disp->pulsos_por_litro / 2);
        }

        $novoFator = round(((int) $pulsos / (float) $dados['ml_real_medido']) * 1000, 2);
        $disp->pulsos_por_litro = max(10.0, $novoFator);
        $disp->save();

        return back()->with('flash_sucesso', "Calibração atualizada para {$disp->pulsos_por_litro} pulsos/litro.");
    }

    public function montagem(Request $request, Esp32FirmwareService $fwService)
    {
        $dispositivos = Schema::hasTable('esp32_dispositivos')
            ? Esp32Dispositivo::orderByDesc('id')->get()
            : collect();

        $selId = (int) $request->query('dispositivo_id', $dispositivos->first()?->id ?? 0);
        $selecionado = $dispositivos->firstWhere('id', $selId) ?? $dispositivos->first();
        $sensores = Esp32FirmwareService::SENSORES;
        $firmwareCodigo = $selecionado ? $fwService->gerarSketch($selecionado, [
            'api_base' => url('/api/iot/v1'),
        ]) : '';

        return view('tap_iot.montagem', compact('dispositivos', 'selecionado', 'sensores', 'firmwareCodigo'));
    }

    public function salvarMontagem(Request $request, int $id, Esp32FirmwareService $fwService)
    {
        $disp = Esp32Dispositivo::findOrFail($id);
        $dados = $request->validate([
            'sensor_modelo' => ['required', 'in:yf_s201,yf_b1,dmfit_3_8'],
            'acionamento' => ['required', 'in:rele_5v,mosfet_irlz44n'],
            'usar_oled' => ['nullable', 'boolean'],
            'usar_rfid' => ['nullable', 'boolean'],
            'pino_sensor' => ['required', 'integer', 'min:1', 'max:39'],
            'pino_valvula' => ['required', 'integer', 'min:1', 'max:39'],
            'modo_cobranca' => ['required', 'in:pix_prepago,cartao_pospago,comanda_rfid'],
            'preco_por_100ml' => ['required', 'numeric', 'min:0'],
        ]);

        $preset = $fwService->presetSensor($dados['sensor_modelo']);
        $disp->hardware_config = [
            'sensor_modelo' => $dados['sensor_modelo'],
            'acionamento' => $dados['acionamento'],
            'usar_oled' => $request->boolean('usar_oled'),
            'usar_rfid' => $request->boolean('usar_rfid'),
            'pino_sensor' => (int) $dados['pino_sensor'],
            'pino_valvula' => (int) $dados['pino_valvula'],
        ];
        $disp->pulsos_por_litro = $preset['pulsos'];
        $disp->modo_cobranca = $dados['modo_cobranca'];
        $disp->preco_por_100ml = (float) $dados['preco_por_100ml'];
        $disp->save();

        return redirect()->route('tap_iot.montagem', ['dispositivo_id' => $disp->id])
            ->with('flash_sucesso', 'Configuração de montagem salva e sincronizada para o ESP32!');
    }

    public function baixarFirmware(Request $request, int $id, Esp32FirmwareService $fwService)
    {
        $disp = Esp32Dispositivo::findOrFail($id);
        $opts = $request->validate([
            'ssid' => ['nullable', 'string', 'max:80'],
            'wifi_pass' => ['nullable', 'string', 'max:80'],
            'device_token' => ['nullable', 'string', 'max:120'],
        ]);

        if ($request->boolean('gerar_novo_token') || empty($opts['device_token'])) {
            $plain = 'iot_' . Str::random(36);
            $disp->token_hash = hash('sha256', $plain);
            $disp->save();
            $opts['device_token'] = $plain;
        }
        $opts['api_base'] = url('/api/iot/v1');

        $sketch = $fwService->gerarSketch($disp, $opts);
        $filename = 'brewops_tap_' . Str::slug($disp->codigo_hardware, '_') . '.ino';

        return response($sketch, 200, [
            'Content-Type' => 'text/plain; charset=utf-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}
