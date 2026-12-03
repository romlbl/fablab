<div>
    @if ($ouverte && $machine)
        @php($aImage = filled($machine->chemin_image))
        <div wire:key="machine-detail-modal-{{ $machine->id }}" class="fixed inset-0 z-[90] flex items-center justify-center overflow-y-auto bg-slate-950/50 p-4">
            <div class="flex max-h-[92vh] w-full max-w-2xl flex-col rounded-3xl border border-slate-200/90 bg-white text-slate-800 shadow-2xl">
                {{-- En-tête fixe --}}
                <div class="flex shrink-0 items-center justify-between rounded-t-3xl border-b border-slate-100 bg-white px-6 py-5 sm:px-8">
                    <h3 class="text-2xl font-bold text-slate-900">
                        {{ $machine->nom }}
                    </h3>
                    <button type="button" @click="$dispatch('fermer-details')" class="-mr-2 flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-slate-400 transition-colors hover:bg-slate-100 hover:cursor-pointer hover:text-slate-700 sm:mr-0 sm:h-9 sm:w-9">
                        <x-icones.close class="w-5 h-5" />
                    </button>
                </div>

                {{-- Corps de la modale : partie supérieure fixe + zone d'onglet scrollable --}}
                <div class="flex min-h-0 w-full flex-1 flex-col overflow-hidden rounded-b-3xl px-6 pt-6 sm:px-8 sm:pt-8">
                    {{-- Partie supérieure fixe (infos + onglets) --}}
                    <div class="shrink-0">
                        <div class="flex flex-col items-center gap-6 sm:flex-row">
                            @if ($aImage)
                                <img class="aspect-[2/3] w-40 rounded-2xl object-cover shadow-sm sm:h-64 sm:w-40" loading="lazy" src="{{ \Illuminate\Support\Facades\Storage::url($machine->chemin_image) }}" alt="{{ $machine->nom ?? 'Image non disponible' }}">
                            @endif

                            <div class="flex min-w-0 w-full flex-1 flex-col gap-4">
                                <div>
                                    <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Description</p>
                                    <p class="mt-1 max-h-[4.5rem] min-w-0 overflow-x-hidden overflow-y-auto break-words pr-1 text-sm leading-6 text-slate-700">
                                        {{ $machine->description ?? 'Aucune description.' }}
                                    </p>
                                </div>

                                <div>
                                    <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Catégorie</p>
                                    <p class="mt-1 text-sm font-medium text-slate-700">
                                        {{ $machine->categorie->nom ?? 'Non catégorisée' }}
                                    </p>
                                </div>

                                <div class="relative z-30 flex flex-col items-start justify-between gap-4 rounded-2xl bg-slate-50 p-4">
                                    <div>
                                        <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Heures de fonctionnement</p>
                                        <p class="mt-1 text-xl font-bold text-slate-700">
                                            {{ $heuresCalcul }}h
                                        </p>
                                    </div>

                                    <div class="relative z-40 w-full shrink-0">
                                        <label class="sr-only whitespace-nowrap" for="machine-hours-period">Période des heures de fonctionnement</label>
                                        <x-champ-periode prefixe="periode" />
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Barre d'onglets fixe --}}
                        <div class="relative z-10 mt-8 flex border-b border-slate-200" role="tablist" aria-label="Informations de la machine">
                            <button type="button" wire:click="choisirOnglet('jobs')" class="px-4 py-3 text-sm font-bold transition-colors hover:cursor-pointer {{ $onglet === 'jobs' ? 'border-b-2 border-[#10203E] text-[#10203E]' : 'border-b-2 border-transparent text-slate-500 hover:text-slate-800' }}">
                                Jobs récents
                            </button>
                            <button type="button" wire:click="choisirOnglet('consommables')" class="px-4 py-3 text-sm font-bold transition-colors hover:cursor-pointer {{ $onglet === 'consommables' ? 'border-b-2 border-[#10203E] text-[#10203E]' : 'border-b-2 border-transparent text-slate-500 hover:text-slate-800' }}">
                                Consommables
                            </button>
                        </div>
                    </div>

                    {{-- Seul le contenu de l'onglet scrolle --}}
                    <div class="min-h-0 w-full flex-1 overflow-y-auto py-5 pb-6 text-sm text-slate-600 sm:pb-8" role="tabpanel">
                        @if ($onglet === 'jobs')
                            <livewire:commun.liste-jobs :filtres="$filtres" page="machines" :key="'liste-jobs-' . md5(json_encode($filtres))" mode="tel"/>
                        @elseif ($onglet === 'consommables')
                            <x-stats.resume-consos wire:key="resume-consos" titre="" :data="$dataConsommables"/>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>