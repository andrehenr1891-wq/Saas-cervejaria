@php
    $dim = ($size ?? 'md') === 'lg' ? 46 : (($size ?? 'md') === 'sm' ? 30 : 38);
    $titleSize = ($size ?? 'md') === 'lg' ? '1.35rem' : (($size ?? 'md') === 'sm' ? '.95rem' : '1.08rem');
@endphp
<div style="display:inline-flex;align-items:center;gap:.65rem;max-width:100%;">
    <svg width="{{ $dim }}" height="{{ $dim }}" viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg" style="flex-shrink:0;filter:drop-shadow(0 2px 6px rgba(180,83,9,.35));">
        <rect width="40" height="40" rx="10" fill="#B45309"/>
        <path d="M13 11C13 9.89543 13.8954 9 15 9H25C26.1046 9 27 9.89543 27 11V25C27 28.866 23.866 32 20 32C16.134 32 13 28.866 13 25V11Z" fill="#FEF3C7"/>
        <path d="M13 16H27V25C27 28.866 23.866 32 20 32C16.134 32 13 28.866 13 25V16Z" fill="#F59E0B"/>
        <circle cx="17.5" cy="20" r="1.4" fill="#FEF3C7"/>
        <circle cx="22" cy="23.5" r="1.1" fill="#FEF3C7"/>
        <circle cx="19.5" cy="26.5" r="1.2" fill="#FEF3C7"/>
        <path d="M11 13H29" stroke="#78350F" stroke-width="2" stroke-linecap="round"/>
    </svg>
    <div style="line-height:1.15;min-width:0;">
        <div style="font-weight:800;font-size:{{ $titleSize }};letter-spacing:-.02em;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;color:{{ $textColor ?? '#F8FAFC' }};">
            {{ config('saas.nome_produto') }}
        </div>
        <div style="font-size:.7rem;font-weight:500;color:{{ $subColor ?? '#FCD34D' }};white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
            Do tanque ao copo
        </div>
    </div>
</div>
