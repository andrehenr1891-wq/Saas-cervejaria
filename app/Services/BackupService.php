<?php

namespace App\Services;

use App\Models\Empresa;
use App\Models\SaasBackup;
use App\Support\TenantContext;
use App\Support\TenantStorage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class BackupService
{
    public const VERSAO_SCHEMA = 1;

    /**
     * Tabelas de negócio isoladas por empresa_id (ordem pai -> filho).
     */
    public const TENANT_TABLES = [
        'filiais',
        'usuarios',
        'clientes',
        'fornecedores',
        'produtos',
        'insumos_estoque',
        'movimentacoes_insumos',
        'fichas_tecnicas_cerveja',
        'insumos_ficha_tecnica',
        'ordens_producao',
        'etapas_producao',
        'lotes',
        'rastreios_insumo_lote',
        'barris',
        'chopeiras',
        'manutencoes_chopeiras',
        'acessorios',
        'pedidos_evento',
        'itens_pedido_evento',
        'movimentacoes_ativos',
        'comissoes_evento',
        'tabelas_preco_revenda',
        'itens_tabela_revenda',
        'revendedores',
        'pedidos_revenda',
        'conta_pagars',
        'conta_recebers',
        'conciliacoes_bancarias',
        'site_configs',
        'site_banners',
        'site_galerias',
        'site_pontos_venda',
        'site_depoimentos',
        'site_solicitacoes',
        'dominios',
        'taplist_torneiras',
        'esp32_dispositivos',
        'esp32_sessoes_consumo',
        'agenda_compromissos',
        'tenant_alertas',
    ];

    /**
     * Tabelas globais da plataforma (Super Admin).
     */
    public const PLATFORM_TABLES = [
        'planos',
        'gateway_configs',
        'saas_cupons',
        'saas_leads',
        'saas_campanhas',
        'saas_pedidos_adesao',
        'saas_chat_conversas',
        'saas_chat_mensagens',
        'saas_admin_alertas',
        'empresas',
        'plano_empresa',
        'assinaturas',
        'faturas_assinatura',
    ];

    private const FK_REMAP_RULES = [
        'movimentacoes_insumos' => ['insumo_id' => 'insumos_estoque'],
        'insumos_ficha_tecnica' => ['ficha_tecnica_id' => 'fichas_tecnicas_cerveja', 'insumo_id' => 'insumos_estoque'],
        'ordens_producao' => ['ficha_tecnica_id' => 'fichas_tecnicas_cerveja', 'lote_id' => 'lotes'],
        'etapas_producao' => ['ordem_producao_id' => 'ordens_producao'],
        'rastreios_insumo_lote' => ['ordem_producao_id' => 'ordens_producao', 'lote_id' => 'lotes', 'insumo_id' => 'insumos_estoque'],
        'barris' => ['lote_id' => 'lotes'],
        'manutencoes_chopeiras' => ['chopeira_id' => 'chopeiras'],
        'pedidos_evento' => ['cliente_id' => 'clientes'],
        'itens_pedido_evento' => ['pedido_evento_id' => 'pedidos_evento', 'produto_id' => 'produtos', 'barril_id' => 'barris', 'chopeira_id' => 'chopeiras'],
        'movimentacoes_ativos' => ['pedido_evento_id' => 'pedidos_evento', 'barril_id' => 'barris', 'chopeira_id' => 'chopeiras'],
        'comissoes_evento' => ['pedido_evento_id' => 'pedidos_evento'],
        'itens_tabela_revenda' => ['tabela_preco_id' => 'tabelas_preco_revenda', 'produto_id' => 'produtos'],
        'revendedores' => ['tabela_preco_id' => 'tabelas_preco_revenda'],
        'pedidos_revenda' => ['revendedor_id' => 'revendedores'],
        'esp32_sessoes_consumo' => ['dispositivo_id' => 'esp32_dispositivos', 'lote_id' => 'lotes'],
        'saas_chat_mensagens' => ['conversa_id' => 'saas_chat_conversas'],
        'faturas_assinatura' => ['assinatura_id' => 'assinaturas'],
    ];

    public function exportarTenant(int $empresaId, string $origem = 'manual', ?int $usuarioId = null): SaasBackup
    {
        $dados = [];
        $contagens = [];

        if (Schema::hasTable('empresas')) {
            $empRows = DB::table('empresas')->where('id', $empresaId)->get()->map(fn ($r) => (array) $r)->all();
            $dados['empresas'] = $empRows;
            $contagens['empresas'] = count($empRows);
        }

        foreach (self::TENANT_TABLES as $tabela) {
            if (!Schema::hasTable($tabela) || !Schema::hasColumn($tabela, 'empresa_id')) {
                continue;
            }
            $rows = DB::table($tabela)->where('empresa_id', $empresaId)->get()->map(function ($r) use ($tabela) {
                $arr = (array) $r;
                if ($tabela === 'usuarios') {
                    unset($arr['two_factor_secret']);
                }
                return $arr;
            })->all();
            $dados[$tabela] = $rows;
            $contagens[$tabela] = count($rows);
        }

        $manifesto = [
            'sistema' => 'LughBier',
            'versao_schema' => self::VERSAO_SCHEMA,
            'escopo' => 'tenant',
            'empresa_id' => $empresaId,
            'origem' => $origem,
            'gerado_em' => now()->toIso8601String(),
            'contagens' => $contagens,
        ];

        $json = $this->empacotarJson($manifesto, $dados);
        $checksum = $this->calcularChecksum($manifesto, $dados);
        $filename = "backup_tenant_{$empresaId}_" . now()->format('Ymd_His') . '_' . Str::random(6) . '.json';

        $path = app(TenantContext::class)->runAs($empresaId, function () use ($json, $filename) {
            return TenantStorage::put('backups', $json, $filename);
        });

        $backup = SaasBackup::create([
            'empresa_id' => $empresaId,
            'usuario_id' => $usuarioId,
            'escopo' => 'tenant',
            'origem' => $origem,
            'arquivo_path' => $path,
            'tamanho_bytes' => strlen($json),
            'checksum_sha256' => $checksum,
            'resumo_tabelas' => $contagens,
            'status' => 'concluido',
        ]);

        AuditService::registrar('backup_tenant_exportado', $usuarioId, $empresaId, 'saas_backups', $backup->id);

        return $backup;
    }

    public function exportarPlataforma(string $origem = 'manual', ?int $usuarioId = null): SaasBackup
    {
        $dados = [];
        $contagens = [];

        foreach (array_unique(array_merge(self::PLATFORM_TABLES, self::TENANT_TABLES)) as $tabela) {
            if (!Schema::hasTable($tabela)) {
                continue;
            }
            $rows = DB::table($tabela)->get()->map(function ($r) use ($tabela) {
                $arr = (array) $r;
                if ($tabela === 'gateway_configs') {
                    unset($arr['credenciais_criptografadas']);
                }
                if ($tabela === 'usuarios') {
                    unset($arr['two_factor_secret']);
                }
                return $arr;
            })->all();
            $dados[$tabela] = $rows;
            $contagens[$tabela] = count($rows);
        }

        $manifesto = [
            'sistema' => 'LughBier',
            'versao_schema' => self::VERSAO_SCHEMA,
            'escopo' => 'plataforma',
            'empresa_id' => null,
            'origem' => $origem,
            'gerado_em' => now()->toIso8601String(),
            'contagens' => $contagens,
        ];

        $json = $this->empacotarJson($manifesto, $dados);
        $checksum = $this->calcularChecksum($manifesto, $dados);
        $filename = 'backup_plataforma_' . now()->format('Ymd_His') . '_' . Str::random(6) . '.json';

        $platformEmpresaId = (int) (Empresa::where('eh_plataforma', true)->value('id') ?: Empresa::value('id') ?: 1);
        $path = app(TenantContext::class)->runAs($platformEmpresaId, function () use ($json, $filename) {
            return TenantStorage::put('backups', $json, $filename);
        });

        $backup = SaasBackup::create([
            'empresa_id' => null,
            'usuario_id' => $usuarioId,
            'escopo' => 'plataforma',
            'origem' => $origem,
            'arquivo_path' => $path,
            'tamanho_bytes' => strlen($json),
            'checksum_sha256' => $checksum,
            'resumo_tabelas' => $contagens,
            'status' => 'concluido',
        ]);

        AuditService::registrar('backup_plataforma_exportado', $usuarioId, null, 'saas_backups', $backup->id);

        return $backup;
    }

    public function lerArquivoBackup(SaasBackup $backup): string
    {
        $tenantId = $backup->empresa_id
            ?: (int) (Empresa::where('eh_plataforma', true)->value('id') ?: Empresa::value('id') ?: 1);

        return app(TenantContext::class)->runAs($tenantId, function () use ($backup) {
            return TenantStorage::get($backup->arquivo_path);
        });
    }

    public function validarEDecodificar(string $conteudoBruto, ?string $escopoEsperado = null): array
    {
        if (str_starts_with($conteudoBruto, "\x1f\x8b")) {
            $descompactado = @gzdecode($conteudoBruto);
            if ($descompactado === false) {
                throw new \DomainException('Falha ao descompactar arquivo .gz de backup.');
            }
            $conteudoBruto = $descompactado;
        }

        $pacote = json_decode($conteudoBruto, true);
        if (!is_array($pacote) || !isset($pacote['manifesto'], $pacote['dados'], $pacote['checksum_sha256'])) {
            throw new \DomainException('Estrutura do arquivo de backup inválida.');
        }

        $esperado = $this->calcularChecksum($pacote['manifesto'], $pacote['dados']);
        if (!hash_equals($esperado, (string) $pacote['checksum_sha256'])) {
            throw new \DomainException('Arquivo de backup adulterado ou corrompido (checksum SHA-256 inválido).');
        }

        if ($escopoEsperado !== null && ($pacote['manifesto']['escopo'] ?? '') !== $escopoEsperado) {
            throw new \DomainException("Escopo de backup incompatível. Esperado: {$escopoEsperado}.");
        }

        return $pacote;
    }

    public function dryRun(string $conteudoBruto, ?string $escopoEsperado = null): array
    {
        $pacote = $this->validarEDecodificar($conteudoBruto, $escopoEsperado);
        $contagens = [];
        $total = 0;

        foreach ($pacote['dados'] as $tabela => $rows) {
            $cnt = is_array($rows) ? count($rows) : 0;
            $contagens[$tabela] = $cnt;
            $total += $cnt;
        }

        return [
            'manifesto' => $pacote['manifesto'],
            'checksum_sha256' => $pacote['checksum_sha256'],
            'contagens' => $contagens,
            'total_registros' => $total,
        ];
    }

    public function importarTenant(int $empresaId, string $conteudoBruto, string $modo = 'mesclar', ?int $usuarioId = null): array
    {
        $pacote = $this->validarEDecodificar($conteudoBruto, 'tenant');

        // Snapshot automático pré-restauração antes de alterar dados
        $this->exportarTenant($empresaId, 'pre_restauracao', $usuarioId);

        $idMap = [];
        $inseridos = 0;

        DB::transaction(function () use ($empresaId, $pacote, $modo, $usuarioId, &$idMap, &$inseridos) {
            if ($modo === 'restaurar') {
                foreach (array_reverse(self::TENANT_TABLES) as $tabela) {
                    if (!Schema::hasTable($tabela) || !Schema::hasColumn($tabela, 'empresa_id')) {
                        continue;
                    }
                    $q = DB::table($tabela)->where('empresa_id', $empresaId);
                    if ($tabela === 'usuarios' && $usuarioId) {
                        $q->where('id', '!=', $usuarioId);
                    }
                    $q->delete();
                }
            }

            foreach (self::TENANT_TABLES as $tabela) {
                $rows = $pacote['dados'][$tabela] ?? [];
                if (!is_array($rows) || empty($rows) || !Schema::hasTable($tabela)) {
                    continue;
                }

                $colunas = Schema::getColumnListing($tabela);
                $fkRules = self::FK_REMAP_RULES[$tabela] ?? [];

                foreach ($rows as $row) {
                    if (!is_array($row)) {
                        continue;
                    }

                    $oldId = $row['id'] ?? null;
                    unset($row['id']);

                    // Regra de ouro multi-tenant: força sempre o empresa_id autenticado
                    if (in_array('empresa_id', $colunas, true)) {
                        $row['empresa_id'] = $empresaId;
                    }

                    foreach ($fkRules as $fkCol => $tabelaPai) {
                        if (!empty($row[$fkCol]) && isset($idMap[$tabelaPai][$row[$fkCol]])) {
                            $row[$fkCol] = $idMap[$tabelaPai][$row[$fkCol]];
                        }
                    }

                    $row = array_intersect_key($row, array_flip($colunas));
                    $row = $this->normalizarLinhaParaInsert($tabela, $row, $colunas);

                    if ($tabela === 'usuarios' && !empty($row['login'])) {
                        $existe = DB::table('usuarios')->where('login', $row['login'])->first();
                        if ($existe) {
                            $idMap[$tabela][$oldId] = $existe->id;
                            continue;
                        }
                    }

                    if ($tabela === 'dominios' && !empty($row['host'])) {
                        $existe = DB::table('dominios')->where('host', $row['host'])->first();
                        if ($existe) {
                            $idMap[$tabela][$oldId] = $existe->id;
                            continue;
                        }
                    }

                    if ($tabela === 'site_configs') {
                        $existe = DB::table('site_configs')->where('empresa_id', $empresaId)->first();
                        if ($existe) {
                            unset($row['slug']);
                            DB::table('site_configs')->where('id', $existe->id)->update($row);
                            $idMap[$tabela][$oldId] = $existe->id;
                            $inseridos++;
                            continue;
                        }
                        if (!empty($row['slug']) && DB::table('site_configs')->where('slug', $row['slug'])->exists()) {
                            $row['slug'] = $row['slug'] . '-' . Str::lower(Str::random(4));
                        }
                    }

                    if ($tabela === 'esp32_dispositivos' && !empty($row['codigo_hardware'])) {
                        $existe = DB::table('esp32_dispositivos')->where('codigo_hardware', $row['codigo_hardware'])->first();
                        if ($existe) {
                            $idMap[$tabela][$oldId] = $existe->id;
                            continue;
                        }
                    }

                    $newId = DB::table($tabela)->insertGetId($row);
                    if ($oldId !== null) {
                        $idMap[$tabela][$oldId] = $newId;
                    }
                    $inseridos++;
                }
            }
        });

        AuditService::registrar('backup_tenant_importado', $usuarioId, $empresaId, 'saas_backups', null, [
            'modo' => $modo,
            'registros' => $inseridos,
        ]);

        return ['registros_processados' => $inseridos, 'modo' => $modo];
    }

    public function importarPlataforma(string $conteudoBruto, ?int $usuarioId = null): array
    {
        $pacote = $this->validarEDecodificar($conteudoBruto, 'plataforma');

        $this->exportarPlataforma('pre_restauracao', $usuarioId);

        $idMap = [];
        $inseridos = 0;

        DB::transaction(function () use ($pacote, &$idMap, &$inseridos) {
            // Restaura planos por slug
            foreach ($pacote['dados']['planos'] ?? [] as $row) {
                $oldId = $row['id'] ?? null;
                unset($row['id']);
                $colunas = Schema::getColumnListing('planos');
                $row = $this->normalizarLinhaParaInsert('planos', array_intersect_key($row, array_flip($colunas)), $colunas);
                $slug = $row['slug'] ?? null;
                $existe = $slug ? DB::table('planos')->where('slug', $slug)->first() : null;
                if ($existe) {
                    DB::table('planos')->where('id', $existe->id)->update($row);
                    $idMap['planos'][$oldId] = $existe->id;
                } else {
                    $idMap['planos'][$oldId] = DB::table('planos')->insertGetId($row);
                }
                $inseridos++;
            }

            // Restaura cupons, leads, campanhas e empresas faltantes
            foreach (['saas_cupons', 'saas_leads', 'saas_campanhas'] as $tabela) {
                if (!Schema::hasTable($tabela)) {
                    continue;
                }
                $colunas = Schema::getColumnListing($tabela);
                foreach ($pacote['dados'][$tabela] ?? [] as $row) {
                    $oldId = $row['id'] ?? null;
                    unset($row['id']);
                    if ($tabela === 'saas_cupons' && !empty($row['codigo']) && DB::table('saas_cupons')->where('codigo', $row['codigo'])->exists()) {
                        continue;
                    }
                    $row = $this->normalizarLinhaParaInsert($tabela, array_intersect_key($row, array_flip($colunas)), $colunas);
                    $idMap[$tabela][$oldId] = DB::table($tabela)->insertGetId($row);
                    $inseridos++;
                }
            }

            if (Schema::hasTable('empresas')) {
                $colunas = Schema::getColumnListing('empresas');
                foreach ($pacote['dados']['empresas'] ?? [] as $row) {
                    $oldId = $row['id'] ?? null;
                    unset($row['id']);
                    $existe = !empty($row['cpf_cnpj']) ? DB::table('empresas')->where('cpf_cnpj', $row['cpf_cnpj'])->first() : null;
                    if ($existe) {
                        $idMap['empresas'][$oldId] = $existe->id;
                        continue;
                    }
                    $row = $this->normalizarLinhaParaInsert('empresas', array_intersect_key($row, array_flip($colunas)), $colunas);
                    $idMap['empresas'][$oldId] = DB::table('empresas')->insertGetId($row);
                    $inseridos++;
                }
            }

            foreach (self::TENANT_TABLES as $tabela) {
                if (!Schema::hasTable($tabela)) {
                    continue;
                }
                $colunas = Schema::getColumnListing($tabela);
                $fkRules = self::FK_REMAP_RULES[$tabela] ?? [];
                foreach ($pacote['dados'][$tabela] ?? [] as $row) {
                    $oldId = $row['id'] ?? null;
                    unset($row['id']);
                    if (!empty($row['empresa_id']) && isset($idMap['empresas'][$row['empresa_id']])) {
                        $row['empresa_id'] = $idMap['empresas'][$row['empresa_id']];
                    }
                    foreach ($fkRules as $fkCol => $tabelaPai) {
                        if (!empty($row[$fkCol]) && isset($idMap[$tabelaPai][$row[$fkCol]])) {
                            $row[$fkCol] = $idMap[$tabelaPai][$row[$fkCol]];
                        }
                    }
                    if ($tabela === 'usuarios' && !empty($row['login']) && DB::table('usuarios')->where('login', $row['login'])->exists()) {
                        continue;
                    }
                    if ($tabela === 'site_configs' && !empty($row['empresa_id']) && DB::table('site_configs')->where('empresa_id', $row['empresa_id'])->exists()) {
                        continue;
                    }
                    if ($tabela === 'dominios' && !empty($row['host']) && DB::table('dominios')->where('host', $row['host'])->exists()) {
                        continue;
                    }
                    $row = $this->normalizarLinhaParaInsert($tabela, array_intersect_key($row, array_flip($colunas)), $colunas);
                    $newId = DB::table($tabela)->insertGetId($row);
                    if ($oldId !== null) {
                        $idMap[$tabela][$oldId] = $newId;
                    }
                    $inseridos++;
                }
            }
        });

        AuditService::registrar('backup_plataforma_importado', $usuarioId, null, 'saas_backups', null, [
            'registros' => $inseridos,
        ]);

        return ['registros_processados' => $inseridos];
    }

    private function normalizarLinhaParaInsert(string $tabela, array $row, array $colunas): array
    {
        foreach ($row as $k => $v) {
            if (is_array($v)) {
                $row[$k] = json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }
        }
        if (in_array('created_at', $colunas, true) && empty($row['created_at'])) {
            $row['created_at'] = now();
        }
        if (in_array('updated_at', $colunas, true) && empty($row['updated_at'])) {
            $row['updated_at'] = now();
        }
        return $row;
    }

    private function calcularChecksum(array $manifesto, array $dados): string
    {
        return hash('sha256', json_encode(['manifesto' => $manifesto, 'dados' => $dados], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    private function empacotarJson(array $manifesto, array $dados): string
    {
        return json_encode([
            'manifesto' => $manifesto,
            'dados' => $dados,
            'checksum_sha256' => $this->calcularChecksum($manifesto, $dados),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    }
}