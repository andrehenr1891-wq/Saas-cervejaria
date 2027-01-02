<?php

namespace App\Http\Controllers;

use App\Models\Empresa;
use App\Models\SaasBackup;
use App\Services\BackupService;
use Illuminate\Http\Request;

class AdminBackupController extends Controller
{
    private function assertSuperAdmin(): void
    {
        $usr = session('user_logged');
        if (!$usr || empty($usr['super'])) {
            abort(403, 'Acesso restrito ao Super Admin.');
        }
    }

    public function index()
    {
        $this->assertSuperAdmin();

        $backups = SaasBackup::orderByDesc('id')->limit(30)->get();
        $empresas = Empresa::clientes()->orderBy('nome_fantasia')->get();
        $preview = session('admin_backup_preview');

        return view('admin.backups', compact('backups', 'empresas', 'preview'));
    }

    public function exportarPlataforma(Request $request, BackupService $service)
    {
        $this->assertSuperAdmin();
        $backup = $service->exportarPlataforma('manual', get_id_user());
        $conteudo = $service->lerArquivoBackup($backup);

        if ($request->boolean('download', true)) {
            $nome = 'lughbier_backup_plataforma_' . now()->format('Ymd_His') . '.json';
            return response($conteudo, 200, [
                'Content-Type' => 'application/json; charset=utf-8',
                'Content-Disposition' => "attachment; filename=\"{$nome}\"",
            ]);
        }

        return back()->with('flash_sucesso', 'Backup global da plataforma gerado com sucesso!');
    }

    public function exportarTenant(Request $request, BackupService $service)
    {
        $this->assertSuperAdmin();
        $dados = $request->validate(['empresa_id' => ['required', 'integer', 'exists:empresas,id']]);
        $backup = $service->exportarTenant((int) $dados['empresa_id'], 'manual', get_id_user());
        $conteudo = $service->lerArquivoBackup($backup);

        $nome = 'lughbier_backup_cervejaria_' . $dados['empresa_id'] . '_' . now()->format('Ymd_His') . '.json';
        return response($conteudo, 200, [
            'Content-Type' => 'application/json; charset=utf-8',
            'Content-Disposition' => "attachment; filename=\"{$nome}\"",
        ]);
    }

    public function baixar(int $id, BackupService $service)
    {
        $this->assertSuperAdmin();
        $backup = SaasBackup::findOrFail($id);
        $conteudo = $service->lerArquivoBackup($backup);
        $nome = "lughbier_backup_{$backup->escopo}_{$backup->id}.json";

        return response($conteudo, 200, [
            'Content-Type' => 'application/json; charset=utf-8',
            'Content-Disposition' => "attachment; filename=\"{$nome}\"",
        ]);
    }

    public function importarPlataforma(Request $request, BackupService $service)
    {
        $this->assertSuperAdmin();
        $request->validate([
            'arquivo' => ['required', 'file', 'max:40960'],
            'acao' => ['nullable', 'in:preview,importar'],
        ]);

        $conteudo = (string) file_get_contents($request->file('arquivo')->getRealPath());

        try {
            if ($request->input('acao') === 'preview') {
                $preview = $service->dryRun($conteudo, 'plataforma');
                return back()->with('admin_backup_preview', $preview)->with('flash_sucesso', 'Pré-visualização do backup global validada!');
            }

            $res = $service->importarPlataforma($conteudo, get_id_user());
            return back()->with('flash_sucesso', "Backup global restaurado! {$res['registros_processados']} registro(s) processado(s).");
        } catch (\Throwable $e) {
            return back()->withErrors(['arquivo' => $e->getMessage()]);
        }
    }

    public function restaurarSnapshot(int $id, BackupService $service)
    {
        $this->assertSuperAdmin();
        $backup = SaasBackup::findOrFail($id);
        $conteudo = $service->lerArquivoBackup($backup);

        if ($backup->escopo === 'plataforma') {
            $res = $service->importarPlataforma($conteudo, get_id_user());
        } else {
            $res = $service->importarTenant((int) $backup->empresa_id, $conteudo, 'restaurar', get_id_user());
        }

        return back()->with('flash_sucesso', "Snapshot #{$backup->id} restaurado! {$res['registros_processados']} registro(s) recuperado(s).");
    }
}