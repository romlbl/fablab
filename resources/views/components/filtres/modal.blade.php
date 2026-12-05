@props(['items' => [], 'slider' => null])

<div {{ $attributes->merge(['class' => 'relative flex h-[80dvh] w-full max-w-sm flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-xl shadow-slate-900/15 ring-1 ring-slate-900/5 sm:h-auto sm:max-w-2xl']) }}>

    <div class="flex shrink-0 items-center justify-between gap-2 pb-3 border-b border-slate-100">
        <h3 class="text-sm font-semibold tracking-tight text-slate-800">Filtres</h3>
        <button type="button" @click="$dispatch('fermer-filtres')" class="flex h-7 w-7 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 hover:cursor-pointer">×</button>
    </div>

    <div class="grid min-h-0 flex-1 grid-cols-1 content-start gap-4 overflow-y-auto sm:flex-none sm:grid-cols-2 sm:gap-x-6 sm:overflow-visible">
        @foreach ($items as $cle => $item)
            @if ($item[2] === 'recherche')
                <div class="min-w-0">
                    <x-champs.multi wire:key="filtre-{{ $cle }}" :modele="'filtres.' . $cle" :libelle="$item[0]" :choix="$item[1] ?? []" />
                </div>       
            @elseif($item[2] === 'selection')
                <div class="min-w-0">
                    <x-champs.select wire:key="filtre-{{ $cle }}" :modele="'filtres.' . $cle" :libelle="$item[0]" :choix="$item[1] ?? []" />
                </div>           
            @endif

        @endforeach
 
        @if ($slider)
            <x-champs.slider wire:key="filtre-slider" :libelle="$slider['libelle']" :modele-min="$slider['min']" :modele-max="$slider['max']" :plafond="$slider['plafond']" />
        @endif

        <div class="min-w-0 sm:col-span-2">
            <x-champs.periode prefixe="filtres" wire:key="filtre-periode" />
        </div>
 
    </div>
</div>