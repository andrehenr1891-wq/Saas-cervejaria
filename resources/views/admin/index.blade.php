@extends('layouts.painel')
@section('title', 'Plataforma — Super Admin')
@section('content')
<div class="card" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.75rem;margin-bottom:1rem;border-left:4px solid #08C6D1;">
    <div>
        <strong>Manutenção do Banco de Dados (Produção)</strong>
        <div class="muted">Sempre que novos módulos forem publicados, clique ao lado para aplicar as migrações pendentes no banco.</div>
    </div>
    <form method="POST" action="/admin/migrar" style="margin:0;">
        @csrf
        <button type="submit">Atualizar Banco (Migrações)</button>
    </form>
</div>
<div class="grid">
    <div class="card"><div>MRR (Assinaturas Ativas)</div><h2 style="color:#15803d;">R$ {{ number_format($mrr ?? 0, 2, ',', '.') }}</h2></div>
    <div class="card"><div>Inadimplentes / Churn</div><h2 style="color:#dc2626;">{{ $inadimplentes ?? 0 }} / {{ $churn ?? 0 }}%</h2></div>
    <div class="card"><div>Cervejarias Ativas</div><h2 style="color:#b45309;">{{ $ativas ?? 0 }}</h2></div>
    <div class="card"><div>Cervejarias Bloqueadas</div><h2 style="color:#dc2626;">{{ $bloqueadas ?? 0 }}</h2></div>
    <div class="card"><canvas id="chartAdmin" height="110"></canvas></div>
</div>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById('chartAdmin'), {
    type: 'doughnut',
    data: { labels: ['Ativas', 'Bloqueadas'], datasets: [{ data: [{{ $ativas ?? 0 }}, {{ $bloqueadas ?? 0 }}], backgroundColor: ['#16a34a', '#dc2626'] }] },
    options: { responsive: true }
});
</script>
<div class="card">
    <h3>Contato WhatsApp da Landing Page</h3>
    <form method="POST" action="/admin/configuracoes/whatsapp" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:.75rem;align-items:end;">
        @csrf
        <div>
            <label>Número WhatsApp (somente dígitos com DDI)</label>
            <input type="text" name="whatsapp_numero" value="{{ $whatsappConfig['numero'] ?? '5531996373847' }}" required style="margin:0;">
        </div>
        <div>
            <label>Texto de Exibição (Rodapé)</label>
            <input type="text" name="whatsapp_exibicao" value="{{ $whatsappConfig['exibicao'] ?? '(31) 99637-3847' }}" style="margin:0;">
        </div>
        <div>
            <label>Mensagem Automática</label>
            <input type="text" name="whatsapp_mensagem" value="{{ $whatsappConfig['mensagem'] ?? '' }}" style="margin:0;">
        </div>
        <div>
            <label style="display:flex;align-items:center;gap:.45rem;margin-bottom:.4rem;">
                <input type="hidden" name="whatsapp_ativo" value="0">
                <input type="checkbox" name="whatsapp_ativo" value="1" @checked($whatsappConfig['ativo'] ?? true) style="width:auto;margin:0;">
                Exibir botão e ícone do WhatsApp
            </label>
            <button type="submit" style="width:100%;">Salvar WhatsApp</button>
        </div>
    </form>
