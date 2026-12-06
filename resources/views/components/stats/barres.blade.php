@props(['titre' => '', 'donnees' => [], 'format' => 'temps', 'couleur' => '#10203E'])

@php
    $max = collect($donnees)->max('value') ?: 1;
@endphp

<article class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200/80 shadow-card">
    <h3 class="text-base font-bold text-slate-900">{{ $titre }}</h3>

    <div class="mt-4 space-y-3 max-h-72 overflow-y-auto pr-1">
        @forelse ($donnees as $ligne)
            <div>
                <div class="flex items-center justify-between gap-3 text-xs">
                    <span class="truncate text-slate-700">{{ $ligne['label'] }}</span>
                    <span class="whitespace-nowrap text-slate-900">{{ \App\Services\BilanDonnees::formater($ligne['value'], $format) }}</span>
                </div>
                <div class="mt-1 h-2.5 w-full rounded-full bg-slate-100">
                    <div class="h-2.5 rounded-full" style="width: {{ round($ligne['value'] / $max * 100) }}%; background-color: {{ $couleur }}"></div>
                </div>
            </div>
        @empty
            <p class="text-sm text-slate-400">Aucune donnée</p>
        @endforelse
    </div>
</article>