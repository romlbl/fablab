@props(['titre', 'valeur', 'detail' => null])

<article class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-card">
    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ $titre }}</h3>
    <p class="mt-2 text-2xl font-bold text-slate-900">{{ $valeur }}</p>
    @if ($detail)
        <p class="mt-1 text-xs text-slate-500">{{ $detail }}</p>
    @endif
</article>