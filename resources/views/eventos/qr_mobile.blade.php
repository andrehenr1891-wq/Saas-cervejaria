<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>QR {{ $ativo->codigo }}</title>
    <style>
        body { font-family: 'Inter', system-ui, sans-serif; background: #07172E; color: #07172E; margin: 0; padding: 1rem; }
        .box { max-width: 440px; margin: 0 auto; background: #FFFFFF; padding: 1.25rem; border-radius: 12px; box-shadow: 0 12px 30px rgba(0,0,0,.25); }
        select, input, button { width: 100%; padding: .75rem; margin-top: .5rem; box-sizing: border-box; border-radius: 8px; border: 1px solid #DCE3EC; }
        button { background: #08C6D1; color: #07172E; border: 0; font-weight: 800; margin-top: .85rem; cursor: pointer; }
        .btn-cam { background: #07172E; color: #FFFFFF; margin-bottom: .75rem; }
        video { width: 100%; border-radius: 8px; display: none; margin-top: .5rem; background: #000; }
        .ok { background: #dcfce7; color: #166534; padding: .75rem; border-radius: 6px; margin-bottom: .75rem; }
    </style>
</head>
<body>
<div class="box">
    <div style="margin-bottom:.75rem;">@include('components.logo', ['size' => 'sm', 'theme' => 'light'])</div>
    <h2>{{ strtoupper($tipo) }}: {{ $ativo->codigo }}</h2>
    <p>Status atual: <strong>{{ $ativo->status }}</strong></p>

    <button type="button" class="btn-cam" onclick="iniciarScanner()">Escanear Outro QR com a Câmera</button>
    <video id="qr-video" playsinline></video>
    <div id="qr-status" style="font-size:.82rem;color:#475569;margin-bottom:.5rem;"></div>

    @if(session('flash_sucesso'))
        <div class="ok">{{ session('flash_sucesso') }}</div>
    @endif

    <div id="offline-msg" style="display:none;background:#fef3c7;color:#92400e;padding:.75rem;border-radius:6px;margin-bottom:.75rem;"></div>

    <form id="qr-form" method="POST" action="/eventos/qr/{{ $ativo->codigo }}">
        @csrf
        <label>Ação</label>
        <select name="acao" required>
            <option value="saida">Registrar Saída (Entrega)</option>
            <option value="retorno">Registrar Retorno</option>
        </select>
        <label>Pedido de Evento (para saída)</label>
        <select name="pedido_evento_id">
            <option value="">-- Selecione --</option>
            @foreach($pedidos as $p)
                <option value="{{ $p->id }}">{{ $p->codigo_publico }} - {{ $p->cliente_nome }}</option>
            @endforeach
        </select>
        <label>Litros Devolvidos (para retorno)</label>
        <input type="number" step="0.01" min="0" name="litros_devolvidos" value="0">
        <input type="text" name="observacao" placeholder="Observação (opcional)">
        <button type="submit">Confirmar</button>
    </form>
</div>
<script>
async function iniciarScanner() {
    const video = document.getElementById('qr-video');
    const status = document.getElementById('qr-status');
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        status.textContent = 'Câmera indisponível neste navegador.';
        return;
    }
    try {
        const stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
        video.srcObject = stream;
        video.style.display = 'block';
        await video.play();
        if (!('BarcodeDetector' in window)) {
            status.textContent = 'Aponte a câmera para o QR (use navegador com BarcodeDetector ou digite o código na URL).';
            return;
        }
        const detector = new BarcodeDetector({ formats: ['qr_code'] });
        status.textContent = 'Lendo QR Code...';
        const timer = setInterval(async () => {
            try {
                const codes = await detector.detect(video);
                if (codes.length > 0) {
                    clearInterval(timer);
                    stream.getTracks().forEach(t => t.stop());
                    const raw = codes[0].rawValue;
                    const codigo = raw.includes('/eventos/qr/') ? raw.split('/eventos/qr/').pop() : raw;
                    window.location.href = '/eventos/qr/' + encodeURIComponent(codigo);
                }
            } catch (e) {}
        }, 400);
    } catch (err) {
        status.textContent = 'Permissão de câmera negada ou indisponível.';
    }
}

const OFFLINE_KEY = 'brewops_qr_offline_queue';
document.getElementById('qr-form')?.addEventListener('submit', function (e) {
    if (!navigator.onLine) {
        e.preventDefault();
        const fd = new FormData(this);
        const fila = JSON.parse(localStorage.getItem(OFFLINE_KEY) || '[]');
        fila.push({ url: this.action, data: Object.fromEntries(fd.entries()), ts: Date.now() });
        localStorage.setItem(OFFLINE_KEY, JSON.stringify(fila));
        const box = document.getElementById('offline-msg');
        box.style.display = 'block';
        box.textContent = `Sem internet: movimentação salva na fila offline (${fila.length} pendente(s)) e será enviada automaticamente ao reconectar.`;
    }
});

async function sincronizarFilaOffline() {
    const fila = JSON.parse(localStorage.getItem(OFFLINE_KEY) || '[]');
    if (!fila.length || !navigator.onLine) return;
    const restantes = [];
    for (const item of fila) {
        try {
            const body = new URLSearchParams(item.data);
            const resp = await fetch(item.url, { method: 'POST', body, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            if (!resp.ok) restantes.push(item);
        } catch (err) {
            restantes.push(item);
        }
    }
    localStorage.setItem(OFFLINE_KEY, JSON.stringify(restantes));
}
window.addEventListener('online', sincronizarFilaOffline);
sincronizarFilaOffline();
</script>
</body>
</html>
