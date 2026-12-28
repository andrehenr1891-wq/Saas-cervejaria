@php
    $variant = $variant ?? 'horizontal'; // horizontal | vertical | symbol | mono
    $theme = $theme ?? 'dark';           // dark | light
    $size = $size ?? 'md';               // sm | md | lg
    $showSlogan = $showSlogan ?? true;

    $dim = $size === 'lg' ? 54 : ($size === 'sm' ? 34 : 42);
    $titleSize = $size === 'lg' ? '1.58rem' : ($size === 'sm' ? '1.08rem' : '1.26rem');

    $isMono = $variant === 'mono';
    $primaryText = $textColor ?? ($theme === 'light' ? '#0B1320' : '#F8FAFC');
    $goldColor = $isMono ? $primaryText : '#F5A623';
    $goldLight = $isMono ? $primaryText : '#FBBF24';
    $hopMain = $isMono ? $primaryText : '#10B981';
    $hopDeep = $isMono ? $primaryText : '#059669';
    $hopLight = $isMono ? $primaryText : '#34D399';
    $sloganColor = $subColor ?? ($theme === 'light' ? '#475569' : '#94A3B8');
    $strokeCut = $theme === 'light' ? '#F8FAFC' : '#0B1320';
@endphp
<div style="display:inline-flex;flex-direction:{{ $variant === 'vertical' ? 'column' : 'row' }};align-items:center;gap:{{ $variant === 'vertical' ? '.5rem' : '.75rem' }};text-align:{{ $variant === 'vertical' ? 'center' : 'left' }};max-width:100%;">
    <svg width="{{ $dim }}" height="{{ $dim }}" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg" style="flex-shrink:0;" aria-hidden="true">
        {{-- Ramo de malte esquerdo --}}
        <path d="M24 54C15 46 11 32 16 17" stroke="{{ $goldColor }}" stroke-width="2.2" stroke-linecap="round"/>
        <path d="M16 17C13.5 14 14.5 10 18 9.5C19 13 18.5 15.5 16 17Z" fill="{{ $goldLight }}"/>
        <path d="M14.2 25C10.5 23 9.5 19 12.5 17C14.8 19.5 15.2 22.5 14.2 25Z" fill="{{ $goldColor }}"/>
        <path d="M17.5 24C20.5 21.5 21 17.5 18 16C16.2 18.5 16.2 21.5 17.5 24Z" fill="{{ $goldLight }}"/>
        <path d="M13.5 34.5C9.5 33 8.2 29 11 26.5C13.5 28.8 14.5 31.8 13.5 34.5Z" fill="{{ $goldColor }}"/>
        <path d="M17.2 33.5C20.2 31 20.5 27 17.6 25.5C15.8 28 15.8 31 17.2 33.5Z" fill="{{ $goldLight }}"/>
        <path d="M15.8 43.5C11.8 42.8 10 39 12.5 36.2C15 38 16.4 40.8 15.8 43.5Z" fill="{{ $goldColor }}"/>

        {{-- Ramo de malte direito --}}
        <path d="M40 54C49 46 53 32 48 17" stroke="{{ $goldColor }}" stroke-width="2.2" stroke-linecap="round"/>
        <path d="M48 17C50.5 14 49.5 10 46 9.5C45 13 45.5 15.5 48 17Z" fill="{{ $goldLight }}"/>
        <path d="M49.8 25C53.5 23 54.5 19 51.5 17C49.2 19.5 48.8 22.5 49.8 25Z" fill="{{ $goldColor }}"/>
        <path d="M46.5 24C43.5 21.5 43 17.5 46 16C47.8 18.5 47.8 21.5 46.5 24Z" fill="{{ $goldLight }}"/>
        <path d="M50.5 34.5C54.5 33 55.8 29 53 26.5C50.5 28.8 49.5 31.8 50.5 34.5Z" fill="{{ $goldColor }}"/>
        <path d="M46.8 33.5C43.8 31 43.5 27 46.4 25.5C48.2 28 48.2 31 46.8 33.5Z" fill="{{ $goldLight }}"/>
        <path d="M48.2 43.5C52.2 42.8 54 39 51.5 36.2C49 38 47.6 40.8 48.2 43.5Z" fill="{{ $goldColor }}"/>

        {{-- Haste e folhas superiores do lúpulo --}}
        <path d="M32 10V15" stroke="{{ $hopLight }}" stroke-width="2.2" stroke-linecap="round"/>
        <path d="M32 14C27.5 11.5 24.5 13 24 16.5C27.5 17.2 30.2 16 32 14Z" fill="{{ $hopLight }}"/>
        <path d="M32 14C36.5 11.5 39.5 13 40 16.5C36.5 17.2 33.8 16 32 14Z" fill="{{ $hopMain }}"/>

        {{-- Cone de lúpulo central em camadas --}}
        <path d="M32 15L39.5 21L37 28L32 31L27 28L24.5 21L32 15Z" fill="{{ $hopLight }}" stroke="{{ $strokeCut }}" stroke-width="1.2"/>
        <path d="M25.5 25L32 29.5L38.5 25L41.5 33L32 39.5L22.5 33L25.5 25Z" fill="{{ $hopMain }}" stroke="{{ $strokeCut }}" stroke-width="1.3"/>
        <path d="M24 33.5L32 38.5L40 33.5L38 42.5L32 47.5L26 42.5L24 33.5Z" fill="{{ $hopDeep }}" stroke="{{ $strokeCut }}" stroke-width="1.3"/>
        <path d="M27.5 42.5L32 46.5L36.5 42.5L32 52.5L27.5 42.5Z" fill="{{ $hopMain }}" stroke="{{ $strokeCut }}" stroke-width="1.2"/>

        {{-- Base conectora --}}
        <circle cx="32" cy="55.5" r="2.2" fill="{{ $goldColor }}"/>
    </svg>
    @if($variant !== 'symbol')
        <div style="line-height:1.1;min-width:0;">
            <div style="font-weight:900;font-size:{{ $titleSize }};letter-spacing:-.025em;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                <span style="color:{{ $primaryText }};">Malt</span><span style="color:{{ $goldColor }};">aris</span>
            </div>
            @if($showSlogan)
                <div style="font-size:.68rem;font-weight:600;letter-spacing:.02em;color:{{ $sloganColor }};white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                    Gestão inteligente. Cervejarias conectadas.
                </div>
            @endif
        </div>
    @endif
</div>