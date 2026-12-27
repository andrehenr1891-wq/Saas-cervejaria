@php
    $dim = ($size ?? 'md') === 'lg' ? 48 : (($size ?? 'md') === 'sm' ? 32 : 40);
    $titleSize = ($size ?? 'md') === 'lg' ? '1.45rem' : (($size ?? 'md') === 'sm' ? '1rem' : '1.15rem');
@endphp
<div style="display:inline-flex;align-items:center;gap:.7rem;max-width:100%;">
    <svg width="{{ $dim }}" height="{{ $dim }}" viewBox="0 0 44 44" fill="none" xmlns="http://www.w3.org/2000/svg" style="flex-shrink:0;filter:drop-shadow(0 3px 8px rgba(180,83,9,.35));">
        <defs>
            <linearGradient id="bfLogoGrad" x1="0" y1="0" x2="44" y2="44" gradientUnits="userSpaceOnUse">
                <stop offset="0%" stop-color="#D97706"/>
                <stop offset="100%" stop-color="#92400E"/>
            </linearGradient>
        </defs>
        <rect width="44" height="44" rx="12" fill="url(#bfLogoGrad)"/>
        <path d="M15 12C15 10.3431 16.3431 9 18 9H26C27.6569 9 29 10.3431 29 12V25C29 28.866 25.866 32 22 32C18.134 32 15 28.866 15 25V12Z" fill="#FEF3C7"/>
        <path d="M15 18.5C17.5 17 19.5 20 22 18.5C24.5 17 26.5 20 29 18.5V25C29 28.866 25.866 32 22 32C18.134 32 15 28.866 15 25V18.5Z" fill="#F59E0B"/>
        <path d="M22 32V36M18 36H26" stroke="#FEF3C7" stroke-width="2" stroke-linecap="round"/>
        <circle cx="19.5" cy="23.5" r="1.3" fill="#FEF3C7"/>
        <circle cx="24" cy="26.5" r="1.1" fill="#FEF3C7"/>
    </svg>
    <div style="line-height:1.1;min-width:0;">
        <div style="font-weight:900;font-size:{{ $titleSize }};letter-spacing:-.03em;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;color:{{ $textColor ?? '#F8FAFC' }};">
            {{ config('saas.nome_produto') }}
        </div>
        <div style="font-size:.7rem;font-weight:600;color:{{ $subColor ?? '#FCD34D' }};white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
            Do tanque ao copo
        </div>
    </div>
</div>
