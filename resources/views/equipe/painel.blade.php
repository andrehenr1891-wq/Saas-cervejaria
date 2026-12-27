@extends('layouts.painel')
@section('title', 'Equipe & Perfis')
@section('content')
<div class="grid">
    <div class="card">
        <h3>Novo Membro da Equipe</h3>
        <form method="POST" action="/equipe/painel">
            @csrf
            <label>Nome</label><input type="text" name="nome" required>
            <label>Login</label><input type="text" name="login" required>
            <label>E-mail</label><input type="email" name="email">
            <label>Senha (mín. 8)</label><input type="password" name="senha" minlength="8" required>
            <label>Perfil</label>
            <select name="perfil_nome" required>
                @foreach($perfis as $pf)
                    <option value="{{ $pf->nome }}">{{ ucfirst($pf->nome) }}</option>
                @endforeach
            </select>
            <button type="submit">Adicionar Membro</button>
        </form>
    </div>
    <div class="card">
        <h3>Usuários da Cervejaria ({{ $usuarios->count() }})</h3>
        <table>
            <thead><tr><th>ID</th><th>Nome</th><th>Login</th><th>Perfil/Admin</th><th>Status</th><th>Ações</th></tr></thead>
            <tbody>
            @forelse($usuarios as $u)
                <tr>
                    <td>{{ $u->id }}</td>
                    <td colspan="3">
                        <form method="POST" action="/equipe/painel/{{ $u->id }}" style="display:flex;gap:.3rem;flex-wrap:wrap;align-items:center;">
                            @csrf
                            @method('PUT')
                            <input type="text" name="nome" value="{{ $u->nome }}" required style="width:130px;margin:0;padding:.25rem .45rem;">
                            <input type="email" name="email" value="{{ $u->email }}" placeholder="E-mail" style="width:140px;margin:0;padding:.25rem .45rem;">
                            <select name="perfil_nome" style="width:110px;margin:0;padding:.25rem .45rem;">
                                @foreach($perfis as $pf)
                                    <option value="{{ $pf->nome }}" @selected($u->adm && $pf->nome === 'dono')>{{ ucfirst($pf->nome) }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="btn-secondary">Salvar</button>
                        </form>
                    </td>
                    <td><span class="badge">{{ $u->ativo ? 'Ativo' : 'Inativo' }}</span></td>
                    <td style="display:flex;gap:6px;flex-wrap:wrap">
                        @if((int)(session('user_logged')['id'] ?? 0) !== (int)$u->id)
                            <form method="POST" action="/equipe/painel/{{ $u->id }}/toggle">
                                @csrf
                                <button type="submit" class="btn-secondary">{{ $u->ativo ? 'Desativar' : 'Ativar' }}</button>
                            </form>
                            <form method="POST" action="/equipe/painel/{{ $u->id }}" onsubmit="return confirm('Excluir este membro da equipe?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn-danger">Excluir</button>
                            </form>
                        @else
                            <span style="font-size:.82rem;color:#64748b">Você</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6">Nenhum usuário encontrado.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
