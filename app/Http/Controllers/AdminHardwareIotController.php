<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class AdminHardwareIotController extends Controller
{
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
        ];

        $firmwareCodigo = $this->montarSketch($params);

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
        ]);

        $firmwareCodigo = $this->montarSketch($params);

        if ($request->boolean('baixar')) {
            return response($firmwareCodigo, 200, [
                'Content-Type' => 'text/plain; charset=utf-8',
                'Content-Disposition' => 'attachment; filename="brewops_smart_tap_esp32.ino"',
            ]);
        }

        return view('admin.iot_hardware', compact('params', 'firmwareCodigo'));
    }

    private function montarSketch(array $p): string
    {
        $ssid = addslashes($p['ssid']);
        $pass = addslashes($p['wifi_pass']);
        $api = rtrim(addslashes($p['api_base']), '/');
        $tok = addslashes($p['device_token']);
        $ps = (int) $p['pino_sensor'];
        $pv = (int) $p['pino_valvula'];

        return <<<INO
// BREWOPS Smart Tap — Firmware ESP32 (Sensor Hall + Solenoide 12V + Watchdog)
#include <WiFi.h>
#include <HTTPClient.h>
#include <WiFiClientSecure.h>
#include <ArduinoJson.h>
#include <esp_task_wdt.h>

const char* WIFI_SSID = "{$ssid}";
const char* WIFI_PASS = "{$pass}";
const char* API_BASE = "{$api}";
const char* DEVICE_TOKEN = "{$tok}";

const int FLOW_PIN = {$ps};
const int VALVE_PIN = {$pv};

volatile unsigned long pulsos = 0;
bool valvulaAberta = false;
String sessaoAtual = "";
long limiteMl = 0;
float pulsosPorLitro = 450.0;
unsigned long ultimoPoll = 0;
unsigned long ultimoEnvio = 0;

void IRAM_ATTR contarPulso() {
  pulsos++;
}

void setup() {
  Serial.begin(115200);
  pinMode(FLOW_PIN, INPUT_PULLUP);
  pinMode(VALVE_PIN, OUTPUT);
  digitalWrite(VALVE_PIN, LOW);
  attachInterrupt(digitalPinToInterrupt(FLOW_PIN), contarPulso, FALLING);

  esp_task_wdt_init(15, true);
  esp_task_wdt_add(NULL);

  WiFi.begin(WIFI_SSID, WIFI_PASS);
  while (WiFi.status() != WL_CONNECTED) {
    delay(400);
    esp_task_wdt_reset();
  }
}

void loop() {
  esp_task_wdt_reset();
  unsigned long agora = millis();

  if (agora - ultimoPoll >= 2000) {
    ultimoPoll = agora;
    WiFiClientSecure client;
    client.setInsecure();
    HTTPClient http;
    http.begin(client, String(API_BASE) + "/status");
    http.addHeader("X-Device-Token", DEVICE_TOKEN);
    if (http.GET() == 200) {
      StaticJsonDocument<512> doc;
      if (!deserializeJson(doc, http.getString())) {
        bool auth = doc["autorizado"] | false;
        sessaoAtual = String((const char*)(doc["sessao_codigo"] | ""));
        limiteMl = doc["limite_ml"] | 0;
        pulsosPorLitro = doc["pulsos_por_litro"] | 450.0;
        if (auth && !valvulaAberta) {
          pulsos = 0;
          valvulaAberta = true;
          digitalWrite(VALVE_PIN, HIGH);
        } else if (!auth && valvulaAberta) {
          valvulaAberta = false;
          digitalWrite(VALVE_PIN, LOW);
        }
      }
    }
    http.end();
  }

  if (valvulaAberta && (agora - ultimoEnvio >= 1500)) {
    ultimoEnvio = agora;
    long mlAtual = (long)((pulsos / pulsosPorLitro) * 1000.0);
    bool finalizar = (limiteMl > 0 && mlAtual >= limiteMl);
    if (finalizar) {
      valvulaAberta = false;
      digitalWrite(VALVE_PIN, LOW);
    }

    WiFiClientSecure client;
    client.setInsecure();
    HTTPClient http;
    http.begin(client, String(API_BASE) + "/consumo");
    http.addHeader("Content-Type", "application/json");
    http.addHeader("X-Device-Token", DEVICE_TOKEN);
    String body = "{\"codigo_sessao\":\"" + sessaoAtual + "\",\"pulsos\":" + String(pulsos) + ",\"finalizar\":" + (finalizar ? "true" : "false") + "}";
    http.POST(body);
    http.end();
  }
}
INO;
    }
}
