<?php

namespace App\Services;

use App\Models\Esp32Dispositivo;

class Esp32FirmwareService
{
    public const SENSORES = [
        'yf_s201' => ['nome' => 'YF-S201 (Rosca 1/2")', 'pulsos' => 450.0, 'obs' => 'Alimentar 5V e usar divisor 10kΩ+20kΩ no sinal para 3.3V'],
        'yf_b1' => ['nome' => 'YF-B1 (Latão/Inox 1/2")', 'pulsos' => 588.0, 'obs' => 'Alta precisão para chope; usar divisor 10kΩ+20kΩ no sinal'],
        'dmfit_3_8' => ['nome' => 'Sensor Engate Rápido 3/8"', 'pulsos' => 400.0, 'obs' => 'Ideal para mangueira DMfit 3/8" de chopeira'],
    ];

    public function presetSensor(string $modelo): array
    {
        return self::SENSORES[$modelo] ?? self::SENSORES['yf_s201'];
    }

    public function gerarSketch(?Esp32Dispositivo $disp, array $opts): string
    {
        $hw = $disp?->hardware_config ?? [];
        $ssid = addslashes((string) ($opts['ssid'] ?? 'REDE_CERVEJARIA'));
        $pass = addslashes((string) ($opts['wifi_pass'] ?? 'SENHA_WIFI'));
        $api = rtrim(addslashes((string) ($opts['api_base'] ?? url('/api/iot/v1'))), '/');
        $tok = addslashes((string) ($opts['device_token'] ?? 'COLE_SEU_X_DEVICE_TOKEN_AQUI'));
        $codigoHw = addslashes((string) ($disp?->codigo_hardware ?? ($opts['codigo_hardware'] ?? 'ESP32-TAP-01')));

        $pinoSensor = (int) ($opts['pino_sensor'] ?? ($hw['pino_sensor'] ?? 27));
        $pinoValvula = (int) ($opts['pino_valvula'] ?? ($hw['pino_valvula'] ?? 26));
        $pinoBtn = (int) ($opts['pino_botao_config'] ?? ($hw['pino_botao_config'] ?? 0));
        $usarOled = !empty($opts['usar_oled'] ?? ($hw['usar_oled'] ?? false)) ? 1 : 0;
        $usarRfid = !empty($opts['usar_rfid'] ?? ($hw['usar_rfid'] ?? false)) ? 1 : 0;
        $pulsosDefault = (float) ($disp?->pulsos_por_litro ?? $this->presetSensor((string) ($hw['sensor_modelo'] ?? 'yf_s201'))['pulsos']);

        return <<<INO
// LughBier Smart Tap — Firmware ESP32 Personalizado (Wi-Fi Plug & Play + Web Serial + Sync)
#define USAR_OLED {$usarOled}
#define USAR_RFID {$usarRfid}

#include <WiFi.h>
#include <WebServer.h>
#include <DNSServer.h>
#include <Preferences.h>
#include <HTTPClient.h>
#include <WiFiClientSecure.h>
#include <ArduinoJson.h>
#include <esp_task_wdt.h>
#if USAR_OLED
#include <Wire.h>
#include <Adafruit_SSD1306.h>
#endif
#if USAR_RFID
#include <SPI.h>
#include <MFRC522.h>
#endif

const char* DEFAULT_SSID = "{$ssid}";
const char* DEFAULT_PASS = "{$pass}";
const char* API_BASE = "{$api}";
const char* DEFAULT_TOKEN = "{$tok}";
const char* CODIGO_HARDWARE = "{$codigoHw}";

const int FLOW_PIN = {$pinoSensor};
const int VALVE_PIN = {$pinoValvula};
const int CONFIG_BTN = {$pinoBtn};

Preferences prefs;
WebServer server(80);
DNSServer dns;
bool modoPortal = false;
String wifiSsid, wifiPass, wifiBackupSsid, wifiBackupPass, deviceToken;

volatile unsigned long pulsos = 0;
bool valvulaAberta = false;
String sessaoAtual = "";
long limiteMl = 0;
float pulsosPorLitro = {$pulsosDefault};
unsigned long ultimoPoll = 0;
unsigned long ultimoEnvio = 0;

void IRAM_ATTR contarPulso() {
  pulsos++;
}

void iniciarPortalCaptivo() {
  modoPortal = true;
  WiFi.mode(WIFI_AP);
  WiFi.softAP("LUGHBIER-TAP-SETUP");
  dns.start(53, "*", WiFi.softAPIP());
  server.on("/", []() {
    String html = "<html><body style='font-family:sans-serif;padding:20px'><h2>LughBier Wi-Fi &amp; Pareamento</h2>"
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

void processarSerialUsb() {
  if (!Serial.available()) return;
  String line = Serial.readStringUntil('\n');
  line.trim();
  if (!line.startsWith("{")) return;
  StaticJsonDocument<512> doc;
  if (deserializeJson(doc, line)) return;
  prefs.begin("brewops", false);
  if (doc.containsKey("ssid")) prefs.putString("ssid", (const char*)doc["ssid"]);
  if (doc.containsKey("wifi_pass")) prefs.putString("pass", (const char*)doc["wifi_pass"]);
  if (doc.containsKey("device_token")) prefs.putString("token", (const char*)doc["device_token"]);
  prefs.end();
  Serial.println("{\"ok\":true,\"msg\":\"Config salva na NVS. Reiniciando...\"}");
  delay(800);
  ESP.restart();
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
    processarSerialUsb();
    delay(400);
    esp_task_wdt_reset();
  }
  if (WiFi.status() != WL_CONNECTED && wifiBackupSsid.length() > 0) {
    WiFi.begin(wifiBackupSsid.c_str(), wifiBackupPass.c_str());
    unsigned long t1 = millis();
    while (WiFi.status() != WL_CONNECTED && millis() - t1 < 12000) {
      processarSerialUsb();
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
  processarSerialUsb();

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
      StaticJsonDocument<768> doc;
      if (!deserializeJson(doc, http.getString())) {
        bool auth = doc["autorizado"] | false;
        sessaoAtual = String((const char*)(doc["sessao_codigo"] | ""));
        limiteMl = doc["limite_ml"] | 0;
        pulsosPorLitro = doc["pulsos_por_litro"] | pulsosPorLitro;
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

    public function gerarManifestoWebSerial(Esp32Dispositivo $disp, array $opts): array
    {
        return [
            'codigo_hardware' => $disp->codigo_hardware,
            'ssid' => (string) ($opts['ssid'] ?? ''),
            'wifi_pass' => (string) ($opts['wifi_pass'] ?? ''),
            'api_base' => url('/api/iot/v1'),
            'codigo_pareamento' => $disp->codigo_pareamento,
        ];
    }
}
