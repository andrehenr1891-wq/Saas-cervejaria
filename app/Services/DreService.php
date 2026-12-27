<?php

namespace App\Services;

use App\Models\ComissaoEvento;
use App\Models\ContaPagar;
use App\Models\ContaReceber;
use App\Models\ManutencaoChopeira;
use App\Models\OrdemProducao;
use App\Models\PedidoEvento;
use App\Models\PedidoRevenda;
use App\Support\TenantStorage;
use Illuminate\Http\UploadedFile;

class DreService
{
    public function dataCorte(string $periodo): \Carbon\Carbon
    {
        return match ($periodo) {
            '7d' => now()->subDays(7),
            '12m' => now()->subMonths(12),
            default => now()->subDays(30),
        };
    }

    public function calcularDre(string $periodo = '30d'): array
    {
        $desde = $this->dataCorte($periodo);

        $receitaEventos = (float) PedidoEvento::whereIn('status', ['aprovado', 'reservado', 'entregue', 'retornado', 'finalizado'])
            ->where('created_at', '>=', $desde)
            ->sum('valor_total');
        $receitaRevenda = (float) PedidoRevenda::whereIn('status', ['aprovado', 'faturado', 'entregue'])
            ->where('created_at', '>=', $desde)
            ->sum('valor_total');
        $outrasReceitas = (float) ContaReceber::where('status', 1)
            ->where('created_at', '>=', $desde)
            ->sum('valor_integral');

        $custoProducao = (float) OrdemProducao::where('estagio', 'concluida')
            ->where('created_at', '>=', $desde)
            ->sum('custo_total');
        $despesas = (float) ContaPagar::where('status', 1)
            ->where('created_at', '>=', $desde)
            ->sum('valor_integral');
        $comissoes = (float) ComissaoEvento::where('created_at', '>=', $desde)->sum('valor');
        $manutencoes = (float) ManutencaoChopeira::where('created_at', '>=', $desde)->sum('custo');

        $receitaTotal = $receitaEventos + $receitaRevenda + $outrasReceitas;
        $custoTotal = $custoProducao + $despesas + $comissoes + $manutencoes;

        return [
            'periodo' => $periodo,
            'receita_eventos' => $receitaEventos,
            'receita_revenda' => $receitaRevenda,
            'outras_receitas' => $outrasReceitas,
            'receita_total' => $receitaTotal,
            'custo_producao' => $custoProducao,
            'despesas' => $despesas,
            'comissoes' => $comissoes,
            'manutencoes' => $manutencoes,
            'custo_total' => $custoTotal,
            'resultado_liquido' => $receitaTotal - $custoTotal,
        ];
    }

    public function conciliarExtrato(UploadedFile $arquivo): array
    {
        TenantStorage::put('conciliacao', $arquivo);
        $conteudo = file_get_contents($arquivo->getRealPath()) ?: '';
        $ext = strtolower($arquivo->getClientOriginalExtension());
        $importados = 0;

        if ($ext === 'ofx' || str_contains($conteudo, '<STMTTRN>')) {
            preg_match_all('/<STMTTRN>(.*?)<\/STMTTRN>/si', $conteudo, $blocos);
            foreach ($blocos[1] ?? [] as $bloco) {
                preg_match('/<TRNAMT>([^\r\n<]+)/i', $bloco, $mVal);
                preg_match('/<MEMO>([^\r\n<]+)/i', $bloco, $mMemo);
                $valor = (float) str_replace(',', '.', trim($mVal[1] ?? '0'));
                $desc = trim($mMemo[1] ?? 'Lançamento OFX');
                $this->registrarConciliacao($desc, $valor);
                $importados++;
            }
        } else {
            foreach (preg_split('/\r\n|\r|\n/', $conteudo) as $linha) {
                $linha = trim($linha);
                if ($linha === '' || str_starts_with(strtolower($linha), 'data')) {
                    continue;
                }
                $cols = str_contains($linha, ';') ? explode(';', $linha) : str_getcsv($linha);
                if (count($cols) < 3) {
                    continue;
                }
                $desc = trim((string) $cols[1]);
                $valor = (float) str_replace(',', '.', trim((string) $cols[2]));
                if ($valor !== 0.0) {
                    $this->registrarConciliacao($desc ?: 'Conciliação CSV', $valor, trim((string) $cols[0]) ?: null);
                    $importados++;
                }
            }
        }

        return ['importados' => $importados];
    }

    private function registrarConciliacao(string $descricao, float $valor, ?string $data = null): void
    {
        $venc = $data && strtotime($data) ? date('Y-m-d', strtotime($data)) : now()->toDateString();
        if ($valor > 0) {
            ContaReceber::create(['referencia' => $descricao, 'valor_integral' => $valor, 'data_vencimento' => $venc, 'status' => 1]);
        } elseif ($valor < 0) {
            ContaPagar::create(['referencia' => $descricao, 'valor_integral' => abs($valor), 'data_vencimento' => $venc, 'status' => 1]);
        }
    }
}
