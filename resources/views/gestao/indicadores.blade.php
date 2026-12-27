@extends('layouts.painel')
@section('title', 'Indicadores da Cervejaria')
@section('content')
<div class="grid">
    <div class="card"><div>Receita Bruta Total</div><h2 style="color:#b45309;">R$ {{ number_format($indicadores['receita_bruta_total'], 2, ',', '.') }}</h2></div>
    <div class="card"><div>Contas a Receber</div><h2 style="color:#b45309;">R$ {{ number_format($indicadores['contas_receber_abertas'], 2, ',', '.') }}</h2></div>
    <div class="card"><div>Contas a Pagar</div><h2 style="color:#b45309;">R$ {{ number_format($indicadores['contas_pagar_abertas'], 2, ',', '.') }}</h2></div>
    <div class="card"><div>Litros Produzidos</div><h2 style="color:#b45309;">{{ number_format($indicadores['litros_produzidos'], 1, ',', '.') }} L</h2></div>
    <div class="card"><div>Barris Fora</div><h2 style="color:#b45309;">{{ $indicadores['barris_fora'] }} / {{ $indicadores['barris_total'] }}</h2></div>
    <div class="card"><div>Chopeiras Fora</div><h2 style="color:#b45309;">{{ $indicadores['chopeiras_fora'] }} / {{ $indicadores['chopeiras_total'] }}</h2></div>
</div>
@endsection