</div>
<div class="grid">
    <div class="card">
        <h3>Cadastrar Nova Cervejaria (Fluxo Completo)</h3>
        <form method="POST" action="/admin/cervejarias">
            @csrf
            <label>Razão Social</label><input type="text" name="razao_social" required>
            <label>Nome Fantasia</label><input type="text" name="nome_fantasia">
            <label>CNPJ</label><input type="text" name="cpf_cnpj" required>
            <label>E-mail da Cervejaria</label><input type="email" name="email" required>
            <label>Nome do Dono</label><input type="text" name="dono_nome" required>
            <label>Login do Dono</label><input type="text" name="dono_login" required>
            <label>Senha do Dono (mín. 8)</label><input type="password" name="dono_senha" minlength="8" required>
            <label>Plano Inicial</label>
            <select name="plano_slug">
                <option value="basico-gratuito">Básico Gratuito</option>
                <option value="eventos">Eventos</option>
                <option value="completo">Completo</option>
                <option value="enterprise-iot">Enterprise IoT (software + suporte de montagem; sem equipamentos físicos)</option>
            </select>
            <button type="submit">Criar Cervejaria</button>
        </form>
    </div>

    <div class="card">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.5rem;">
            <h3 style="margin:0;">Cervejarias Cadastradas ({{ $empresas->total() }})</h3>
            <form method="GET" action="/admin" style="display:flex;gap:.4rem;">
                <input type="text" name="q" value="{{ $q ?? '' }}" placeholder="Buscar nome ou CNPJ..." style="margin:0;width:190px;">
                <button type="submit">Buscar</button>
            </form>
        </div>
        <table>
            <thead><tr><th>ID</th><th>Nome</th><th>CNPJ</th><th>Status</th><th>Fiscal</th><th>Ações</th></tr></thead>
            <tbody>
            @foreach($empresas as $e)
                <tr>
                    <td>{{ $e->id }}</td>
                    <td>
                        <form method="POST" action="/admin/cervejarias/{{ $e->id }}" style="display:flex;gap:.3rem;flex-wrap:wrap;align-items:center;">
                            @csrf
                            @method('PUT')
                            <input type="text" name="nome_fantasia" value="{{ $e->nome_fantasia ?? $e->razao_social }}" required style="width:140px;margin:0;padding:.25rem .45rem;">
                            <input type="email" name="email" value="{{ $e->email }}" placeholder="E-mail" style="width:150px;margin:0;padding:.25rem .45rem;">
                            <button type="submit" class="btn-secondary">Salvar</button>
                        </form>
                    </td>
                    <td>{{ $e->cpf_cnpj }}</td>
                    <td>{{ $e->status ? 'Ativa' : 'Bloqueada' }}</td>
                    <td>{{ $e->fiscal_validado_contador ? 'Validado' : 'Pendente' }}</td>
                    <td style="display:flex;gap:.35rem;flex-wrap:wrap;">
                        <form method="POST" action="/admin/cervejarias/{{ $e->id }}/toggle-status" style="display:inline;">
                            @csrf
                            <button type="submit" class="btn-secondary">{{ $e->status ? 'Bloquear' : 'Ativar' }}</button>
                        </form>
                        <form method="POST" action="/admin/cervejarias/{{ $e->id }}/validar-fiscal" style="display:inline;">
                            @csrf
                            <button type="submit" class="btn-secondary">{{ $e->fiscal_validado_contador ? 'Revogar Fiscal' : 'Validar Fiscal' }}</button>
                        </form>
                        <form method="POST" action="/admin/impersonar/{{ $e->id }}" style="display:inline;">
                            @csrf
                            <button type="submit" class="btn-secondary">Impersonar</button>
                        </form>
                        @if((int)(session('user_logged')['empresa'] ?? 0) !== (int)$e->id)
                        <form method="POST" action="/admin/cervejarias/{{ $e->id }}" onsubmit="return confirm('Excluir esta cervejaria e todos os seus dados?');" style="display:inline;">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn-danger">Excluir</button>
                        </form>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
        <div style="margin-top:.75rem;">{{ $empresas->links() }}</div>
    </div>
</div>

