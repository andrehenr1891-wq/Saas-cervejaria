@php
    $iotInfo = config('enterprise_iot');
    $compact = $compact ?? false;
@endphp
<div style="background:#FFFBEB;color:#78350F;border:1px solid #F59E0B;border-left:5px solid #D97706;border-radius:12px;padding:1rem 1.15rem;margin:1rem 0;text-align:left;">
    <div style="font-weight:800;font-size:.95rem;color:#92400E;margin-bottom:.4rem;">
        {{ $iotInfo['titulo_aviso'] }}
    </div>
    <p style="margin:0 0 .55rem;font-size:.88rem;line-height:1.55;">
        {{ $iotInfo['texto_aviso_intro'] }}
    </p>
    <p style="margin:0;font-size:.88rem;line-height:1.55;font-weight:700;color:#78350F;">
        {{ $iotInfo['texto_aviso_destaque'] }}
    </p>

    @if(!$compact)
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:.85rem;margin-top:.9rem;padding-top:.85rem;border-top:1px solid rgba(217,119,6,.25);font-size:.82rem;line-height:1.5;">
            <div>
                <strong style="color:#065F46;display:block;margin-bottom:.3rem;">O que está incluído:</strong>
                <ul style="margin:0;padding-left:1.1rem;">
                    @foreach($iotInfo['incluido'] as $item)
                        <li>{{ $item }}</li>
                    @endforeach
                </ul>
            </div>
            <div>
                <strong style="color:#991B1B;display:block;margin-bottom:.3rem;">O que NÃO está incluído (aquisição pelo contratante):</strong>
                <ul style="margin:0;padding-left:1.1rem;">
                    @foreach($iotInfo['nao_incluido'] as $item)
                        <li>{{ $item }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:.85rem;margin-top:.75rem;padding-top:.75rem;border-top:1px solid rgba(217,119,6,.25);font-size:.82rem;line-height:1.5;">
            <div>
                <strong style="color:#78350F;display:block;margin-bottom:.3rem;">Responsabilidades do Contratante:</strong>
                <ul style="margin:0;padding-left:1.1rem;">
                    @foreach($iotInfo['responsabilidades_contratante'] as $item)
                        <li>{{ $item }}</li>
                    @endforeach
                </ul>
            </div>
            <div>
                <strong style="color:#1E3A8A;display:block;margin-bottom:.3rem;">Responsabilidades da LughBier:</strong>
                <ul style="margin:0;padding-left:1.1rem;">
                    @foreach($iotInfo['responsabilidades_lughbier'] as $item)
                        <li>{{ $item }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif
</div>
