<?php

namespace App\Http\Controllers;

use App\Models\SaasBackup;
use App\Services\BackupService;
use App\Support\TenantContext;
use Illuminate\Http\Request;

class BackupController extends Controller
{
    public function index(Request $request)
    {
        $empresaId = (int) app(TenantContext::class)->empresaId();
        $backups = SaasBackup::where('empresa_id', $empresaId)
            ->where('escopo', 'tenant')
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        $preview = session('backup_preview');

        return view('backup.index', compact('backups', 'preview'));
    }

    public function exportar(Request $request, BackupService $service)
    {
        $empresaId = (int) app(TenantContext::class)->empresaId();
        $backup = $service->exportarTenant($empresaId, 'manual', get_id_user());
        $conteudo = $service->lerArquivoBackup($backup);

        if ($request->boolean('download', true)) {
            $nome = 'lughbier_backup_cervejaria_' . $empresaId . '_' . now()->format('Ymd_His') . '.json';
            return response($conteudo, 200, [
                'Content-Type' => 'application/json; charset=utf-8',
                'Content-Disposition' => "attachment; filename=\"{$nome}\"",
            ]);
        }

        return back()->with('flash_sucesso', 'Backup completo gerado e salvo com segurança!');
    }

    public function baixar(int $id, BackupService $service)
    {
        $empresaId = (int) app(TenantContext::class)->empresaId();
        $backup = SaasBackup::where('empresa_id', $empresaId)
            ->where('escopo', 'tenant')
            ->findOrFail($id);

        $conteudo = $service->lerArquivoBackup($backup);
        $nome = 'lughbier_backup_' . $backup->id . '.json';

        return response($conteudo, 200, [
            'Content-Type' => 'application/json; charset=utf-8',
            'Content-Disposition' => "attachment; filename=\"{$nome}\"",
        ]);
    }

    public function importar(Request $request, BackupService $service)
    {
        $request->validate([
            'arquivo' => ['required', 'file', 'max:20480'],
            'modo' => ['required', 'in:mesclar,restaurar'],
            'acao' => ['nullable', 'in:preview,importar'],
        ]);

        $conteudo = (string) file_get_contents($request->file('arquivo')->getRealPath());

        try {
            if ($request->input('acao') === 'preview') {
                $preview = $service->dryRun($conteudo, 'tenant');
                return back()->with('backup_preview', $preview)->with('flash_sucesso', 'Pré-visualização validada! Confira os dados abaixo.');
            }

            $res = $service->importarTenant((int) app(TenantContext::class)->empresaId(), $conteudo, $request->input('modo', 'mesclar'), get_id_user());
            return back()->with('flash_sucesso', "Backup importado com sucesso! {$res['registros_processados']} registro(s) processado(s). Um snapshot pré-restauração foi salvo.");
        } catch (\Throwable $e) {
            return back()->withErrors(['arquivo' => $e->getMessage()]);
        }
    }

    public function restaurarSnapshot(int $id, BackupService $service)
    {
        $empresaId = (int) app(TenantContext::class)->empresaId();
        $backup = SaasBackup::where('empresa_id', $empresaId)
            ->where('escopo', 'tenant')
            ->findOrFail($id);

        $conteudo = $service->lerArquivoBackup($backup);
        $res = $service->importarTenant($empresaId, $conteudo, 'restaurar', get_id_user());

        return back()->with('flash_sucesso', "Snapshot #{$backup->id} restaurado! {$res['registros_processados']} registro(s) recuperado(s).");
    }
}