<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Plano;
use App\Models\Produto;
use App\Models\SaasBackup;
use App\Services\BackupService;
use App\Services\CervejariaOnboardingService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BackupRestoreTest extends TestCase
{
    use RefreshDatabase;

    private function criarBase(): array
    {
        DB::table('cidades')->insert(['id' => 1, 'nome' => 'Belo Horizonte', 'uf' => 'MG']);
        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\PlanosPadraoSeeder']);

        $onb = app(CervejariaOnboardingService::class);
        $plat = $onb->registrar([
            'razao_social' => 'LughBier Plataforma',
            'cpf_cnpj' => '91000000000193',
            'email' => 'plat_bkp@lughbier.test',
            'cidade_id' => 1,
            'dono_nome' => 'Super',
            'dono_login' => 'super_bkp',
            'dono_senha' => 'Senh@1234',
            'plano_slug' => 'completo',
        ]);
        $plat['empresa']->update(['eh_plataforma' => true]);

        $a = $onb->registrar([
            'razao_social' => 'Cervejaria Alpha',
            'cpf_cnpj' => '11111111000111',
            'email' => 'alpha_bkp@lughbier.test',
            'cidade_id' => 1,
            'dono_nome' => 'Alpha',
            'dono_login' => 'alpha_bkp',
            'dono_senha' => 'Senh@1234',
            'plano_slug' => 'completo',
        ]);

        $b = $onb->registrar([
            'razao_social' => 'Cervejaria Beta',
            'cpf_cnpj' => '22222222000122',
            'email' => 'beta_bkp@lughbier.test',
            'cidade_id' => 1,
            'dono_nome' => 'Beta',
            'dono_login' => 'beta_bkp',
            'dono_senha' => 'Senh@1234',
            'plano_slug' => 'completo',
        ]);

        return ['plat' => $plat, 'a' => $a, 'b' => $b];
    }

    public function test_tenant_export_import_isolation_checksum_and_full_recovery(): void
    {
        $base = $this->criarBase();
        $empA = $base['a']['empresa']->id;
        $empB = $base['b']['empresa']->id;

        app(TenantContext::class)->runAs($empA, function () {
            Cliente::create(['razao_social' => 'Cliente Alpha 1', 'email' => 'c1@alpha.test']);
            Produto::create(['nome' => 'IPA Alpha', 'estilo' => 'IPA', 'valor_venda' => 25.00, 'inativo' => false]);
        });

        app(TenantContext::class)->runAs($empB, function () {
            Cliente::create(['razao_social' => 'Cliente Secreto Beta', 'email' => 'secreto@beta.test']);
        });

        $sessA = ['id' => $base['a']['usuarioDono']->id, 'empresa' => $empA, 'super' => 0, 'adm' => 1];
        $sessSuper = ['id' => $base['plat']['usuarioDono']->id, 'empresa' => $base['plat']['empresa']->id, 'super' => 1, 'adm' => 1];

        // Usuário comum recebe 403 em /admin/backups
        $this->withSession(['user_logged' => $sessA])->get('/admin/backups')->assertStatus(403);
        $this->withSession(['user_logged' => $sessA])->get('/backup')->assertStatus(200);

        // 1. Exportação do Tenant A contém apenas dados de A (nunca de B)
        $resp = $this->withSession(['user_logged' => $sessA, '_token' => 't'])
            ->post('/backup/exportar', ['_token' => 't']);
        $resp->assertStatus(200);
        $jsonA = $resp->getContent();
        $this->assertStringContainsString('Cliente Alpha 1', $jsonA);
        $this->assertStringNotContainsString('Cliente Secreto Beta', $jsonA);

        // 2. Simula perda total de clientes e produtos de A e restaura via upload
        Cliente::withoutGlobalScopes()->where('empresa_id', $empA)->delete();
        Produto::withoutGlobalScopes()->where('empresa_id', $empA)->delete();
        $this->assertSame(0, Cliente::withoutGlobalScopes()->where('empresa_id', $empA)->count());

        $file = UploadedFile::fake()->createWithContent('backup_a.json', $jsonA);
        $this->withSession(['user_logged' => $sessA, '_token' => 't'])
            ->post('/backup/importar', [
                '_token' => 't',
                'arquivo' => $file,
                'modo' => 'restaurar',
                'acao' => 'importar',
            ])->assertRedirect();

        $this->assertSame(1, Cliente::withoutGlobalScopes()->where('empresa_id', $empA)->where('razao_social', 'Cliente Alpha 1')->count());
        $this->assertSame(1, Produto::withoutGlobalScopes()->where('empresa_id', $empA)->where('nome', 'IPA Alpha')->count());
        $this->assertSame(1, SaasBackup::where('empresa_id', $empA)->where('origem', 'pre_restauracao')->count());

        // 3. Rejeita arquivo adulterado (checksum SHA-256 inválido)
        $adulterado = str_replace('Cliente Alpha 1', 'Cliente Adulterado', $jsonA);
        $badFile = UploadedFile::fake()->createWithContent('bad.json', $adulterado);
        $this->withSession(['user_logged' => $sessA, '_token' => 't'])
            ->post('/backup/importar', [
                '_token' => 't',
                'arquivo' => $badFile,
                'modo' => 'mesclar',
                'acao' => 'importar',
            ])->assertSessionHasErrors('arquivo');

        // 4. Importar backup de B dentro da sessão de A força empresa_id = A (zero alteração em B)
        $bkpB = app(BackupService::class)->exportarTenant($empB, 'manual', $base['b']['usuarioDono']->id);
        $jsonB = app(BackupService::class)->lerArquivoBackup($bkpB);
        $fileB = UploadedFile::fake()->createWithContent('backup_b.json', $jsonB);

        $this->withSession(['user_logged' => $sessA, '_token' => 't'])
            ->post('/backup/importar', [
                '_token' => 't',
                'arquivo' => $fileB,
                'modo' => 'mesclar',
                'acao' => 'importar',
            ])->assertRedirect();

        $this->assertSame(1, Cliente::withoutGlobalScopes()->where('empresa_id', $empB)->count());
        $this->assertSame(1, Cliente::withoutGlobalScopes()->where('empresa_id', $empA)->where('razao_social', 'Cliente Secreto Beta')->count());

        // 5. Super Admin exporta e restaura plataforma inteira
        $this->withSession(['user_logged' => $sessSuper])->get('/admin/backups')->assertStatus(200);
        $respPlat = $this->withSession(['user_logged' => $sessSuper, '_token' => 't'])
            ->post('/admin/backups/exportar-plataforma', ['_token' => 't']);
        $respPlat->assertStatus(200);
        $jsonPlat = $respPlat->getContent();
        $this->assertStringContainsString('Básico Gratuito', $jsonPlat);

        Plano::where('slug', 'enterprise-iot')->delete();
        $this->assertNull(Plano::where('slug', 'enterprise-iot')->first());

        $filePlat = UploadedFile::fake()->createWithContent('plat.json', $jsonPlat);
        $this->withSession(['user_logged' => $sessSuper, '_token' => 't'])
            ->post('/admin/backups/importar-plataforma', [
                '_token' => 't',
                'arquivo' => $filePlat,
                'acao' => 'importar',
            ])->assertRedirect();

        $this->assertNotNull(Plano::where('slug', 'enterprise-iot')->first());
    }
}