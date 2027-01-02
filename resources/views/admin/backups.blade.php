@extends('layouts.painel')
@section('title', 'Backups Globais da Plataforma')
@section('content')
<div class="grid">
    <div class="card">
        <h3>Backup Global da Plataforma (Super Admin)</h3>
        <p class="muted">Exporta planos, cupons, leads, campanhas, solicitações, chat e todas as cervejarias com seus dados operacionais.</p>
        <form method="POST" action="/admin/backups/exportar-plataforma">
            @csrf
            <button type="submit">Gerar &amp; Baixar Backup Global</button>
        </form>
    </div>

    <div class="card">
        <h3>Backup Individual por Cervejaria</h3>
        <form method="POST" action="/admin/backups/exportar-tenant">
            @csrf
            <label>Selecionar Cervejaria</label>
            <select name="empresa_id" required>
                @foreach($empresas as $emp)
                    <option value="{{ $emp->id }}">{{ $emp->nome_fantasia ?: $emp->razao_social }} (#{{ $emp->id }})</option>
                @endforeach
            </select>
            <button type="submit" class="btn-secondary">Exportar Cervejaria</button>
        </form>
    </div>

    <div class="card">
        <h3>Importar Backup Global da Plataforma</h3>
        <form method="POST" action="/admin/backups/importar-plataforma" enctype="multipart/form-data">
            @csrf
            <label>Arquivo Global (.json ou .json.gz)</label>
            <input type="file" name="arquivo" accept=".json,.gz" required>
            <div style="display:flex;gap:.5rem;flex-wrap:wrap;">
                <button type="submit" name="acao" value="preview" class="btn-secondary">Pré-visualizar</button>
                <button type="submit" name="acao" value="importar" onclick="return confirm('Confirma restaurar o backup global? Um snapshot pré-restauração será criado.');">Importar Backup Global</button>
            </div>
        </form>
    </div>
</div>

@if(!empty($preview))
<div class="card" style="border-left:4px solid var(--bo-amber);">
    <h3>Pré-visualização Global Validada</h3>
    <p class="muted">Total de registros: <strong>{{ $preview['total_registros'] }}</strong></p>
</div>
@endif

<div class="card">
    <h3>Histórico de Backups &amp; Snapshots ({{ $backups->count() }})</h3>
    <table>
        <thead><tr><th>ID</th><th>Data</th><th>Escopo</th><th>Empresa</th><th>Origem</th><th>Tamanho</th><th>Ações</th></tr></thead>
        <tbody>
        @forelse($backups as $b)
            <tr>
                <td>#{{ $b->id }}</td>
                <td>{{ $b->created_at?->format('d/m/Y H:i') }}</td>
                <td><span class="badge">{{ $b->escopo }}</span></td>
                <td>{{ $b->empresa_id ? '#' . $b->empresa_id : 'Plataforma' }}</td>
                <td>{{ $b->origem }}</td>
                <td>{{ number_format($b->tamanho_bytes / 1024, 1, ',', '.') }} KB</td>
                <td style="display:flex;gap:.4rem;flex-wrap:wrap;">
                    <a href="/admin/backups/{{ $b->id }}/baixar" class="btn-secondary" style="text-decoration:none;">Baixar</a>
                    <form method="POST" action="/admin/backups/{{ $b->id }}/restaurar" onsubmit="return confirm('Restaurar este snapshot?');">
                        @csrf
                        <button type="submit" class="btn-secondary">Restaurar</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="7">Nenhum backup registrado ainda.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection