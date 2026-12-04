@props(['label', 'valeur' => null, 'taille' => 'text-xs', 'mode' => 'auto'])

@php
    $estTel = $mode === 'tel';
    $maxHauteur = str_contains($taille, 'text-sm') ? 'max-h-[4.5rem]' : 'max-h-[3.75rem]';
@endphp

<div {{ $attributes->merge(['class' => 'min-w-0']) }}>
    <span class="block {{ ! $estTel ? 'xl:hidden' : '' }} mb-0.5 text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ $label }}</span>
    <div class="block {{ $maxHauteur }} overflow-y-auto pr-1 {{ $taille }} break-words {{ $valeur ? 'text-slate-800' : 'text-slate-400' }}">
        {{ $valeur ?: 'Aucun' }}
    </div>
</div>