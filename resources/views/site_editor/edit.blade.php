@extends('layouts.painel')
@section('title', 'Editor do Site da Cervejaria')
@section('content')
<div class="card">
    <form method="POST" action="/site/editor" enctype="multipart/form-data">
        @csrf
        <div class="grid">
            <div><label>Título da Cervejaria</label><input type="text" name="titulo" value="{{ old('titulo', $site->titulo) }}" required></div>
            <div>
                <label>Modelo Visual</label>
                <select name="modelo">
                    @foreach($modelos as $m)
                        <option value="{{ $m }}" @selected($site->modelo === $m)>{{ ucfirst($m) }}</option>
                    @endforeach
                </select>
            </div>
            <div><label>Cor Primária</label><input type="color" name="cor_primaria" value="{{ $site->config['cor_primaria'] ?? '#b45309' }}"></div>
            <div><label>Cor Secundária</label><input type="color" name="cor_secundaria" value="{{ $site->config['cor_secundaria'] ?? '#1e293b' }}"></div>
            <div><label>Logo (PNG/JPG/WEBP)</label><input type="file" name="logo" accept="image/png,image/jpeg,image/webp"></div>
            <div><label>Foto de Capa (PNG/JPG/WEBP)</label><input type="file" name="foto_capa" accept="image/png,image/jpeg,image/webp"></div>
            <div><label>WhatsApp</label><input type="text" name="whatsapp" value="{{ $site->config['whatsapp'] ?? '' }}"></div>
            <div><label>E-mail de Contato</label><input type="email" name="email_contato" value="{{ $site->config['email_contato'] ?? '' }}"></div>
        </div>
        <label>Texto da Página Inicial</label><textarea name="texto_inicio" rows="3">{{ $site->config['texto_inicio'] ?? '' }}</textarea>
        <label>Sobre a Cervejaria</label><textarea name="texto_sobre" rows="3">{{ $site->config['texto_sobre'] ?? '' }}</textarea>
        <label>Eventos e Chopeiras</label><textarea name="texto_eventos" rows="3">{{ $site->config['texto_eventos'] ?? '' }}</textarea>
        <label>Pontos de Venda</label><textarea name="pontos_venda" rows="2">{{ $site->config['pontos_venda'] ?? '' }}</textarea>
        <div class="grid">
            <div><label>SEO — Título</label><input type="text" name="seo_titulo" value="{{ $site->config['seo_titulo'] ?? '' }}"></div>
            <div><label>SEO — Descrição</label><input type="text" name="seo_descricao" value="{{ $site->config['seo_descricao'] ?? '' }}"></div>
        </div>
        <button type="submit">Salvar Alterações</button>
    </form>
</div>
@endsection
