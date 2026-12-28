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
// BREWOPS Smart Tap — Firmware ESP32 Plug & Play (Captive Portal Wi-Fi + NVS + Pareamento + Watchdog)
#include <WiFi.h>
#include <WebServer.h>
#include <DNSServer.h>
#include <Preferences.h>
#include <HTTPClient.h>
#include <WiFiClientSecure.h>
#include <ArduinoJson.h>
#include <esp_task_wdt.h>

const char* DEFAULT_SSID = "{$ssid}";
const char* DEFAULT_PASS = "{$pass}";
const char* API_BASE = "{$api}";
const char* DEFAULT_TOKEN = "{$tok}";
const char* CODIGO_HARDWARE = "ESP32-TAP-01";

const int FLOW_PIN = {$ps};
const int VALVE_PIN = {$pv};
const int CONFIG_BTN = 0;

Preferences prefs;
WebServer server(80);
DNSServer dns;
bool modoPortal = false;
String wifiSsid, wifiPass, wifiBackupSsid, wifiBackupPass, deviceToken;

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

void iniciarPortalCaptivo() {
  modoPortal = true;
  WiFi.mode(WIFI_AP);
  WiFi.softAP("BREWOPS-TAP-SETUP");
  dns.start(53, "*", WiFi.softAPIP());
  server.on("/", []() {
    String html = "<html><body style='font-family:sans-serif;padding:20px'><h2>BREWOPS Wi-Fi &amp; Pareamento</h2>"
      "<form method='POST' action='/salvar'>"
      "Wi-Fi Principal:<br><input name='ssid' required><br>"
      "Senha Wi-Fi:<br><input name='pass' type='password'><br>"
      "Wi-Fi Backup (Evento 4G):<br><input name='bssid'><br>"
      "Senha Backup:<br><input name='bpass' type='password'><br>"
      "Codigo Pareamento (6 digitos):<br><input name='cod' required><br><br>"
      "<button type='submit'>Conectar e Parear</button></form></body></html>";
    server.send(200, "text/html", html);
  });
  server.on("/salvar", HTTP_POST, []() {
    prefs.begin("brewops", false);
    prefs.putString("ssid", server.arg("ssid"));
    prefs.putString("pass", server.arg("pass"));
    prefs.putString("bssid", server.arg("bssid"));
    prefs.putString("bpass", server.arg("bpass"));
    String cod = server.arg("cod");
    prefs.end();

    WiFi.begin(server.arg("ssid").c_str(), server.arg("pass").c_str());
    unsigned long t0 = millis();
    while (WiFi.status() != WL_CONNECTED && millis() - t0 < 15000) { delay(300); }
    if (WiFi.status() == WL_CONNECTED && cod.length() > 0) {
      WiFiClientSecure client; client.setInsecure();
      HTTPClient http;
      http.begin(client, String(API_BASE) + "/parear");
      http.addHeader("Content-Type", "application/json");
      int code = http.POST("{\"codigo_hardware\":\"" + String(CODIGO_HARDWARE) + "\",\"codigo_pareamento\":\"" + cod + "\"}");
      if (code == 200) {
        StaticJsonDocument<512> d;
        if (!deserializeJson(d, http.getString())) {
          prefs.begin("brewops", false);
          prefs.putString("token", String((const char*)(d["device_token"] | "")));
          prefs.end();
        }
      }
      http.end();
    }
    server.send(200, "text/html", "<h3>Configurado! Reiniciando...</h3>");
    delay(1500);
    ESP.restart();
  });
  server.begin();
}

void setup() {
  Serial.begin(115200);
  pinMode(FLOW_PIN, INPUT_PULLUP);
  pinMode(VALVE_PIN, OUTPUT);
  pinMode(CONFIG_BTN, INPUT_PULLUP);
  digitalWrite(VALVE_PIN, LOW);
  attachInterrupt(digitalPinToInterrupt(FLOW_PIN), contarPulso, FALLING);

  esp_task_wdt_init(15, true);
  esp_task_wdt_add(NULL);

  prefs.begin("brewops", true);
  wifiSsid = prefs.getString("ssid", DEFAULT_SSID);
  wifiPass = prefs.getString("pass", DEFAULT_PASS);
  wifiBackupSsid = prefs.getString("bssid", "");
  wifiBackupPass = prefs.getString("bpass", "");
  deviceToken = prefs.getString("token", DEFAULT_TOKEN);
  prefs.end();

  WiFi.begin(wifiSsid.c_str(), wifiPass.c_str());
  unsigned long t0 = millis();
  while (WiFi.status() != WL_CONNECTED && millis() - t0 < 15000) {
    delay(400);
    esp_task_wdt_reset();
  }
  if (WiFi.status() != WL_CONNECTED && wifiBackupSsid.length() > 0) {
    WiFi.begin(wifiBackupSsid.c_str(), wifiBackupPass.c_str());
    unsigned long t1 = millis();
    while (WiFi.status() != WL_CONNECTED && millis() - t1 < 12000) {
      delay(400);
      esp_task_wdt_reset();
    }
  }
  if (WiFi.status() != WL_CONNECTED) {
    iniciarPortalCaptivo();
  }
}

void loop() {
  esp_task_wdt_reset();
  if (digitalRead(CONFIG_BTN) == LOW) {
    delay(3000);
    if (digitalRead(CONFIG_BTN) == LOW && !modoPortal) { iniciarPortalCaptivo(); }
  }
  if (modoPortal) {
    dns.processNextRequest();
    server.handleClient();
    return;
  }

  unsigned long agora = millis();
  if (agora - ultimoPoll >= 2000) {
    ultimoPoll = agora;
    WiFiClientSecure client;
    client.setInsecure();
    HTTPClient http;
    String url = String(API_BASE) + "/status?rssi=" + String(WiFi.RSSI()) + "&ip=" + WiFi.localIP().toString();
    http.begin(client, url);
    http.addHeader("X-Device-Token", deviceToken);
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
    http.addHeader("X-Device-Token", deviceToken);
    String body = "{\"codigo_sessao\":\"" + sessaoAtual + "\",\"pulsos\":" + String(pulsos) + ",\"finalizar\":" + (finalizar ? "true" : "false") + "}";
    http.POST(body);
    http.end();
  }
}
INO;
    }
}
