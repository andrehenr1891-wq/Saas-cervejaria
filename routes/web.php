<?php

use App\Http\Controllers\AdesaoPlanoController;
use App\Http\Controllers\AdminBackupController;
use App\Http\Controllers\AdminBillingController;
use App\Http\Controllers\AdminChatController;
use App\Http\Controllers\AdminFinanceiroController;
use App\Http\Controllers\AdminHardwareIotController;
use App\Http\Controllers\AdminMarketingController;
use App\Http\Controllers\AdminSolicitacoesController;
use App\Http\Controllers\AgendaUnificadaController;
use App\Http\Controllers\ApiMobileController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\CaddyAskController;
use App\Http\Controllers\CervejariaOnboardingController;
use App\Http\Controllers\ClienteCrmController;
use App\Http\Controllers\DomainController;
use App\Http\Controllers\DominioController;
use App\Http\Controllers\Esp32IotController;
use App\Http\Controllers\EventoChopeController;
use App\Http\Controllers\FinanceiroController;
use App\Http\Controllers\GestaoController;
use App\Http\Controllers\InsumoController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\PainelController;
use App\Http\Controllers\PerfilController;
use App\Http\Controllers\PortalRevendedorController;
use App\Http\Controllers\ProducaoController;
use App\Http\Controllers\PropostaPublicaController;
use App\Http\Controllers\PublicSiteController;
use App\Http\Controllers\QrAtivoController;
use App\Http\Controllers\SiteEditorController;
use App\Http\Controllers\SiteSolicitacaoController;
use App\Http\Controllers\TapIotController;
use App\Http\Controllers\TaplistController;
use App\Http\Controllers\TenantFileController;
use App\Http\Controllers\TwoFactorController;
use App\Http\Controllers\WhatsappAutomacaoController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/internal/caddy/ask', CaddyAskController::class)->name('caddy.ask');

Route::middleware(['resolveTenantHost'])->group(function () {
    Route::get('/', function (Request $request) {
        if ($request->attributes->has('site_dominio')) {
            return app(PublicSiteController::class)->inicio();
        }
        return app(LandingController::class)->index();
    });
    Route::get('/sobre', [PublicSiteController::class, 'sobre']);
    Route::get('/cervejas', [PublicSiteController::class, 'cervejas']);
    Route::get('/chopes', [PublicSiteController::class, 'chopes']);
    Route::get('/eventos', [PublicSiteController::class, 'eventos']);
    Route::get('/orcamento', [PublicSiteController::class, 'orcamento']);
    Route::post('/orcamento', [PublicSiteController::class, 'enviarOrcamento']);
    Route::get('/contratar/status/{token}', [AdesaoPlanoController::class, 'status'])->name('adesao.status');
    Route::get('/contratar/{slug}', [AdesaoPlanoController::class, 'form'])->name('adesao.form');
    Route::post('/contratar/{slug}', [AdesaoPlanoController::class, 'enviar'])->name('adesao.enviar');
    Route::get('/ativar-conta/{token}', [AdesaoPlanoController::class, 'formAtivar'])->name('adesao.ativar.form');
    Route::post('/ativar-conta/{token}', [AdesaoPlanoController::class, 'ativar'])->name('adesao.ativar');
    Route::get('/pontos-de-venda', [PublicSiteController::class, 'pontosDeVenda']);
    Route::get('/contato', [PublicSiteController::class, 'contato']);
    Route::post('/contato', [PublicSiteController::class, 'enviarContato']);
    Route::get('/privacidade', [PublicSiteController::class, 'privacidade']);
    Route::get('/robots.txt', [PublicSiteController::class, 'robots']);
    Route::get('/sitemap.xml', [PublicSiteController::class, 'sitemap']);
    Route::get('/midia/{folder}/{filename}', [PublicSiteController::class, 'midia']);
});

Route::get('/setup', [AuthController::class, 'showSetup'])->name('setup');
Route::post('/setup', [AuthController::class, 'storeSetup'])->name('setup.store');

