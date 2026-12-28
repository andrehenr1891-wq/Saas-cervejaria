@php
    $variant = $variant ?? 'horizontal'; // horizontal | vertical | symbol | mono
    $theme = $theme ?? 'dark';           // dark | light
    $size = $size ?? 'md';               // sm | md | lg
    $showSlogan = $showSlogan ?? true;

    $dim = $size === 'lg' ? 56 : ($size === 'sm' ? 36 : 44);
    $radius = $size === 'lg' ? '14px' : ($size === 'sm' ? '9px' : '11px');
    $titleSize = $size === 'lg' ? '1.58rem' : ($size === 'sm' ? '1.08rem' : '1.26rem');

    $isMono = $variant === 'mono';
    $primaryText = $textColor ?? ($theme === 'light' ? '#0B1320' : '#F8FAFC');
    $goldColor = $isMono ? $primaryText : '#F5A623';
    $sloganColor = $subColor ?? ($theme === 'light' ? '#475569' : '#94A3B8');
@endphp
<div style="display:inline-flex;flex-direction:{{ $variant === 'vertical' ? 'column' : 'row' }};align-items:center;gap:{{ $variant === 'vertical' ? '.5rem' : '.75rem' }};text-align:{{ $variant === 'vertical' ? 'center' : 'left' }};max-width:100%;">
    <img src="/images/maltaris-logo.jpg"
         alt="Maltaris"
         width="{{ $dim }}"
         height="{{ $dim }}"
         style="width:{{ $dim }}px;height:{{ $dim }}px;border-radius:{{ $radius }};object-fit:cover;flex-shrink:0;border:1px solid rgba(245,166,35,.35);box-shadow:0 3px 10px rgba(0,0,0,.22);{{ $isMono ? 'filter:grayscale(1) contrast(1.15);' : '' }}">
    @if($variant !== 'symbol')
        <div style="line-height:1.1;min-width:0;">
            <div style="font-weight:900;font-size:{{ $titleSize }};letter-spacing:.03em;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                <span style="color:{{ $primaryText }};">MALTARIS</span>
            </div>
            @if($showSlogan)
                <div style="font-size:.68rem;font-weight:600;letter-spacing:.02em;color:{{ $sloganColor }};white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                    Gestão inteligente. Cervejarias conectadas.
                </div>
            @endif
        </div>
    @endif
</div>