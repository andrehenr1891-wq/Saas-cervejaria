<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Editor do Site — {{ $site->titulo }}</title>
    <style>
        body { font-family: system-ui, sans-serif; background: #f8fafc; margin: 0; padding: 1.5rem; color: #0f172a; }
        .wrap { max-width: 820px; margin: 0 auto; background: #fff; padding: 2rem; border-radius: 10px; box-shadow: 0 2px 12px rgba(0,0,0,.06); }
        label { display: block; font-weight: 600; margin-top: 1rem; font-size: .9rem; }
        input[type=text], input[type=email], input[type=color], select, textarea { width: 100%; padding: .6rem; margin-top: .35rem; border: 1px solid #cbd5e1; border-radius: 6px; box-sizing: border-box; }
        .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
        button { margin-top: 1.5rem; padding: .8rem 1.5rem; background: #b45309; color: #fff; border: 0; border-radius: 6px; font-weight: 700; cursor: pointer; }
        .ok { background: #dcfce7; color: #166534; padding: .75rem; border-radius: 6px; margin-bottom: 1rem; }
    </style>
</head>
<body>
<div class="wrap">
    <h1>Editor do Site da Cervejaria</h1>
    @if(session('flash_sucesso'))
        <div class="ok">{{ session('flash_sucesso') }}</div>
    @endif
    <form method="POST" action="{{ route('site.editor.update') }}" enctype="multipart/form-data">
        @csrf
        <div class="grid">
            <div>
                <label>Título da Cervejaria</label>
                <input type="text" name="titulo" value="{{ old('titulo', $site->titulo) }}" required>
            </div>
            <div>
                <label>Modelo Visual</label>
                <select name="modelo">
                    @foreach($modelos as $m)
                        <option value="{{ $m }}" @selected($site->modelo === $m)>{{ ucfirst($m) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label>Cor Primária</label>
                <input type="color" name="cor_primaria" value="{{ $site->config['cor_primaria'] ?? '#b45309' }}">
            </div>
            <div>
                <label>Cor Secundária</label>
                <input type="color" name="cor_secundaria" value="{{ $site->config['cor_secundaria'] ?? '#1e293b' }}">
            </div>
            <div>
                <label>Logo (PNG/JPG/WEBP)</label>
                <input type="file" name="logo" accept="image/png,image/jpeg,image/webp">
            </div>
            <div>
                <label>Foto de Capa (PNG/JPG/WEBP)</label>
                <input type="file" name="foto_capa" accept="image/png,image/jpeg,image/webp">
            </div>
            <div>
                <label>WhatsApp</label>
                <input type="text" name="whatsapp" value="{{ $site->config['whatsapp'] ?? '' }}">
            </div>
            <div>
                <label>E-mail de Contato</label>
                <input type="email" name="email_contato" value="{{ $site->config['email_contato'] ?? '' }}">
            </div>
        </div>
        <label>Texto da Página Inicial</label>
        <textarea name="texto_inicio" rows="3">{{ $site->config['texto_inicio'] ?? '' }}</textarea>
        <label>Sobre a Cervejaria</label>
        <textarea name="texto_sobre" rows="4">{{ $site->config['texto_sobre'] ?? '' }}</textarea>
        <label>Eventos e Chopeiras</label>
        <textarea name="texto_eventos" rows="3">{{ $site->config['texto_eventos'] ?? '' }}</textarea>
        <label>Pontos de Venda</label>
        <textarea name="pontos_venda" rows="3">{{ $site->config['pontos_venda'] ?? '' }}</textarea>
        <div class="grid">
            <div>
                <label>SEO — Título</label>
                <input type="text" name="seo_titulo" value="{{ $site->config['seo_titulo'] ?? '' }}">
            </div>
            <div>
                <label>SEO — Descrição</label>
                <input type="text" name="seo_descricao" value="{{ $site->config['seo_descricao'] ?? '' }}">
            </div>
        </div>
        <button type="submit">Salvar Alterações</button>
    </form>
</div>
</body>
</html>