Route::prefix('login')->group(function () {
    Route::get('/', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/request', [AuthController::class, 'login'])->middleware('throttle:login')->name('login.request');
    Route::get('/logoff', [AuthController::class, 'logout'])->name('logoff');
});

Route::prefix('auth')->middleware('verificaEmpresa')->group(function () {
    Route::get('/trocar-senha', [AuthController::class, 'showTrocaSenhaObrigatoria'])->name('auth.trocar_senha');
    Route::post('/trocar-senha', [AuthController::class, 'salvarTrocaSenhaObrigatoria'])->name('auth.trocar_senha.salvar');
});

Route::prefix('2fa')->group(function () {
    Route::get('/verificar', [TwoFactorController::class, 'showChallenge'])->name('2fa.challenge');
    Route::post('/verificar', [TwoFactorController::class, 'verifyChallenge'])->middleware('throttle:login')->name('2fa.verify');
    Route::post('/ativar', [TwoFactorController::class, 'enable'])->middleware('verificaEmpresa')->name('2fa.enable');
    Route::post('/confirmar', [TwoFactorController::class, 'confirm'])->middleware('verificaEmpresa')->name('2fa.confirm');
});

Route::post('/cadastro/cervejaria', [CervejariaOnboardingController::class, 'store'])->name('cadastro.cervejaria');
Route::post('/leads/capturar', [AdminMarketingController::class, 'capturarLead'])
    ->middleware('throttle:10,1')
    ->name('leads.capturar');
Route::get('/termos-de-uso', fn () => view('landing.legal', ['titulo' => 'Termos de Uso', 'tipo' => 'termos']))->name('legal.termos');
Route::get('/privacidade-plataforma', fn () => view('landing.legal', ['titulo' => 'Política de Privacidade', 'tipo' => 'privacidade']))->name('legal.privacidade');

Route::get('/s/{slug}/taplist', [TaplistController::class, 'publico'])->name('taplist.publico');
Route::get('/s/{slug}/{pagina?}', [PublicSiteController::class, 'previewPorSlug'])->name('site.publico.slug');
Route::get('/rastreio/{codigoLote}', [PublicSiteController::class, 'rastreioLote'])->name('lote.rastreio.publico');

Route::get('/tenant-files/{folder}/{filename}', [TenantFileController::class, 'download'])
    ->middleware('verificaEmpresa')
    ->name('tenant.file.download');

Route::prefix('site')->middleware('verificaEmpresa')->group(function () {
    Route::get('/editor', [SiteEditorController::class, 'edit'])->name('site.editor.edit');
    Route::post('/editor', [SiteEditorController::class, 'update'])->name('site.editor.update');
    Route::post('/editor/publicar', [SiteEditorController::class, 'publicar'])->name('site.editor.publicar');
    Route::post('/banners', [SiteEditorController::class, 'storeBanner'])->name('site.banners.store');
    Route::delete('/banners/{id}', [SiteEditorController::class, 'deleteBanner'])->name('site.banners.delete');
    Route::post('/galerias', [SiteEditorController::class, 'storeGaleria'])->name('site.galerias.store');
    Route::delete('/galerias/{id}', [SiteEditorController::class, 'deleteGaleria'])->name('site.galerias.delete');
    Route::post('/pontos-venda', [SiteEditorController::class, 'storePontoVenda'])->name('site.pontos_venda.store');
    Route::delete('/pontos-venda/{id}', [SiteEditorController::class, 'deletePontoVenda'])->name('site.pontos_venda.delete');
    Route::post('/depoimentos', [SiteEditorController::class, 'storeDepoimento'])->name('site.depoimentos.store');
    Route::delete('/depoimentos/{id}', [SiteEditorController::class, 'deleteDepoimento'])->name('site.depoimentos.delete');
    Route::post('/produtos/{id}', [SiteEditorController::class, 'updateProdutoSite'])->name('site.produtos.update');
    Route::get('/solicitacoes', [SiteSolicitacaoController::class, 'index'])->name('site.solicitacoes.index');
    Route::post('/solicitacoes/{id}/status', [SiteSolicitacaoController::class, 'atualizarStatus'])->name('site.solicitacoes.status');
    Route::post('/solicitacoes/{id}/converter', [SiteSolicitacaoController::class, 'converterPedido'])->name('site.solicitacoes.converter');
});

Route::prefix('perfil')->middleware('verificaEmpresa')->group(function () {
    Route::get('/', [PerfilController::class, 'show'])->name('perfil.show');
    Route::post('/', [PerfilController::class, 'update'])->name('perfil.update');
    Route::post('/renovacao', [PerfilController::class, 'toggleRenovacao'])->name('perfil.renovacao');
    Route::post('/sessoes/{id}/revogar', [PerfilController::class, 'revogarSessao'])->name('perfil.sessoes.revogar');
    Route::post('/sessoes/revogar-outras', [PerfilController::class, 'revogarOutrasSessoes'])->name('perfil.sessoes.revogar_outras');
});

Route::prefix('dominios')->middleware('verificaEmpresa')->group(function () {
    Route::get('/painel', [PainelController::class, 'dominios'])->name('dominios.painel');
    Route::get('/', [DominioController::class, 'index'])->name('dominios.index');
    Route::post('/', [DominioController::class, 'store'])->name('dominios.store');
    Route::post('/{id}/verificar', [DominioController::class, 'verificar'])->name('dominios.verificar');
    Route::delete('/{id}', [DominioController::class, 'destroy'])->name('dominios.excluir');
});

Route::get('/proposta/{token}', [PropostaPublicaController::class, 'show'])->name('proposta.publica');
Route::post('/proposta/{token}/aprovar', [PropostaPublicaController::class, 'aprovar'])->name('proposta.aprovar');
Route::post('/proposta/{token}/avaliar', [PropostaPublicaController::class, 'avaliar'])->name('proposta.avaliar');

Route::prefix('eventos')->middleware(['verificaEmpresa', 'planoRecurso:barris'])->group(function () {
    Route::get('/painel', [PainelController::class, 'eventos'])->name('eventos.painel');
    Route::get('/entregas', [EventoChopeController::class, 'entregas'])->name('eventos.entregas');
    Route::get('/agenda', [AgendaUnificadaController::class, 'index'])->name('eventos.agenda');
    Route::post('/agenda', [AgendaUnificadaController::class, 'store'])->name('eventos.agenda.store');
    Route::put('/agenda/{id}', [AgendaUnificadaController::class, 'update'])->name('eventos.agenda.update');
    Route::post('/agenda/{id}/concluir', [AgendaUnificadaController::class, 'concluir'])->name('eventos.agenda.concluir');
    Route::delete('/agenda/{id}', [AgendaUnificadaController::class, 'destroy'])->name('eventos.agenda.destroy');
    Route::get('/agenda/{id}/ics', [AgendaUnificadaController::class, 'exportarIcs'])->name('eventos.agenda.ics');
    Route::post('/lotes', [PainelController::class, 'criarLote'])->name('eventos.lotes.criar');
    Route::put('/lotes/{id}', [PainelController::class, 'editarLote'])->name('eventos.lotes.editar');
    Route::delete('/lotes/{id}', [PainelController::class, 'excluirLote'])->name('eventos.lotes.excluir');
    Route::post('/barris', [PainelController::class, 'criarBarril'])->name('eventos.barris.criar');
    Route::put('/barris/{id}', [PainelController::class, 'editarBarril'])->name('eventos.barris.editar');
    Route::delete('/barris/{id}', [PainelController::class, 'excluirBarril'])->name('eventos.barris.excluir');
    Route::post('/chopeiras', [PainelController::class, 'criarChopeira'])->name('eventos.chopeiras.criar');
    Route::put('/chopeiras/{id}', [PainelController::class, 'editarChopeira'])->name('eventos.chopeiras.editar');
    Route::delete('/chopeiras/{id}', [PainelController::class, 'excluirChopeira'])->name('eventos.chopeiras.excluir');
    Route::post('/acessorios', [PainelController::class, 'criarAcessorio'])->name('eventos.acessorios.criar');
    Route::put('/acessorios/{id}', [PainelController::class, 'editarAcessorio'])->name('eventos.acessorios.editar');
    Route::delete('/acessorios/{id}', [PainelController::class, 'excluirAcessorio'])->name('eventos.acessorios.excluir');
    Route::post('/chopeiras/{chopeiraId}/manutencao', [PainelController::class, 'registrarManutencao'])->name('eventos.chopeiras.manutencao');
    Route::post('/pedidos/{pedidoId}/comissoes', [PainelController::class, 'registrarComissao'])->name('eventos.pedidos.comissao');
    Route::post('/pedidos', [EventoChopeController::class, 'criarPedido'])->name('eventos.pedidos.criar');
    Route::put('/pedidos/{id}', [PainelController::class, 'editarPedidoEvento'])->name('eventos.pedidos.editar');
    Route::delete('/pedidos/{id}', [PainelController::class, 'excluirPedidoEvento'])->name('eventos.pedidos.excluir');
    Route::post('/barris/{barrilId}/encher', [EventoChopeController::class, 'encherBarril'])->name('eventos.barris.encher');
    Route::post('/pedidos/{pedidoId}/reservar', [EventoChopeController::class, 'reservar'])->name('eventos.pedidos.reservar');
    Route::get('/ativos-fora', [EventoChopeController::class, 'ativosFora'])->name('eventos.ativos_fora');
    Route::get('/pedidos/{pedidoId}/resultado', [EventoChopeController::class, 'resultado'])->name('eventos.pedidos.resultado');
    Route::get('/pedidos/{pedidoId}/pdf', [EventoChopeController::class, 'propostaPdf'])->name('eventos.pedidos.pdf');
    Route::get('/pedidos/{pedidoId}/whatsapp', [EventoChopeController::class, 'whatsappLink'])->name('eventos.pedidos.whatsapp');
    Route::get('/qrcode/{tipo}/{id}', [EventoChopeController::class, 'qrCode'])->name('eventos.qrcode');
    Route::get('/qr/{codigo}', [QrAtivoController::class, 'show'])->name('eventos.qr.mobile');
    Route::post('/qr/{codigo}', [QrAtivoController::class, 'registrar'])->name('eventos.qr.registrar');
});

Route::prefix('producao')->middleware(['verificaEmpresa', 'planoRecurso:producao'])->group(function () {
    Route::get('/painel', [PainelController::class, 'producao'])->name('producao.painel');
    Route::post('/tanques', [PainelController::class, 'criarTanque'])->name('producao.tanques.criar');
    Route::put('/tanques/{id}', [PainelController::class, 'editarTanque'])->name('producao.tanques.editar');
    Route::delete('/tanques/{id}', [PainelController::class, 'excluirTanque'])->name('producao.tanques.excluir');
    Route::post('/fichas', [ProducaoController::class, 'criarFicha'])->name('producao.fichas.criar');
    Route::put('/fichas/{id}', [ProducaoController::class, 'editarFicha'])->name('producao.fichas.editar');
    Route::delete('/fichas/{id}', [ProducaoController::class, 'excluirFicha'])->name('producao.fichas.excluir');
    Route::post('/ordens', [ProducaoController::class, 'criarOrdem'])->name('producao.ordens.criar');
    Route::put('/ordens/{id}', [ProducaoController::class, 'editarOrdem'])->name('producao.ordens.editar');
    Route::delete('/ordens/{id}', [ProducaoController::class, 'excluirOrdem'])->name('producao.ordens.excluir');
    Route::post('/ordens/{opId}/etapa', [ProducaoController::class, 'registrarEtapa'])->name('producao.ordens.etapa');
    Route::post('/ordens/{opId}/concluir', [ProducaoController::class, 'concluirEnvase'])->name('producao.ordens.concluir');
    Route::get('/rastreio/{loteFornecedor}', [ProducaoController::class, 'rastrear'])->name('producao.rastreio');
    Route::get('/insumos', [InsumoController::class, 'index'])->name('producao.insumos.index');
    Route::get('/precificacao', [ProducaoController::class, 'precificacao'])->middleware('planoRecurso:precificacao')->name('producao.precificacao');
    Route::post('/insumos', [InsumoController::class, 'store'])->name('producao.insumos.store');
    Route::put('/insumos/{id}', [InsumoController::class, 'update'])->name('producao.insumos.update');
    Route::delete('/insumos/{id}', [InsumoController::class, 'destroy'])->name('producao.insumos.destroy');
    Route::post('/insumos/{insumoId}/movimentar', [InsumoController::class, 'movimentar'])->name('producao.insumos.movimentar');
});

Route::get('/gestao/badges', [GestaoController::class, 'badges'])->middleware('verificaEmpresa')->name('gestao.badges');

Route::prefix('gestao')->middleware(['verificaEmpresa', 'planoRecurso:financeiro'])->group(function () {
    Route::get('/indicadores', [GestaoController::class, 'indicadores'])->name('gestao.indicadores');
    Route::get('/alertas', [GestaoController::class, 'alertas'])->middleware('planoRecurso:alertas')->name('gestao.alertas');
    Route::post('/alertas/{id}/lido', [GestaoController::class, 'marcarAlertaLido'])->middleware('planoRecurso:alertas')->name('gestao.alertas.lido');
    Route::post('/alertas/ler-todos', [GestaoController::class, 'marcarTodosAlertasLidos'])->middleware('planoRecurso:alertas')->name('gestao.alertas.ler_todos');
});

Route::prefix('taplist')->middleware(['verificaEmpresa', 'planoRecurso:taplist'])->group(function () {
    Route::get('/', [TaplistController::class, 'index'])->name('taplist.index');
    Route::post('/', [TaplistController::class, 'store'])->name('taplist.store');
    Route::put('/{id}', [TaplistController::class, 'update'])->name('taplist.update');
    Route::delete('/{id}', [TaplistController::class, 'destroy'])->name('taplist.destroy');
});

Route::prefix('tap-iot')->middleware(['verificaEmpresa', 'planoRecurso:tap_iot'])->group(function () {
    Route::get('/', [TapIotController::class, 'index'])->name('tap_iot.index');
    Route::get('/conectar', [TapIotController::class, 'conectar'])->name('tap_iot.conectar');
    Route::get('/montagem', [TapIotController::class, 'montagem'])->name('tap_iot.montagem');
    Route::post('/{id}/montagem', [TapIotController::class, 'salvarMontagem'])->name('tap_iot.montagem.salvar');
    Route::post('/{id}/firmware', [TapIotController::class, 'baixarFirmware'])->name('tap_iot.firmware');
    Route::post('/', [TapIotController::class, 'store'])->name('tap_iot.store');
    Route::put('/{id}', [TapIotController::class, 'update'])->name('tap_iot.update');
    Route::post('/{id}/rotacionar-token', [TapIotController::class, 'rotacionarToken'])->name('tap_iot.rotacionar');
    Route::post('/{id}/codigo-pareamento', [TapIotController::class, 'gerarCodigoPareamento'])->name('tap_iot.pareamento');
    Route::get('/{id}/ping-status', [TapIotController::class, 'pingStatus'])->name('tap_iot.ping');
    Route::post('/{id}/calibrar', [TapIotController::class, 'calibrar'])->name('tap_iot.calibrar');
    Route::post('/{id}/liberar', [TapIotController::class, 'liberarManual'])->name('tap_iot.liberar');
    Route::post('/{id}/bloquear', [TapIotController::class, 'bloquearEmergencia'])->name('tap_iot.bloquear');
    Route::delete('/{id}', [TapIotController::class, 'destroy'])->name('tap_iot.destroy');
});

Route::get('/autoatendimento/{codigoHardware}', [TapIotController::class, 'autoatendimento'])->name('tap_iot.autoatendimento');
Route::post('/autoatendimento/{codigoHardware}', [TapIotController::class, 'iniciarAutoatendimento'])->name('tap_iot.iniciar');
Route::get('/autoatendimento/sessao/{codigoSessao}', [TapIotController::class, 'statusSessao'])->name('tap_iot.sessao.status');

Route::prefix('financeiro')->middleware(['verificaEmpresa', 'planoRecurso:financeiro', 'permissao:financeiro'])->group(function () {
    Route::get('/painel', [FinanceiroController::class, 'index'])->name('financeiro.painel');
    Route::post('/lancamentos', [FinanceiroController::class, 'lancarMovimentacao'])->name('financeiro.lancamentos.criar');
    Route::post('/lancamentos/{id}/estornar', [FinanceiroController::class, 'estornarMovimentacao'])->name('financeiro.lancamentos.estornar');
    Route::post('/lancamentos/{id}/conciliar', [FinanceiroController::class, 'conciliarMovimentacao'])->name('financeiro.lancamentos.conciliar');
    Route::post('/contas', [FinanceiroController::class, 'criarConta'])->name('financeiro.contas.criar');
    Route::post('/caixa/fechar', [FinanceiroController::class, 'fecharCaixa'])->name('financeiro.caixa.fechar');
    Route::post('/categorias', [FinanceiroController::class, 'criarCategoria'])->name('financeiro.categorias.criar');
    Route::post('/centros-custo', [FinanceiroController::class, 'criarCentroCusto'])->name('financeiro.centros_custo.criar');
    Route::post('/receber', [FinanceiroController::class, 'criarReceber'])->name('financeiro.receber.criar');
    Route::put('/receber/{id}', [FinanceiroController::class, 'editarReceber'])->name('financeiro.receber.editar');
    Route::delete('/receber/{id}', [FinanceiroController::class, 'excluirReceber'])->name('financeiro.receber.excluir');
    Route::post('/receber/{id}/baixar', [FinanceiroController::class, 'baixarReceber'])->name('financeiro.receber.baixar');
    Route::post('/receber/{id}/receber', [FinanceiroController::class, 'receberParcial'])->name('financeiro.receber.parcial');
    Route::post('/pagar', [FinanceiroController::class, 'criarPagar'])->name('financeiro.pagar.criar');
    Route::put('/pagar/{id}', [FinanceiroController::class, 'editarPagar'])->name('financeiro.pagar.editar');
    Route::delete('/pagar/{id}', [FinanceiroController::class, 'excluirPagar'])->name('financeiro.pagar.excluir');
    Route::post('/pagar/{id}/baixar', [FinanceiroController::class, 'baixarPagar'])->name('financeiro.pagar.baixar');
    Route::post('/pagar/{id}/pagar', [FinanceiroController::class, 'pagarParcial'])->name('financeiro.pagar.parcial');
    Route::post('/conciliar', [FinanceiroController::class, 'conciliar'])->name('financeiro.conciliar');
    Route::post('/conciliacao/extrato/{id}/status', [FinanceiroController::class, 'atualizarStatusConciliacao'])->name('financeiro.conciliacao.status');
    Route::get('/exportar/csv', [FinanceiroController::class, 'exportarCsv'])->name('financeiro.exportar.csv');
    Route::get('/exportar/pdf', [FinanceiroController::class, 'exportarPdf'])->name('financeiro.exportar.pdf');
});

Route::prefix('clientes')->middleware('verificaEmpresa')->group(function () {
    Route::get('/painel', [PainelController::class, 'clientes'])->name('clientes.painel');
    Route::get('/crm', [ClienteCrmController::class, 'index'])->name('clientes.crm');
    Route::post('/painel', [PainelController::class, 'criarCliente'])->name('clientes.criar');
    Route::put('/painel/{id}', [PainelController::class, 'editarCliente'])->name('clientes.editar');
    Route::delete('/painel/{id}', [PainelController::class, 'excluirCliente'])->name('clientes.excluir');
});

Route::prefix('produtos')->middleware('verificaEmpresa')->group(function () {
    Route::get('/painel', [PainelController::class, 'produtos'])->name('produtos.painel');
    Route::post('/painel', [PainelController::class, 'criarProduto'])->name('produtos.criar');
    Route::put('/painel/{id}', [PainelController::class, 'editarProduto'])->name('produtos.editar');
    Route::delete('/painel/{id}', [PainelController::class, 'excluirProduto'])->name('produtos.excluir');
});

Route::prefix('equipe')->middleware('verificaEmpresa')->group(function () {
    Route::get('/painel', [PainelController::class, 'equipe'])->name('equipe.painel');
    Route::post('/painel', [PainelController::class, 'criarMembroEquipe'])->name('equipe.criar');
    Route::put('/painel/{id}', [PainelController::class, 'editarMembroEquipe'])->name('equipe.editar');
    Route::post('/painel/{id}/toggle', [PainelController::class, 'toggleMembroEquipe'])->name('equipe.toggle');
    Route::delete('/painel/{id}', [PainelController::class, 'excluirMembroEquipe'])->name('equipe.excluir');
});

Route::prefix('backup')->middleware('verificaEmpresa')->group(function () {
    Route::get('/', [BackupController::class, 'index'])->name('backup.index');
    Route::post('/exportar', [BackupController::class, 'exportar'])->name('backup.exportar');
    Route::get('/{id}/baixar', [BackupController::class, 'baixar'])->name('backup.baixar');
    Route::post('/importar', [BackupController::class, 'importar'])->name('backup.importar');
    Route::post('/{id}/restaurar', [BackupController::class, 'restaurarSnapshot'])->name('backup.restaurar');
});

Route::prefix('revendedores')->middleware(['verificaEmpresa', 'planoRecurso:revendedores'])->group(function () {
    Route::get('/painel', [PainelController::class, 'revendedores'])->name('revendedores.painel');
    Route::post('/tabelas', [PortalRevendedorController::class, 'criarTabela'])->name('revendedores.tabelas.criar');
    Route::put('/tabelas/{id}', [PortalRevendedorController::class, 'editarTabela'])->name('revendedores.tabelas.editar');
    Route::delete('/tabelas/{id}', [PortalRevendedorController::class, 'excluirTabela'])->name('revendedores.tabelas.excluir');
    Route::post('/', [PortalRevendedorController::class, 'criarRevendedor'])->name('revendedores.criar');
    Route::put('/{id}', [PortalRevendedorController::class, 'editarRevendedor'])->name('revendedores.editar');
    Route::delete('/{id}', [PortalRevendedorController::class, 'excluirRevendedor'])->name('revendedores.excluir');
    Route::post('/pedidos/{pedidoId}/status', [PortalRevendedorController::class, 'atualizarStatusPedido'])->name('revendedores.pedidos.status');
});

Route::get('/revendedor/{token}', [PortalRevendedorController::class, 'portal'])->name('revendedor.portal');
Route::post('/revendedor/{token}/pedidos', [PortalRevendedorController::class, 'fazerPedido'])->name('revendedor.pedidos.criar');
Route::post('/revendedor/{token}/recomprar/{pedidoId}', [PortalRevendedorController::class, 'recomprar'])->name('revendedor.recomprar');

Route::prefix('admin')->middleware('verificaEmpresa')->group(function () {
    Route::get('/', [PainelController::class, 'admin'])->name('admin.index');
    Route::get('/whatsapp', [PainelController::class, 'adminWhatsapp'])->name('admin.whatsapp');
    Route::post('/whatsapp/api', [WhatsappAutomacaoController::class, 'salvarApi'])->name('admin.whatsapp.api');
    Route::put('/whatsapp/templates/{id}', [WhatsappAutomacaoController::class, 'salvarTemplate'])->name('admin.whatsapp.template');
    Route::post('/whatsapp/testar', [WhatsappAutomacaoController::class, 'testarDisparo'])->name('admin.whatsapp.testar');
    Route::post('/whatsapp/executar-regua', [WhatsappAutomacaoController::class, 'executarRegua'])->name('admin.whatsapp.regua');
    Route::post('/whatsapp/disparos/{id}/reenviar', [WhatsappAutomacaoController::class, 'reenviarDisparo'])->name('admin.whatsapp.reenviar');
    Route::post('/configuracoes/whatsapp', [PainelController::class, 'adminSalvarWhatsapp'])->name('admin.config.whatsapp');
    Route::post('/migrar', [PainelController::class, 'adminMigrar'])->name('admin.migrar');
    Route::post('/impersonar/{empresaId}', [PainelController::class, 'adminImpersonar'])->name('admin.impersonar');
    Route::post('/sair-impersonacao', [PainelController::class, 'adminSairImpersonacao'])->name('admin.sair_impersonacao');
    Route::post('/cervejarias', [PainelController::class, 'adminCriarCervejaria'])->name('admin.cervejarias.criar');
    Route::put('/cervejarias/{id}', [PainelController::class, 'adminEditarCervejaria'])->name('admin.cervejarias.editar');
    Route::delete('/cervejarias/{id}', [PainelController::class, 'adminExcluirCervejaria'])->name('admin.cervejarias.excluir');
    Route::post('/cervejarias/{id}/toggle-status', [PainelController::class, 'adminToggleStatusCervejaria'])->name('admin.cervejarias.toggle');
    Route::post('/cervejarias/{id}/validar-fiscal', [PainelController::class, 'adminValidarFiscal'])->name('admin.cervejarias.fiscal');
    Route::post('/gateways', [AdminBillingController::class, 'salvarGateway'])->name('admin.gateways.salvar');
    Route::delete('/gateways/{id}', [AdminBillingController::class, 'excluirGateway'])->name('admin.gateways.excluir');
    Route::post('/planos', [AdminBillingController::class, 'salvarPlano'])->name('admin.planos.salvar');
    Route::post('/planos/seed-padrao', [AdminBillingController::class, 'seedPlanosPadrao'])->name('admin.planos.seed');
    Route::put('/planos/{id}', [AdminBillingController::class, 'editarPlano'])->name('admin.planos.editar');
    Route::post('/planos/{id}/toggle', [AdminBillingController::class, 'togglePlano'])->name('admin.planos.toggle');
    Route::delete('/planos/{id}', [AdminBillingController::class, 'excluirPlano'])->name('admin.planos.excluir');
    Route::post('/assinaturas', [AdminBillingController::class, 'contratarAssinatura'])->name('admin.assinaturas.contratar');

    Route::get('/financeiro', [AdminFinanceiroController::class, 'index'])->name('admin.financeiro.index');
    Route::post('/financeiro/assinaturas/{assinaturaId}/carencia', [AdminFinanceiroController::class, 'concederCarencia'])->name('admin.financeiro.carencia');
    Route::post('/financeiro/assinaturas/{assinaturaId}/status', [AdminFinanceiroController::class, 'alterarStatusAssinatura'])->name('admin.financeiro.status');
    Route::post('/financeiro/assinaturas/{assinaturaId}/reprocessar', [AdminFinanceiroController::class, 'reprocessarCobranca'])->name('admin.financeiro.reprocessar');
    Route::post('/financeiro/faturas/{faturaId}/pagar-manual', [AdminFinanceiroController::class, 'registrarPagamentoManual'])->name('admin.financeiro.pagar_manual');
    Route::post('/financeiro/cupons', [AdminFinanceiroController::class, 'salvarCupom'])->name('admin.financeiro.cupons.salvar');
    Route::post('/financeiro/cupons/{id}/toggle', [AdminFinanceiroController::class, 'toggleCupom'])->name('admin.financeiro.cupons.toggle');
    Route::delete('/financeiro/cupons/{id}', [AdminFinanceiroController::class, 'excluirCupom'])->name('admin.financeiro.cupons.excluir');

    Route::get('/marketing', [AdminMarketingController::class, 'index'])->name('admin.marketing.index');
    Route::post('/marketing/leads/{id}/status', [AdminMarketingController::class, 'atualizarStatusLead'])->name('admin.marketing.leads.status');
    Route::post('/marketing/leads/{id}/converter', [AdminMarketingController::class, 'converterLead'])->name('admin.marketing.leads.converter');
    Route::delete('/marketing/leads/{id}', [AdminMarketingController::class, 'excluirLead'])->name('admin.marketing.leads.excluir');
    Route::post('/marketing/campanhas', [AdminMarketingController::class, 'criarCampanha'])->name('admin.marketing.campanhas.criar');
    Route::post('/marketing/campanhas/{id}/disparar', [AdminMarketingController::class, 'dispararCampanha'])->name('admin.marketing.campanhas.disparar');
    Route::delete('/marketing/campanhas/{id}', [AdminMarketingController::class, 'excluirCampanha'])->name('admin.marketing.campanhas.excluir');

    Route::get('/solicitacoes', [AdminSolicitacoesController::class, 'index'])->name('admin.solicitacoes.index');
    Route::post('/solicitacoes/{id}/aprovar', [AdminSolicitacoesController::class, 'aprovar'])->name('admin.solicitacoes.aprovar');
    Route::post('/solicitacoes/{id}/confirmar-pagamento', [AdminSolicitacoesController::class, 'confirmarPagamento'])->name('admin.solicitacoes.confirmar_pagamento');
    Route::post('/solicitacoes/{id}/recusar', [AdminSolicitacoesController::class, 'recusar'])->name('admin.solicitacoes.recusar');
    Route::delete('/solicitacoes/{id}', [AdminSolicitacoesController::class, 'excluir'])->name('admin.solicitacoes.excluir');
    Route::post('/solicitacoes/bloqueios/{id}/liberar', [AdminSolicitacoesController::class, 'liberarExcecaoBloqueio'])->name('admin.solicitacoes.bloqueios.liberar');

    Route::get('/iot-hardware', [AdminHardwareIotController::class, 'index'])->name('admin.iot_hardware.index');
    Route::post('/iot-hardware/firmware', [AdminHardwareIotController::class, 'gerarFirmware'])->name('admin.iot_hardware.firmware');

    Route::get('/chat', [AdminChatController::class, 'index'])->name('admin.chat.index');
    Route::post('/chat/{id}/responder', [AdminChatController::class, 'responder'])->name('admin.chat.responder');
    Route::post('/chat/{id}/status', [AdminChatController::class, 'alterarStatus'])->name('admin.chat.status');
    Route::post('/chat/alertas/ler-todos', [AdminChatController::class, 'lerTodosAlertas'])->name('admin.chat.alertas.ler_todos');
    Route::delete('/chat/{id}', [AdminChatController::class, 'excluir'])->name('admin.chat.excluir');

    Route::get('/backups', [AdminBackupController::class, 'index'])->name('admin.backups.index');
    Route::post('/backups/exportar-plataforma', [AdminBackupController::class, 'exportarPlataforma'])->name('admin.backups.exportar_plataforma');
    Route::post('/backups/exportar-tenant', [AdminBackupController::class, 'exportarTenant'])->name('admin.backups.exportar_tenant');
    Route::get('/backups/{id}/baixar', [AdminBackupController::class, 'baixar'])->name('admin.backups.baixar');
    Route::post('/backups/importar-plataforma', [AdminBackupController::class, 'importarPlataforma'])->name('admin.backups.importar_plataforma');
    Route::post('/backups/{id}/restaurar', [AdminBackupController::class, 'restaurarSnapshot'])->name('admin.backups.restaurar');
});

Route::post('/webhooks/billing/{provedor}', [AdminBillingController::class, 'webhook'])->name('webhooks.billing');
Route::post('/webhooks/whatsapp/{token}', [WhatsappAutomacaoController::class, 'webhookLead'])->name('webhooks.whatsapp');
Route::get('/api/cron/whatsapp-automacao', [WhatsappAutomacaoController::class, 'cronRegua'])->name('cron.whatsapp');

Route::prefix('api/v1')->middleware('apiToken')->group(function () {
    Route::get('/ativos-fora', [ApiMobileController::class, 'ativosFora']);
    Route::post('/qr/{codigo}', [ApiMobileController::class, 'movimentarQr']);
});

Route::post('/api/iot/v1/parear', [Esp32IotController::class, 'parear']);

Route::prefix('api/iot/v1')->middleware('esp32Device')->group(function () {
    Route::get('/status', [Esp32IotController::class, 'status']);
    Route::post('/consumo', [Esp32IotController::class, 'consumo']);
});
