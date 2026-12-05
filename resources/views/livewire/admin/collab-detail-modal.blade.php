<div>
    @if ($ouverte && $collab)
        <div
            wire:key="collab-detail-modal-{{ $collab->id }}"
            @click.self="$dispatch('fermer-details')"
            @keydown.escape.window="$dispatch('fermer-details')"
            class="fixed inset-0 z-[90] flex items-center justify-center overflow-y-auto bg-slate-900/40 p-4"
        >
            <div class="custom-scroll max-h-[90dvh] w-full max-w-4xl overflow-y-auto rounded-3xl border border-slate-200 bg-white p-5 text-slate-800 shadow-modal sm:p-8 lg:flex lg:flex-col lg:overflow-hidden lg:p-0">
                {{-- Partie supérieure : scrollable avec la modale sur mobile, figée uniquement sur desktop (lg+) --}}
                <div class="lg:shrink-0 lg:px-8 lg:pt-8">
                    <div class="flex items-start justify-between gap-4">
                        <div class="min-w-0">
                            <h2 class="break-words text-2xl font-bold text-slate-900">{{ $collab->nom }}</h2>
                            <p class="mt-1 text-sm font-medium text-[#10203E]">
                                {{ $collab->typeContrat?->nom ?? 'Sans type' }}
                            </p>
                        </div>
                        <button
                            type="button"
                            @click="$dispatch('fermer-details')"
                            class="-mr-2 -mt-1 inline-flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-full text-slate-400 transition-colors hover:bg-slate-100 hover:cursor-pointer hover:text-slate-700"
                        >
                            <x-icones.close class="h-5 w-5" />
                        </button>
                    </div>

                    <div class="mt-8 grid grid-cols-1 gap-5 lg:grid-cols-2">
                        <x-stats.donut
                            wire:key="donut-conception-{{ $collab->id }}"
                            titre="Répartition du temps"
                            :total="$statsConception['total']"
                            :segments="$statsConception['segments']"
                            :selecteurs="['semaine' => 'Cette semaine', 'mois' => 'Ce mois-ci', 'annee' => 'Cette année']"
                            modele="selecteurConception"
                        />

                        <x-stats.barres-projets
                            wire:key="barres-projets-{{ $collab->id }}"
                            titre="Heures par projet"
                            :barres="$statsProjets"
                        />
                    </div>

                    <div class="mt-8 flex gap-6 overflow-x-auto border-b border-slate-200">
                        <button
                            type="button"
                            wire:click="$set('onglet', 'jobs')"
                            class="whitespace-nowrap border-b-2 px-1 pb-3 text-sm font-bold transition-colors hover:cursor-pointer {{ $onglet === 'jobs' ? 'border-[#10203E] text-[#10203E]' : 'border-transparent text-slate-400 hover:text-slate-700' }}"
                        >
                            Jobs récents
                        </button>
                        <button
                            type="button"
                            wire:click="$set('onglet', 'projets')"
                            class="whitespace-nowrap border-b-2 px-1 pb-3 text-sm font-bold transition-colors hover:cursor-pointer {{ $onglet === 'projets' ? 'border-[#10203E] text-[#10203E]' : 'border-transparent text-slate-400 hover:text-slate-700' }}"
                        >
                            Projets récents
                        </button>
                    </div>
                </div>

                {{-- Contenu des onglets : scroll interne uniquement à partir de lg --}}
                <div class="custom-scroll pt-5 lg:min-h-0 lg:flex-1 lg:overflow-y-auto lg:px-8 lg:py-5 lg:pb-8">
                    @if ($onglet === 'jobs')
                        <div class="rounded-2xl p-0 text-sm font-medium text-slate-600 sm:p-2">
                            <livewire:commun.liste-jobs
                                :filtres="$filtres"
                                page="collabs"
                                :key="'liste-jobs-collab-' . $collab->id . '-' . $filtres['dateDebut'] . '-' . $filtres['dateFin']"
                                mode="tel"
                            />
                        </div>
                    @else
                        <div class="flex w-full flex-col gap-3 rounded-2xl p-2 text-sm font-medium text-slate-600">
                            @foreach ($collab->projets as $projet)
                                <div class="w-full min-w-0">
                                    <x-cartes.projet-carte :projet="$projet" mode="ligne" />
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endif
</div>