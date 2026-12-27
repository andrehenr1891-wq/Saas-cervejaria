@php
    $variant = $variant ?? 'horizontal'; // horizontal | vertical | symbol | mono
    $theme = $theme ?? 'dark';           // dark | light
    $size = $size ?? 'md';               // sm | md | lg
    $showSlogan = $showSlogan ?? true;

    $dim = $size === 'lg' ? 50 : ($size === 'sm' ? 32 : 40);
    $titleSize = $size === 'lg' ? '1.5rem' : ($size === 'sm' ? '1.05rem' : '1.22rem');

    $isMono = $variant === 'mono';
    $primaryText = $textColor ?? ($theme === 'light' ? '#07172E' : '#FFFFFF');
    $opsColor = $isMono ? $primaryText : '#08C6D1';
    $amberColor = $isMono ? $primaryText : '#FFAE22';
    $amberDeep = $isMono ? $primaryText : '#E08E0B';
    $cyanColor = $isMono ? $primaryText : '#08C6D1';
    $sloganColor = $subColor ?? ($theme === 'light' ? '#475569' : '#AAB6C5');
    $strokeCut = $theme === 'light' ? '#F5F7FA' : '#07172E';
@endphp
<div style="display:inline-flex;flex-direction:{{ $variant === 'vertical' ? 'column' : 'row' }};align-items:center;gap:{{ $variant === 'vertical' ? '.45rem' : '.7rem' }};text-align:{{ $variant === 'vertical' ? 'center' : 'left' }};max-width:100%;">
    <svg width="{{ $dim }}" height="{{ $dim }}" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg" style="flex-shrink:0;" aria-hidden="true">
        <path d="M23 13C33 8 46 13 50 24" stroke="{{ $cyanColor }}" stroke-width="3.2" stroke-linecap="round"/>
        <circle cx="46" cy="17" r="3.2" fill="{{ $cyanColor }}"/>
        <path d="M14 39C16 50 29 56 41 51" stroke="{{ $amberColor }}" stroke-width="3.2" stroke-linecap="round"/>
        <circle cx="15" cy="40" r="3.2" fill="{{ $amberColor }}"/>
        <path d="M32 16L39 22L36.5 28.5L32 31.5L27.5 28.5L25 22L32 16Z" fill="{{ $amberColor }}"/>
        <path d="M32 25L41 31.5L37.5 40L32 45L26.5 40L23 31.5L32 25Z" fill="{{ $amberDeep }}" stroke="{{ $strokeCut }}" stroke-width="1.3"/>
        <path d="M32 34.5L38 40L32 49L26 40L32 34.5Z" fill="{{ $amberColor }}" stroke="{{ $strokeCut }}" stroke-width="1.3"/>
        <path d="M23 23C18 23 15 27.5 16.5 32.5C20.5 31.5 23 28 23 23Z" fill="{{ $cyanColor }}"/>
    </svg>
    @if($variant !== 'symbol')
        <div style="line-height:1.1;min-width:0;">
            <div style="font-weight:900;font-size:{{ $titleSize }};letter-spacing:-.02em;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                <span style="color:{{ $primaryText }};">BREW</span><span style="color:{{ $opsColor }};">OPS</span>
            </div>
            @if($showSlogan)
                <div style="font-size:.68rem;font-weight:600;letter-spacing:.02em;color:{{ $sloganColor }};white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                    Gestão inteligente. Cervejarias conectadas.
                </div>
            @endif
        </div>
    @endif
</div>