<div class="grid">
    <div class="card">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.5rem;margin-bottom:.75rem;">
            <h3 style="margin:0;">Planos Comerciais ({{ $planos->count() }})</h3>
            <form method="POST" action="/admin/planos/seed-padrao" style="margin:0;">
                @csrf
                <button type="submit" class="btn-secondary">Gerar 4 Planos Padrão</button>
            </form>
        </div>
        <form method="POST" action="/admin/planos">
            @csrf
            <label>Nome do Plano</label><input type="text" name="nome" required placeholder="Ex.: Básico, Eventos, Completo">
            <div class="grid">
                <div><label>Valor Mensal (R$)</label><input type="number" step="0.01" name="valor" required></div>
                <div><label>Intervalo (dias)</label><input type="number" name="intervalo_dias" value="30" required></div>
                <div>
                    <label>Modo de Liberação</label>
                    <select name="modo_liberacao">
                        <option value="automatico_pagamento">Automático após Pagamento</option>
                        <option value="aprovacao_admin">Aprovação Manual do Super Admin</option>
                    </select>
                </div>
            </div>
            <div class="grid">
                <div><label>Desc. 3 meses (%)</label><input type="number" step="0.01" min="0" max="95" name="desconto_3m" value="0"></div>
                <div><label>Desc. 6 meses (%)</label><input type="number" step="0.01" min="0" max="95" name="desconto_6m" value="0"></div>
                <div><label>Desc. 12 meses (%)</label><input type="number" step="0.01" min="0" max="95" name="desconto_12m" value="0"></div>
                <div style="display:flex;align-items:center;padding-top:1.2rem;">
                    <label style="display:flex;align-items:center;gap:.4rem;font-weight:500;">
                        <input type="checkbox" name="permite_recorrencia" value="1" checked style="width:auto;margin:0;">
                        Permitir Renovação Recorrente
                    </label>
                </div>
            </div>
            <label>Descrição</label><input type="text" name="descricao" placeholder="Resumo comercial do plano">
            <label style="margin-top:.35rem;display:block;">Funções Liberadas neste Plano:</label>
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:.35rem;margin:.35rem 0 .85rem;">
                @foreach(\App\Models\Plano::MODULOS_DISPONIVEIS as $chave => $rotulo)
                    <label style="display:flex;align-items:center;gap:.4rem;font-weight:500;font-size:.82rem;">
                        <input type="checkbox" name="modulos[{{ $chave }}]" value="1" checked style="width:auto;margin:0;">
                        {{ $rotulo }}
                    </label>
                @endforeach
            </div>
            <button type="submit">Criar Plano</button>
        </form>
        <table>
            <thead><tr><th>Plano</th><th>Valor</th><th>Liberação</th><th>Visível</th><th>Ações</th></tr></thead>
            <tbody>
            @foreach($planos as $p)
                <tr>
                    <td colspan="3">
                        <form method="POST" action="/admin/planos/{{ $p->id }}">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="modulos_presentes" value="1">
                            <div style="display:flex;gap:.35rem;flex-wrap:wrap;align-items:center;">
                                <input type="text" name="nome" value="{{ $p->nome }}" required style="width:120px;margin:0;padding:.25rem .45rem;">
                                <input type="number" step="0.01" name="valor" value="{{ $p->valor }}" required style="width:85px;margin:0;padding:.25rem .45rem;">
                                <input type="number" name="intervalo_dias" value="{{ $p->intervalo_dias }}" required style="width:60px;margin:0;padding:.25rem .45rem;">
                                <select name="modo_liberacao" style="width:165px;margin:0;padding:.25rem .45rem;">
                                    <option value="automatico_pagamento" @selected(($p->modo_liberacao ?? 'automatico_pagamento') === 'automatico_pagamento')>Automático (Pgto)</option>
                                    <option value="aprovacao_admin" @selected(($p->modo_liberacao ?? '') === 'aprovacao_admin')>Aprovação Admin</option>
                                </select>
                                <button type="submit" class="btn-secondary">Salvar</button>
                            </div>
                            <details style="margin-top:.35rem;">
                                <summary style="cursor:pointer;font-size:.8rem;">Seletor de Funções ({{ count($p->modulosAtivosNomes()) }}) &amp; Descontos</summary>
                                <div style="display:flex;gap:.4rem;flex-wrap:wrap;margin:.35rem 0;">
                                    <label style="font-size:.78rem;">3m % <input type="number" step="0.01" min="0" max="95" name="desconto_3m" value="{{ $p->descontoCiclo(3) }}" style="width:65px;margin:0;padding:.2rem;"></label>
                                    <label style="font-size:.78rem;">6m % <input type="number" step="0.01" min="0" max="95" name="desconto_6m" value="{{ $p->descontoCiclo(6) }}" style="width:65px;margin:0;padding:.2rem;"></label>
                                    <label style="font-size:.78rem;">12m % <input type="number" step="0.01" min="0" max="95" name="desconto_12m" value="{{ $p->descontoCiclo(12) }}" style="width:65px;margin:0;padding:.2rem;"></label>
                                </div>
                                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(175px,1fr));gap:.25rem;padding:.4rem 0;">
                                    @foreach(\App\Models\Plano::MODULOS_DISPONIVEIS as $chave => $rotulo)
                                        <label style="display:flex;align-items:center;gap:.35rem;font-size:.78rem;">
                                            <input type="checkbox" name="modulos[{{ $chave }}]" value="1" @checked($p->permiteRecurso($chave)) style="width:auto;margin:0;">
                                            {{ $rotulo }}
                                        </label>
                                    @endforeach
                                </div>
                            </details>
                        </form>
                    </td>
                    <td>{{ $p->visivel ? 'Sim' : 'Não' }}</td>
                    <td style="display:flex;gap:.3rem;flex-wrap:wrap;">
                        <form method="POST" action="/admin/planos/{{ $p->id }}/toggle" style="display:inline;">
                            @csrf
                            <button type="submit" class="btn-secondary">{{ $p->visivel ? 'Ocultar' : 'Exibir' }}</button>
                        </form>
                        <form method="POST" action="/admin/planos/{{ $p->id }}" onsubmit="return confirm('Excluir este plano?');" style="display:inline;">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn-danger">Excluir</button>
                        </form>
                    </td>
                </tr>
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
            <thead><tr><th>Provedor</th><th>Ambiente</th><th>Ativo</th><th>Ação</th></tr></thead>
            <tbody>
            @foreach($gateways as $g)
                <tr>
                    <td>{{ strtoupper($g->provedor) }}</td>
                    <td>{{ $g->ambiente }}</td>
                    <td>{{ $g->ativo ? 'Sim' : 'Não' }}</td>
                    <td>
                        <form method="POST" action="/admin/gateways/{{ $g->id }}" onsubmit="return confirm('Remover este gateway?');" style="display:inline;">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn-danger">Excluir</button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.5rem;">
        <h3 style="margin:0;">Logs de Auditoria</h3>
        <form method="GET" action="/admin" style="display:flex;gap:.4rem;">
            <input type="text" name="audit_q" value="{{ $auditQ ?? '' }}" placeholder="Filtrar ação ou entidade..." style="margin:0;width:200px;">
            <button type="submit">Filtrar Logs</button>
        </form>
    </div>
    <table>
        <thead><tr><th>Data</th><th>Ação</th><th>Entidade</th><th>Empresa</th><th>IP</th></tr></thead>
        <tbody>
        @forelse($auditLogs ?? [] as $log)
            <tr><td>{{ $log->created_at }}</td><td><code>{{ $log->acao }}</code></td><td>{{ $log->entidade }}</td><td>{{ $log->empresa_id }}</td><td>{{ $log->ip }}</td></tr>
        @empty
            <tr><td colspan="5">Nenhum log encontrado.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
