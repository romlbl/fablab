@php($b = $this->bilan)
@php($groupes = $b->groupes())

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


    <nav class="sticky top-15 lg:top-0 z-20 flex flex-wrap gap-2 bg-[#FAF8FF]/95 py-2 backdrop-blur">
        @foreach ($groupes as $g)
            <a href="#{{ $g['id'] }}" class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 transition-colors hover:bg-slate-100 hover:text-slate-900">{{ $g['titre'] }}</a>
        @endforeach
    </nav>

    @foreach ($groupes as $g)
        <section id="{{ $g['id'] }}" wire:key="groupe-{{ $g['id'] }}" class="flex flex-col gap-4 scroll-mt-16">

            <h3 class="border-b border-slate-200 pb-2 text-xl font-bold text-slate-900">{{ $g['titre'] }}</h3>

            @if ($g['kpis'])
                <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 sm:gap-6">
                    @foreach ($g['kpis'] as $kpi)
                        <x-stats.kpi :titre="$kpi['titre']" :valeur="$kpi['valeur']" :detail="$kpi['detail']" />
                    @endforeach
                </div>
            @endif

            @if ($g['donuts'])
                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4 sm:gap-6">
                    @foreach ($g['donuts'] as $d)
                        <x-stats.donut wire:key="donut-{{ $g['id'] }}-{{ $loop->index }}" :titre="$d['titre']" :format="$d['format']" :total="$d['donnees']['total']" :segments="$d['donnees']['segments']" />
                    @endforeach
                </div>
            @endif

            @if ($g['histogrammes'])
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-6">
                    @foreach ($g['histogrammes'] as $h)
                        <x-stats.barres :titre="$h['titre']" :format="$h['format']" :couleur="$h['couleur']" :donnees="$h['donnees']" />
                    @endforeach
                </div>
            @endif

            @foreach ($g['tableaux'] as $t)
                <x-stats.tableau :titre="$t['titre']" :colonnes="$t['colonnes']" :lignes="$t['lignes']" />
            @endforeach

        </section>
    @endforeach

</main>