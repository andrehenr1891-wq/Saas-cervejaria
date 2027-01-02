@extends('layouts.painel')
@section('title', 'Backup & Restauração da Cervejaria')
@section('content')
<div class="grid">
    <div class="card">
        <h3>Exportar Backup Completo</h3>
        <p class="muted">Gere e baixe um pacote JSON assinado (SHA-256) com todos os clientes, produtos, fichas técnicas, OPs, lotes, barris, chopeiras, eventos, financeiro, site, Taplist e ESP32 da sua cervejaria.</p>
        <form method="POST" action="/backup/exportar">
            @csrf
            <button type="submit">Gerar &amp; Baixar Backup Agora</button>
        </form>
    </div>

    <div class="card">
        <h3>Importar / Restaurar Backup</h3>
        <p class="muted">Antes de aplicar qualquer restauração, um snapshot de segurança automático é salvo para evitar perda de dados.</p>
        <form method="POST" action="/backup/importar" enctype="multipart/form-data">
            @csrf
            <label>Arquivo de Backup (.json ou .json.gz)</label>
            <input type="file" name="arquivo" accept=".json,.gz" required>
            <label>Modo de Importação</label>
            <select name="modo">
                <option value="mesclar">Mesclar (adiciona registros ausentes sem apagar os atuais)</option>
                <option value="restaurar">Restaurar Completo (substitui os dados atuais pelos do backup)</option>
            </select>
            <div style="display:flex;gap:.5rem;flex-wrap:wrap;">
                <button type="submit" name="acao" value="preview" class="btn-secondary">Pré-visualizar (Dry-Run)</button>
                <button type="submit" name="acao" value="importar" onclick="return confirm('Confirma importar este backup? Um snapshot de segurança será gerado antes.');">Importar &amp; Restaurar</button>
            </div>
        </form>
    </div>
</div>

@if(!empty($preview))
<div class="card" style="border-left:4px solid var(--bo-amber);">
    <h3>Pré-visualização do Arquivo Validado (SHA-256 OK)</h3>
    <p class="muted">Gerado em: {{ $preview['manifesto']['gerado_em'] ?? '-' }} · Total de registros: <strong>{{ $preview['total_registros'] }}</strong></p>
    <div style="display:flex;flex-wrap:wrap;gap:.5rem;">
        @foreach($preview['contagens'] as $tab => $qtd)
            @if($qtd > 0)
                <span class="badge">{{ $tab }}: {{ $qtd }}</span>
            @endif
        @endforeach
    </div>
</div>
@endif

<div class="card">
    <h3>Histórico de Backups &amp; Snapshots ({{ $backups->count() }})</h3>
    <table>
        <thead><tr><th>ID</th><th>Data</th><th>Origem</th><th>Tamanho</th><th>Checksum SHA-256</th><th>Ações</th></tr></thead>
        <tbody>
        @forelse($backups as $b)
            <tr>
                <td>#{{ $b->id }}</td>
                <td>{{ $b->created_at?->format('d/m/Y H:i') }}</td>
                <td><span class="badge {{ $b->origem === 'pre_restauracao' ? 'badge-amber' : '' }}">{{ $b->origem }}</span></td>
                <td>{{ number_format($b->tamanho_bytes / 1024, 1, ',', '.') }} KB</td>
                <td><code style="font-size:.75rem;">{{ substr($b->checksum_sha256, 0, 16) }}...</code></td>
                <td style="display:flex;gap:.4rem;flex-wrap:wrap;">
                    <a href="/backup/{{ $b->id }}/baixar" class="btn-secondary" style="text-decoration:none;">Baixar</a>
                    <form method="POST" action="/backup/{{ $b->id }}/restaurar" onsubmit="return confirm('Restaurar este snapshot?');">
                        @csrf
                        <button type="submit" class="btn-secondary">Restaurar Snapshot</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="6">Nenhum backup gerado ainda.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection