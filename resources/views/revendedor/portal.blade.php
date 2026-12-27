<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Portal do Revendedor — {{ $revendedor->razao_social }}</title>
    <style>
        body { font-family: system-ui, sans-serif; background: #f8fafc; margin: 0; padding: 1.5rem; }
        .wrap { max-width: 720px; margin: 0 auto; background: #fff; padding: 1.5rem; border-radius: 10px; }
        table { width: 100%; border-collapse: collapse; margin-top: 1rem; }
        th, td { padding: .6rem; border-bottom: 1px solid #e2e8f0; text-align: left; }
    </style>
</head>
<body>
<div class="wrap">
    <div style="margin-bottom:1rem;">@include('components.logo', ['size' => 'sm', 'textColor' => '#0F172A', 'subColor' => '#B45309'])</div>
    <h1>Portal do Revendedor</h1>
    <p><strong>{{ $revendedor->razao_social }}</strong> ({{ $revendedor->cpf_cnpj }})</p>
    <table>
        <thead><tr><th>Produto ID</th><th>Preço Unitário</th><th>Qtd. Mínima</th></tr></thead>
        <tbody>
        @foreach($itens as $item)
            <tr>
                <td>#{{ $item->produto_id }}</td>
                <td>R$ {{ number_format($item->preco_unitario, 2, ',', '.') }}</td>
                <td>{{ $item->quantidade_minima }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
</body>
</html>
