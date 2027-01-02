@php
    $variant = $variant ?? 'horizontal'; // horizontal | vertical | symbol | mono
    $theme = $theme ?? 'dark';           // dark | light
    $size = $size ?? 'md';               // sm | md | lg | xl
    $showSlogan = $showSlogan ?? true;

    $height = match ($size) {
        'xl' => 136,
        'lg' => 112,
        'sm' => 52,
        default => 72,
    };

    $sloganColor = $subColor ?? ($theme === 'light' ? '#526358' : '#CBD5CE');
@endphp
<div style="display:inline-flex;flex-direction:column;align-items:{{ $variant === 'vertical' ? 'center' : 'flex-start' }};gap:.35rem;text-align:{{ $variant === 'vertical' ? 'center' : 'left' }};max-width:100%;">
    <img src="/images/lughbier-logo.png"
         alt="LughBier"
         style="display:block;height:{{ $height }}px;width:auto;max-width:100%;object-fit:contain;">
    @if($showSlogan && $variant !== 'symbol')
        <div style="font-size:.74rem;font-weight:600;letter-spacing:.02em;color:{{ $sloganColor }};line-height:1.25;max-width:100%;">
            Gestão inteligente. Cervejarias conectadas.
        </div>
    @endif
</div>