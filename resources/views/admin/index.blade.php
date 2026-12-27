@extends('layouts.painel')
@section('title', 'Plataforma — Super Admin')
@section('content')
<div class="card">
    <h3>Cervejarias Cadastradas ({{ $empresas->count() }})</h3>
    <table>
        <thead><tr><th>ID</th><th>Nome</th><th>CNPJ</th><th>Status</th><th>Fiscal Contador</th></tr></thead>
        <tbody>
        @foreach($empresas as $e)
            <tr>
                <td>{{ $e->id }}</td>
                <td>{{ $e->nome_fantasia ?? $e->razao_social }}</td>
                <td>{{ $e->cpf_cnpj }}</td>
                <td>{{ $e->status ? 'Ativa' : 'Bloqueada' }}</td>
                <td>{{ $e->fiscal_validado_contador ? 'Validado' : 'Pendente' }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>

<div class="grid">
    <div class="card">
        <h3>Planos Comerciais ({{ $planos->count() }})</h3>
        <form method="POST" action="/admin/planos">
            @csrf
            <label>Nome do Plano</label><input type="text" name="nome" required placeholder="Ex.: Eventos">
            <label>Valor Mensal (R$)</label><input type="number" step="0.01" name="valor" required>
            <label>Intervalo (dias)</label><input type="number" name="intervalo_dias" value="30" required>
            <button type="submit">Criar Plano</button>
        </form>
        <table>
            <thead><tr><th>Plano</th><th>Valor</th><th>Dias</th></tr></thead>
            <tbody>
            @foreach($planos as $p)
                <tr><td>{{ $p->nome }}</td><td>R$ {{ number_format($p->valor, 2, ',', '.') }}</td><td>{{ $p->intervalo_dias }}</td></tr>
            @endforeach
            </tbody>
        </table>
    </div>

    <div class="card">
        <h3>Gateways de Pagamento</h3>
        <form method="POST" action="/admin/gateways">
            @csrf
            <label>Provedor</label>
            <select name="provedor">
                <option value="asaas">Asaas</option>
                <option value="mercadopago">Mercado Pago</option>
                <option value="stripe">Stripe</option>
                <option value="pagarme">Pagar.me</option>
            </select>
            <label>Ambiente</label>
            <select name="ambiente"><option value="sandbox">Sandbox</option><option value="producao">Produção</option></select>
            <label>API Key / Access Token</label><input type="text" name="credenciais[api_key]" required>
            <label>Webhook Secret</label><input type="text" name="credenciais[webhook_secret]">
            <input type="hidden" name="ativo" value="1">
            <button type="submit">Salvar Gateway</button>
        </form>
        <table>
            <thead><tr><th>Provedor</th><th>Ambiente</th><th>Ativo</th></tr></thead>
            <tbody>
            @foreach($gateways as $g)
                <tr><td>{{ strtoupper($g->provedor) }}</td><td>{{ $g->ambiente }}</td><td>{{ $g->ativo ? 'Sim' : 'Não' }}</td></tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
