<div>
    @if ($ouverte && $conso)
        @php
            $aImage = filled($conso->chemin_image);
            $fournisseurNom = $conso->fournisseur?->nom ?? $conso->fournisseur ?? null;
            $uniteLibelle = $conso->uniteObjet?->unite ?? '';
        @endphp
        <div wire:key="conso-detail-modal-{{ $conso->id }}" class="fixed inset-0 z-[90] flex items-center justify-center overflow-y-auto bg-slate-950/50 p-4">
            <div class="flex max-h-[92vh] w-full max-w-2xl flex-col rounded-3xl border border-slate-200/90 bg-white text-slate-800 shadow-2xl">
                {{-- En-tête fixe --}}
                <div class="flex shrink-0 items-center justify-between rounded-t-3xl border-b border-slate-100 bg-white px-6 py-5 sm:px-8">
                    <h3 class="text-2xl font-bold text-slate-900">
                        {{ $conso->nom }}
                    </h3>    public function mount() {
        // admin connecté et non archivé, sinon accès refusé
        $this->collab = $collaborateur;
    }
                    <button type="button" @click="$dispatch('fermer-details')" class="-mr-2 flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-slate-400 transition-colors hover:bg-slate-100 hover:cursor-pointer hover:text-slate-700 sm:mr-0 sm:h-9 sm:w-9">
                        <x-icones.close class="w-5 h-5" />
                    </button>
                </div>

                {{-- Corps de la modale : partie supérieure fixe + zone d'onglet scrollable --}}
                <div class="flex min-h-0 w-full flex-1 flex-col overflow-hidden rounded-b-3xl px-6 pt-6 sm:px-8 sm:pt-8">
                    {{-- Partie supérieure fixe (infos + onglets) --}}
                    <div class="shrink-0">
                        <div class="flex flex-col items-center gap-6 sm:flex-row sm:items-start">
                            @if ($aImage)
                                <img class="aspect-[2/3] w-40 shrink-0 rounded-2xl object-cover shadow-sm sm:h-64 sm:w-40" loading="lazy" src="{{ \Illuminate\Support\Facades\Storage::url($conso->chemin_image) }}" alt="{{ $conso->nom ?? 'Image non disponible' }}">
                            @endif

                            <div class="flex min-w-0 w-full flex-1 flex-col gap-4">
                                <div>
                                    <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Description</p>
                                    <p class="mt-1 max-h-[4.5rem] min-w-0 overflow-x-hidden overflow-y-auto break-words pr-1 text-sm leading-6 text-slate-700">
                                        {{ filled($conso->description) ? $conso->description : 'Aucune description.' }}
                                    </p>
                                </div>

                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    <div class="min-w-0">
                                        <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Prix unitaire</p>
                                        <p class="mt-1 text-sm font-semibold text-slate-800">
                                            @if (!is_null($conso->prix_unite) && $conso->prix_unite !== '')
                                                {{ number_format((float) $conso->prix_unite, 2, ',', ' ') }} €
                                                @if ($uniteLibelle)
                                                    <span class="font-normal text-slate-500">/ {{ $uniteLibelle }}</span>
                                                @endif
                                            @else
                                                <span class="font-normal text-slate-500">Non renseigné</span>
                                            @endif
                                        </p>
                                    </div>

                                    <div class="min-w-0">
                                        <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Catégorie</p>
                                        <p class="mt-1 truncate text-sm font-medium text-slate-700">
                                            {{ $conso->categorie?->nom ?? 'Non catégorisée' }}
                                        </p>
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    <div class="min-w-0">
                                        <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Fournisseur</p>
                                        <p class="mt-1 truncate text-sm font-medium text-slate-700">
                                            {{ filled($fournisseurNom) ? $fournisseurNom : 'Non renseigné' }}
                                        </p>
                                    </div>

                                    <div class="min-w-0">
                                        <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Format brut de vente</p>
                                        <p class="mt-1 break-words text-sm font-medium text-slate-700">
                                            {{ filled($conso->format->nom) ? $conso->format->nom : 'Non renseigné' }}
                                        </p>
                                    </div>
                                </div>

                                <div class="relative z-30 flex flex-col items-start justify-between gap-4 rounded-2xl bg-slate-50 p-4">
                                    <div>
                                        <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Quantité utilisée</p>
                                        <p class="mt-1 text-xl font-bold text-slate-700">
                                            {{ $qtyTot }} {{ $uniteLibelle }}
                                        </p>
                                    </div>

                                    <div class="relative z-40 w-full shrink-0">
                                        <label class="sr-only whitespace-nowrap">Période d'utilisation</label>
                                        <x-champs.periode prefixe="periode" />
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="relative z-10 mt-8 flex border-b border-slate-200">
                            <button class="px-4 py-3 text-sm font-bold transition-colors hover:cursor-pointer {{ $onglet === 'jobs' ? 'border-b-2 border-[#10203E] text-[#10203E]' : 'border-b-2 border-transparent text-slate-500 hover:text-slate-800' }}">
                                Jobs récents
                            </button>
                        </div>
                    </div>

                    <div class="min-h-0 w-full flex-1 overflow-y-auto py-5 pb-6 text-sm text-slate-600 sm:pb-8">
                        <livewire:commun.liste-jobs :filtres="$filtres" page="machines" :key="'liste-jobs-' . md5(json_encode($filtres))" mode="tel" />
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>