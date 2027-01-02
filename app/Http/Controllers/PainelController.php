<?php

namespace App\Http\Controllers;

use App\Models\AcessorioEvento;
use App\Models\Assinatura;
use App\Models\AuditLog;
use App\Models\Barril;
use App\Models\Chopeira;
use App\Models\Cliente;
use App\Models\ComissaoEvento;
use App\Models\Dominio;
use App\Models\Empresa;
use App\Models\FichaTecnicaCerveja;
use App\Models\GatewayConfig;
use App\Models\Lote;
use App\Models\ManutencaoChopeira;
use App\Models\OrdemProducao;
use App\Models\PedidoEvento;
use App\Models\PedidoRevenda;
use App\Models\PerfilAcesso;
use App\Models\Plano;
use App\Models\PlanoEmpresa;
use App\Models\Produto;
use App\Models\Revendedor;
use App\Models\SiteConfig;
use App\Models\TabelaPrecoRevenda;
use App\Models\TanqueProducao;
use App\Models\Usuario;
use App\Services\AuditService;
use App\Services\CervejariaOnboardingService;
use App\Services\EventoChopeService;
use App\Services\PasswordService;
use App\Services\ProducaoCervejeiraService;
use App\Services\WhatsappAutomacaoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PainelController extends Controller
{
    private function assertSuper(): void
    {
        $usr = session('user_logged');
        if (!$usr || empty($usr['super'])) {
            abort(403, 'Acesso restrito ao Super Admin.');
        }
    }

    public function admin(Request $request)
    {
        $this->assertSuper();
        $q = trim((string) $request->query('q', ''));
        $auditQ = trim((string) $request->query('audit_q', ''));
        $empresas = Empresa::clientes()
            ->when($q !== '', fn ($query) => $query->where(function ($sub) use ($q) {
                $sub->where('razao_social', 'like', "%{$q}%")
                    ->orWhere('nome_fantasia', 'like', "%{$q}%")
                    ->orWhere('cpf_cnpj', 'like', "%{$q}%");
            }))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $totalAssinaturas = Assinatura::count();
        $canceladas = Assinatura::where('status', 'cancelada')->count();
        $inadimplentes = Assinatura::where('status', 'inadimplente')->count();
        $churn = $totalAssinaturas > 0 ? round(($canceladas / $totalAssinaturas) * 100, 1) : 0.0;

        $auditLogs = AuditLog::when($auditQ !== '', fn ($query) => $query->where('acao', 'like', "%{$auditQ}%")
            ->orWhere('entidade', 'like', "%{$auditQ}%"))
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        if (!\Illuminate\Support\Facades\Schema::hasTable('saas_configuracoes')) {
            \Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
        }

        return view('admin.index', [
            'empresas' => $empresas,
            'planos' => Plano::orderBy('valor')->get(),
            'gateways' => GatewayConfig::all(),
            'q' => $q,
            'auditQ' => $auditQ,
            'auditLogs' => $auditLogs,
            'mrr' => (float) Assinatura::where('status', 'ativa')->sum('valor_cobrado'),
            'ativas' => Empresa::clientes()->where('status', true)->count(),
            'bloqueadas' => Empresa::clientes()->where('status', false)->count(),
            'inadimplentes' => $inadimplentes,
            'churn' => $churn,
            'whatsappConfig' => \App\Models\SaasConfig::whatsappConfig(),
        ]);
    }

    public function adminWhatsapp(WhatsappAutomacaoService $waService)
    {
        $this->assertSuper();
        if (
            !\Illuminate\Support\Facades\Schema::hasTable('saas_configuracoes')
            || !\Illuminate\Support\Facades\Schema::hasTable('saas_whatsapp_automacoes')
            || !\Illuminate\Support\Facades\Schema::hasTable('saas_whatsapp_disparos')
        ) {
            \Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
        }

        $waService->garantirTemplatesPadrao();

        return view('admin.whatsapp', [
            'whatsappConfig' => \App\Models\SaasConfig::whatsappConfig(),
            'apiConfig' => $waService->configuracaoApi(),
            'templates' => \App\Models\SaasWhatsappAutomacao::orderBy('id')->get(),
            'disparos' => \App\Models\SaasWhatsappDisparo::orderByDesc('id')->limit(30)->get(),
        ]);
    }

    public function adminSalvarWhatsapp(Request $request)
    {
        $this->assertSuper();
        if (!\Illuminate\Support\Facades\Schema::hasTable('saas_configuracoes')) {
            \Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
        }

        $dados = $request->validate([
            'whatsapp_ativo' => ['nullable'],
            'whatsapp_numero' => ['required', 'string', 'max:30'],
            'whatsapp_exibicao' => ['nullable', 'string', 'max:40'],
            'whatsapp_mensagem' => ['nullable', 'string', 'max:300'],
        ]);

        $ativo = $request->input('whatsapp_ativo') === '0'
            ? '0'
            : ($request->boolean('whatsapp_ativo') ? '1' : '0');
        $numeroLimpo = preg_replace('/\D/', '', $dados['whatsapp_numero']) ?: '5531996373847';

        \App\Models\SaasConfig::definir('whatsapp_ativo', $ativo);
        \App\Models\SaasConfig::definir('whatsapp_numero', $numeroLimpo);
        \App\Models\SaasConfig::definir('whatsapp_exibicao', $dados['whatsapp_exibicao'] ?? $numeroLimpo);
        \App\Models\SaasConfig::definir('whatsapp_mensagem', $dados['whatsapp_mensagem'] ?? '');

        AuditService::registrar('admin_config_whatsapp', get_id_user(), null, 'saas_configuracoes', null, ['ativo' => $ativo]);

        return back()->with('flash_sucesso', 'Configuração de WhatsApp da Landing Page salva!');
    }

    public function adminImpersonar(int $empresaId)
    {
        $this->assertSuper();
        $empresa = Empresa::findOrFail($empresaId);
        $atual = session('user_logged');

        if (!session('impersonator_user_logged')) {
            session(['impersonator_user_logged' => $atual]);
        }

        $atual['empresa'] = $empresa->id;
        session(['user_logged' => $atual]);

        AuditService::registrar('super_impersonou_tenant', get_id_user(), $empresa->id, 'empresas', $empresa->id);
        return redirect('/gestao/indicadores')->with('flash_sucesso', "Visualizando tenant: {$empresa->razao_social}");
    }

    public function adminMigrar()
    {
        $this->assertSuper();
        \Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
        $out = trim(\Illuminate\Support\Facades\Artisan::output());
        AuditService::registrar('super_executou_migracoes', get_id_user(), null, 'migrations', null);

        return back()->with('flash_sucesso', 'Migrações executadas: ' . ($out ?: 'Banco atualizado.'));
    }

    public function adminSairImpersonacao()
    {
        $orig = session('impersonator_user_logged');
        if ($orig) {
            session(['user_logged' => $orig]);
            session()->forget('impersonator_user_logged');
        }
        return redirect('/admin')->with('flash_sucesso', 'Retornou ao contexto Super Admin.');
    }

    public function adminCriarCervejaria(Request $request, CervejariaOnboardingService $onboarding, WhatsappAutomacaoService $waService)
    {
        $this->assertSuper();

        $dados = $request->validate([
            'razao_social' => ['required', 'string', 'max:150'],
            'nome_fantasia' => ['nullable', 'string', 'max:150'],
            'cpf_cnpj' => ['required', 'string', 'max:20'],
            'email' => ['required', 'email', 'max:120'],
            'telefone' => ['nullable', 'string', 'max:30'],
            'dono_nome' => ['required', 'string', 'max:120'],
            'dono_login' => ['required', 'string', 'max:60', 'unique:usuarios,login'],
            'dono_senha' => ['required', 'string', 'min:8'],
            'plano_slug' => ['required', 'in:basico-gratuito,eventos,completo,enterprise-iot,vitrine'],
        ]);

        $plano = Plano::where('slug', $dados['plano_slug'])->first();
        $ehBasico = in_array($dados['plano_slug'], ['basico-gratuito', 'vitrine'], true);
        $res = $onboarding->registrar(array_merge($dados, [
            'cidade_id' => 1,
            'plano_id' => $plano?->id,
            'troca_senha_obrigatoria' => $ehBasico,
        ]));

        if (!empty($dados['telefone'])) {
            $evento = $ehBasico ? 'basico_ativado' : 'plano_pago_boas_vindas';
            $waService->disparar($evento, $dados['telefone'], [
                'nome' => $dados['dono_nome'],
                'cervejaria' => $dados['nome_fantasia'] ?: $dados['razao_social'],
                'plano' => $plano?->nome ?? $dados['plano_slug'],
                'login' => $dados['dono_login'],
                'senha_temporaria' => $ehBasico ? $dados['dono_senha'] : '',
                'link_acesso' => url('/login'),
            ], ['empresa_id' => $res['empresa']->id], "admin_criou_{$evento}_emp_" . $res['empresa']->id);
        }

        return back()->with('flash_sucesso', 'Cervejaria cadastrada com dono, perfis, plano e site inicial!');
    }

    public function adminExcluirCervejaria(int $id)
    {
        $this->assertSuper();
        $usr = session('user_logged');
        if ((int) ($usr['empresa'] ?? 0) === $id) {
            return back()->withErrors(['empresa' => 'Não é possível excluir a empresa da sessão atual.']);
        }

        $empresa = Empresa::findOrFail($id);

        DB::transaction(function () use ($empresa) {
            Usuario::withoutGlobalScopes()->where('empresa_id', $empresa->id)->delete();
            PerfilAcesso::withoutGlobalScopes()->where('empresa_id', $empresa->id)->delete();
            PlanoEmpresa::withoutGlobalScopes()->where('empresa_id', $empresa->id)->delete();
            SiteConfig::withoutGlobalScopes()->where('empresa_id', $empresa->id)->delete();
            Dominio::withoutGlobalScopes()->where('empresa_id', $empresa->id)->delete();
            Cliente::withoutGlobalScopes()->where('empresa_id', $empresa->id)->delete();
            Produto::withoutGlobalScopes()->where('empresa_id', $empresa->id)->delete();
            $empresa->delete();
        });

        AuditService::registrar('cervejaria_excluida', get_id_user(), null, 'empresas', $id);
        return back()->with('flash_sucesso', 'Cervejaria excluída com sucesso.');
    }

    public function adminEditarCervejaria(Request $request, int $id)
    {
        $this->assertSuper();
        $empresa = Empresa::findOrFail($id);

        $dados = $request->validate([
            'nome_fantasia' => ['required', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:120'],
            'telefone' => ['nullable', 'string', 'max:30'],
        ]);

        $empresa->nome_fantasia = $dados['nome_fantasia'];
        $empresa->nome = $dados['nome_fantasia'];
        if (!empty($dados['email'])) {
            $empresa->email = $dados['email'];
        }
        if (array_key_exists('telefone', $dados)) {
            $empresa->telefone = $dados['telefone'];
        }
        $empresa->save();

        return back()->with('flash_sucesso', 'Dados da cervejaria atualizados.');
    }

    public function adminToggleStatusCervejaria(int $id)
    {
        $this->assertSuper();
        $empresa = Empresa::findOrFail($id);
        $empresa->status = $empresa->status ? 0 : 1;
        $empresa->save();
        return back()->with('flash_sucesso', 'Status da cervejaria atualizado.');
    }

    public function adminValidarFiscal(int $id)
    {
        $this->assertSuper();
        $empresa = Empresa::findOrFail($id);
        $empresa->fiscal_validado_contador = !$empresa->fiscal_validado_contador;
        $empresa->save();
        return back()->with('flash_sucesso', 'Validação fiscal atualizada.');
    }

    public function clientes(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $clientes = Cliente::when($q !== '', fn ($query) => $query->where(function ($sub) use ($q) {
            $sub->where('razao_social', 'like', "%{$q}%")
                ->orWhere('nome_fantasia', 'like', "%{$q}%")
                ->orWhere('cpf_cnpj', 'like', "%{$q}%");
        }))->orderByDesc('id')->paginate(15)->withQueryString();

        return view('clientes.painel', compact('clientes', 'q'));
    }

    public function criarCliente(Request $request)
    {
        $dados = $request->validate([
            'razao_social' => ['required', 'string', 'max:150'],
            'nome_fantasia' => ['nullable', 'string', 'max:150'],
            'cpf_cnpj' => ['nullable', 'string', 'max:20'],
            'rua' => ['nullable', 'string', 'max:150'],
            'numero' => ['nullable', 'string', 'max:20'],
            'bairro' => ['nullable', 'string', 'max:100'],
            'cep' => ['nullable', 'string', 'max:15'],
        ]);

        Cliente::create(array_merge($dados, ['cidade_id' => 1, 'consumidor_final' => 1, 'contribuinte' => 0]));
        return back()->with('flash_sucesso', 'Cliente cadastrado com sucesso.');
    }

    public function editarCliente(Request $request, int $id)
    {
        $cliente = Cliente::findOrFail($id);
        $dados = $request->validate([
            'razao_social' => ['required', 'string', 'max:150'],
            'nome_fantasia' => ['nullable', 'string', 'max:150'],
            'cpf_cnpj' => ['nullable', 'string', 'max:20'],
            'bairro' => ['nullable', 'string', 'max:100'],
        ]);
        $cliente->update($dados);
        return back()->with('flash_sucesso', 'Cliente atualizado com sucesso.');
    }

    public function excluirCliente(int $id)
    {
        $cliente = Cliente::findOrFail($id);
        $cliente->delete();
        return back()->with('flash_sucesso', 'Cliente excluído com sucesso.');
    }

    public function produtos(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $produtos = Produto::when($q !== '', fn ($query) => $query->where('nome', 'like', "%{$q}%"))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('produtos.painel', compact('produtos', 'q'));
    }

    public function criarProduto(Request $request)
    {
        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:150'],
            'descricao' => ['nullable', 'string'],
            'valor_venda' => ['required', 'numeric', 'min:0'],
        ]);

        Produto::create(array_merge($dados, ['inativo' => 0]));
        return back()->with('flash_sucesso', 'Produto cadastrado com sucesso.');
    }

    public function editarProduto(Request $request, int $id)
    {
        $produto = Produto::findOrFail($id);
        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:150'],
            'valor_venda' => ['required', 'numeric', 'min:0'],
        ]);
        $produto->update($dados);
        return back()->with('flash_sucesso', 'Produto atualizado com sucesso.');
    }

    public function excluirProduto(int $id)
    {
        $produto = Produto::findOrFail($id);
        $produto->delete();
        return back()->with('flash_sucesso', 'Produto excluído com sucesso.');
    }

    public function equipe()
    {
        $perfis = PerfilAcesso::orderBy('id')->get();
        if ($perfis->isEmpty()) {
            foreach (['dono', 'vendas', 'producao', 'estoque', 'financeiro', 'entregador'] as $nomePerfil) {
                PerfilAcesso::create([
                    'nome' => $nomePerfil,
                    'permissao' => json_encode(['perfil' => $nomePerfil]),
                ]);
            }
            $perfis = PerfilAcesso::orderBy('id')->get();
        }

        return view('equipe.painel', [
            'usuarios' => Usuario::orderByDesc('id')->get(),
            'perfis' => $perfis,
        ]);
    }

    public function criarMembroEquipe(Request $request)
    {
        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:120'],
            'login' => ['required', 'string', 'max:60', 'unique:usuarios,login'],
            'email' => ['nullable', 'email', 'max:120'],
            'senha' => ['required', 'string', 'min:8'],
            'perfil_nome' => ['required', 'string'],
        ]);

        $perfil = PerfilAcesso::where('nome', $dados['perfil_nome'])->first();
        Usuario::create([
            'nome' => $dados['nome'],
            'login' => $dados['login'],
            'email' => $dados['email'] ?? '',
            'senha' => PasswordService::hash($dados['senha']),
            'adm' => $dados['perfil_nome'] === 'dono' ? 1 : 0,
            'ativo' => 1,
            'permissao' => $perfil ? $perfil->permissao : json_encode(['perfil' => $dados['perfil_nome']]),
        ]);

        return back()->with('flash_sucesso', 'Membro adicionado à equipe!');
    }

    public function editarMembroEquipe(Request $request, int $id)
    {
        $usuario = Usuario::findOrFail($id);
        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:120'],
            'perfil_nome' => ['required', 'string'],
        ]);
        $perfil = PerfilAcesso::where('nome', $dados['perfil_nome'])->first();
        $usuario->nome = $dados['nome'];
        $usuario->email = $dados['email'] ?? $usuario->email;
        $usuario->adm = $dados['perfil_nome'] === 'dono' ? 1 : 0;
        $usuario->permissao = $perfil ? $perfil->permissao : json_encode(['perfil' => $dados['perfil_nome']]);
        $usuario->save();

        return back()->with('flash_sucesso', 'Membro da equipe atualizado.');
    }

    public function toggleMembroEquipe(int $id)
    {
        $usuario = Usuario::findOrFail($id);
        if ((int) $usuario->id === (int) (session('user_logged')['id'] ?? 0)) {
            return back()->withErrors(['equipe' => 'Você não pode desativar seu próprio usuário.']);
        }
        $usuario->ativo = !$usuario->ativo;
        $usuario->save();

        return back()->with('flash_sucesso', 'Status do membro atualizado.');
    }

    public function excluirMembroEquipe(int $id)
    {
        $usuario = Usuario::findOrFail($id);
        if ((int) $usuario->id === (int) (session('user_logged')['id'] ?? 0)) {
            return back()->withErrors(['equipe' => 'Você não pode excluir seu próprio usuário.']);
        }
        $usuario->delete();

        return back()->with('flash_sucesso', 'Membro removido da equipe.');
    }

    public function dominios()
    {
        return view('dominios.painel', ['dominios' => Dominio::orderByDesc('principal')->get()]);
    }

    public function eventos(Request $request, EventoChopeService $service)
    {
        $status = (string) $request->query('status', '');
        $pedidos = PedidoEvento::when($status !== '', fn ($q) => $q->where('status', $status))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('eventos.painel', [
            'pedidos' => $pedidos,
            'status' => $status,
            'barris' => Barril::all(),
            'chopeiras' => Chopeira::all(),
            'acessorios' => AcessorioEvento::all(),
            'lotes' => Lote::where('status', 'ativo')->get(),
            'ativosFora' => $service->ativosFora(),
        ]);
    }

    public function criarLote(Request $request)
    {
        $dados = $request->validate([
            'codigo_lote' => ['required', 'string', 'max:60'],
            'estilo' => ['required', 'string', 'max:120'],
            'volume_inicial_litros' => ['required', 'numeric', 'min:1'],
            'data_envase' => ['required', 'date'],
            'data_validade' => ['required', 'date'],
        ]);
        Lote::create(array_merge($dados, ['volume_disponivel_litros' => $dados['volume_inicial_litros'], 'status' => 'ativo']));
        return back()->with('flash_sucesso', 'Lote cadastrado.');
    }

    public function editarLote(Request $request, int $id)
    {
        $lote = Lote::findOrFail($id);
        $dados = $request->validate([
            'codigo_lote' => ['required', 'string', 'max:60'],
            'estilo' => ['required', 'string', 'max:120'],
            'volume_disponivel_litros' => ['required', 'numeric', 'min:0'],
            'data_validade' => ['required', 'date'],
            'status' => ['required', 'in:ativo,esgotado,vencido'],
        ]);
        $lote->update($dados);
        return back()->with('flash_sucesso', 'Lote atualizado.');
    }

    public function excluirLote(int $id)
    {
        Lote::findOrFail($id)->delete();
        return back()->with('flash_sucesso', 'Lote excluído.');
    }

    public function criarBarril(Request $request)
    {
        $dados = $request->validate([
            'codigo' => ['required', 'string', 'max:50'],
            'capacidade_litros' => ['required', 'numeric', 'min:1'],
        ]);
        Barril::create(array_merge($dados, ['status' => 'vazio']));
        return back()->with('flash_sucesso', 'Barril cadastrado.');
    }

    public function editarBarril(Request $request, int $id)
    {
        $barril = Barril::findOrFail($id);
        $dados = $request->validate([
            'codigo' => ['required', 'string', 'max:50'],
            'capacidade_litros' => ['required', 'numeric', 'min:1'],
            'status' => ['required', 'in:vazio,cheio,reservado,em_evento,lavagem,manutencao'],
        ]);
        $barril->update($dados);
        return back()->with('flash_sucesso', 'Barril atualizado.');
    }

    public function excluirBarril(int $id)
    {
        Barril::findOrFail($id)->delete();
        return back()->with('flash_sucesso', 'Barril excluído.');
    }

    public function criarChopeira(Request $request)
    {
        $dados = $request->validate([
            'codigo' => ['required', 'string', 'max:50'],
            'modelo' => ['required', 'string', 'max:120'],
            'torneiras' => ['required', 'integer', 'min:1'],
        ]);
        Chopeira::create(array_merge($dados, ['status' => 'disponivel']));
        return back()->with('flash_sucesso', 'Chopeira cadastrada.');
    }

    public function editarChopeira(Request $request, int $id)
    {
        $chopeira = Chopeira::findOrFail($id);
        $dados = $request->validate([
            'codigo' => ['required', 'string', 'max:50'],
            'modelo' => ['required', 'string', 'max:120'],
            'torneiras' => ['required', 'integer', 'min:1'],
            'status' => ['required', 'in:disponivel,reservada,em_evento,manutencao'],
        ]);
        $chopeira->update($dados);
        return back()->with('flash_sucesso', 'Chopeira atualizada.');
    }

    public function excluirChopeira(int $id)
    {
        Chopeira::findOrFail($id)->delete();
        return back()->with('flash_sucesso', 'Chopeira excluída.');
    }

    public function registrarManutencao(Request $request, int $chopeiraId)
    {
        $chopeira = Chopeira::findOrFail($chopeiraId);
        $dados = $request->validate([
            'tipo' => ['required', 'in:preventiva,corretiva'],
            'descricao' => ['required', 'string', 'max:255'],
            'custo' => ['required', 'numeric', 'min:0'],
            'realizada_em' => ['required', 'date'],
            'proxima_manutencao' => ['nullable', 'date'],
        ]);

        ManutencaoChopeira::create(array_merge($dados, ['chopeira_id' => $chopeira->id]));
        return back()->with('flash_sucesso', "Manutenção registrada para chopeira {$chopeira->codigo}.");
    }

    public function registrarComissao(Request $request, int $pedidoId)
    {
        $pedido = PedidoEvento::findOrFail($pedidoId);
        $dados = $request->validate([
            'responsavel_nome' => ['required', 'string', 'max:120'],
            'papel' => ['required', 'in:vendedor,entregador'],
            'percentual' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);

        $valor = round(((float) $pedido->valor_total * (float) $dados['percentual']) / 100, 2);
        ComissaoEvento::create(array_merge($dados, [
            'pedido_evento_id' => $pedido->id,
            'valor' => $valor,
            'pago' => false,
        ]));

        return back()->with('flash_sucesso', "Comissão de R$ {$valor} registrada.");
    }

    public function criarAcessorio(Request $request)
    {
        $dados = $request->validate([
            'codigo' => ['required', 'string', 'max:50'],
            'nome' => ['required', 'string', 'max:120'],
            'tipo' => ['required', 'in:cilindro_co2,manometro,pingadeira,outro'],
        ]);
        AcessorioEvento::create(array_merge($dados, ['status' => 'disponivel']));
        return back()->with('flash_sucesso', 'Acessório cadastrado.');
    }

    public function editarAcessorio(Request $request, int $id)
    {
        $acessorio = AcessorioEvento::findOrFail($id);
        $dados = $request->validate([
            'codigo' => ['required', 'string', 'max:50'],
            'nome' => ['required', 'string', 'max:120'],
            'tipo' => ['required', 'in:cilindro_co2,manometro,pingadeira,outro'],
            'status' => ['required', 'in:disponivel,em_evento,manutencao'],
        ]);
        $acessorio->update($dados);
        return back()->with('flash_sucesso', 'Acessório atualizado.');
    }

    public function excluirAcessorio(int $id)
    {
        AcessorioEvento::findOrFail($id)->delete();
        return back()->with('flash_sucesso', 'Acessório excluído.');
    }

    public function editarPedidoEvento(Request $request, int $id)
    {
        $pedido = PedidoEvento::findOrFail($id);
        $dados = $request->validate([
            'cliente_nome' => ['required', 'string', 'max:150'],
            'data_evento' => ['required', 'date'],
            'litros_solicitados' => ['required', 'numeric', 'min:1'],
            'valor_total' => ['required', 'numeric', 'min:0'],
            'status' => ['required', 'in:orcamento,aprovado,em_evento,finalizado,cancelado'],
        ]);
        $pedido->update($dados);
        return back()->with('flash_sucesso', 'Pedido de evento atualizado.');
    }

    public function excluirPedidoEvento(int $id)
    {
        PedidoEvento::findOrFail($id)->delete();
        return back()->with('flash_sucesso', 'Pedido de evento excluído.');
    }

    public function criarTanque(Request $request)
    {
        $dados = $request->validate([
            'codigo' => ['required', 'string', 'max:40'],
            'capacidade_litros' => ['required', 'numeric', 'min:1'],
            'status' => ['required', 'in:livre,ocupado,limpeza,manutencao'],
        ]);
        TanqueProducao::create($dados);
        return back()->with('flash_sucesso', 'Tanque cadastrado.');
    }

    public function editarTanque(Request $request, int $id)
    {
        $tanque = TanqueProducao::findOrFail($id);
        $dados = $request->validate([
            'codigo' => ['required', 'string', 'max:40'],
            'capacidade_litros' => ['required', 'numeric', 'min:1'],
            'status' => ['required', 'in:livre,ocupado,limpeza,manutencao'],
        ]);
        $tanque->update($dados);
        return back()->with('flash_sucesso', 'Tanque atualizado.');
    }

    public function excluirTanque(int $id)
    {
        TanqueProducao::findOrFail($id)->delete();
        return back()->with('flash_sucesso', 'Tanque excluído.');
    }

    public function producao(Request $request, ProducaoCervejeiraService $service)
    {
        $loteFornecedor = trim((string) $request->query('lote_fornecedor', ''));
        $rastreio = $loteFornecedor !== '' ? $service->rastrearPorLoteFornecedor($loteFornecedor) : null;

        return view('producao.painel', [
            'tanques' => TanqueProducao::all(),
            'fichas' => FichaTecnicaCerveja::all(),
            'ordens' => OrdemProducao::orderByDesc('id')->paginate(15)->withQueryString(),
            'loteFornecedor' => $loteFornecedor,
            'rastreio' => $rastreio,
        ]);
    }

    public function revendedores()
    {
        return view('revendedor.painel', [
            'revendedores' => Revendedor::all(),
            'tabelas' => TabelaPrecoRevenda::with('itens')->get(),
            'produtos' => Produto::all(),
            'pedidos' => PedidoRevenda::orderByDesc('id')->paginate(15),
        ]);
    }
}
