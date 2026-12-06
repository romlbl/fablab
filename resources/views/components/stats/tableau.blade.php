@props(['titre' => '', 'colonnes' => [], 'lignes' => []])

<article class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200/80 shadow-card">
    <h3 class="text-base font-bold text-slate-900">{{ $titre }}</h3>

    <div class="mt-4 max-h-96 overflow-auto">
        <table class="w-full text-left text-xs">
            <thead>
                <tr class="border-b border-slate-100 text-[11px] uppercase tracking-wider text-slate-400">
                    @foreach ($colonnes as $colonne)
                        <th class="py-2 pr-4 font-bold">{{ $colonne }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($lignes as $ligne)
                    <tr class="border-b border-slate-100/70">
                        @foreach ($ligne as $cellule)
                            <td class="py-2 pr-4 text-slate-800">{{ $cellule }}</td>
                        @endforeach
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ count($colonnes) }}" class="py-3 text-slate-400">Aucune donnée</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</article>