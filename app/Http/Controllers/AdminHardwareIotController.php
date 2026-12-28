<?php

namespace App\Http\Controllers;

use App\Services\Esp32FirmwareService;
use Illuminate\Http\Request;

class AdminHardwareIotController extends Controller
{
    public function __construct(private readonly Esp32FirmwareService $firmwareService)
    {
    }

    private function assertSuperAdmin(): void
    {
        if (empty(session('user_logged')['super'])) {
            abort(403, 'Acesso exclusivo do Super Admin.');
        }
    }

    public function index()
    {
        $this->assertSuperAdmin();

        $params = [
            'ssid' => 'REDE_CERVEJARIA',
            'wifi_pass' => 'SENHA_WIFI',
            'api_base' => url('/api/iot/v1'),
            'device_token' => 'COLE_SEU_X_DEVICE_TOKEN_AQUI',
            'pino_sensor' => 27,
            'pino_valvula' => 26,
            'usar_oled' => false,
            'usar_rfid' => false,
        ];

        $firmwareCodigo = $this->firmwareService->gerarSketch(null, $params);

        return view('admin.iot_hardware', compact('params', 'firmwareCodigo'));
    }

    public function gerarFirmware(Request $request)
    {
        $this->assertSuperAdmin();

        $params = $request->validate([
            'ssid' => ['required', 'string', 'max:80'],
            'wifi_pass' => ['required', 'string', 'max:80'],
            'api_base' => ['required', 'url', 'max:255'],
            'device_token' => ['required', 'string', 'max:120'],
            'pino_sensor' => ['required', 'integer', 'min:1', 'max:39'],
            'pino_valvula' => ['required', 'integer', 'min:1', 'max:39'],
            'usar_oled' => ['nullable', 'boolean'],
            'usar_rfid' => ['nullable', 'boolean'],
        ]);

        $firmwareCodigo = $this->firmwareService->gerarSketch(null, $params);

        if ($request->boolean('baixar')) {
            return response($firmwareCodigo, 200, [
                'Content-Type' => 'text/plain; charset=utf-8',
                'Content-Disposition' => 'attachment; filename="brewops_smart_tap_esp32.ino"',
            ]);
        }

        return view('admin.iot_hardware', compact('params', 'firmwareCodigo'));
    }
}
