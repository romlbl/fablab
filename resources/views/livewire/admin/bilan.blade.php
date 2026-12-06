@php($b = $this->bilan)

<main class="flex flex-col gap-6">
 
    <section class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <h2 class="text-2xl font-bold text-slate-900 tracking-tight">Bilan</h2>
        <div class="flex flex-col sm:flex-row sm:items-end gap-3 w-full md:w-auto">
            <div class="w-full md:w-72">
                <x-champs.periode prefixe="periode" mode="bilan" />
            </div>
            <a href="{{ route('admin.bilan.pdf', ['debut' => $periode['dateDebut'], 'fin' => $periode['dateFin']]) }}" class="inline-flex items-center justify-center space-x-1.5 px-4 py-2.5 rounded-xl text-sm font-semibold text-white bg-[#10203E] hover:bg-[#004e60] shadow-sm transition-all active:scale-95">
                <x-icones.telecharger class="w-4 h-4" />
                <span class="whitespace-nowrap">Exporter en PDF</span>
            </a>
        </div>
    </section>

    <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 sm:gap-6">
        @foreach ($b->kpis() as $kpi)
            <x-stats.kpi :titre="$kpi['titre']" :valeur="$kpi['valeur']" :detail="$kpi['detail']" />
        @endforeach
    </section>

    <section class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4 sm:gap-6">
        @foreach ($b->donuts() as $d)
            <x-stats.donut wire:key="donut-{{ $loop->index }}" :titre="$d['titre']" :format="$d['format']" :total="$d['donnees']['total']" :segments="$d['donnees']['segments']" />
        @endforeach
    </section>

    <section class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-6">
        @foreach ($b->histogrammes() as $h)
            <x-stats.barres :titre="$h['titre']" :format="$h['format']" :couleur="$h['couleur']" :donnees="$h['donnees']" />
        @endforeach
    </section>

    <section class="flex flex-col gap-4 sm:gap-6">
        @foreach ($b->tableaux() as $t)
            <x-stats.tableau :titre="$t['titre']" :colonnes="$t['colonnes']" :lignes="$t['lignes']" />
        @endforeach
    </section>

</main>