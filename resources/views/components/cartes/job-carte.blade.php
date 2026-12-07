@props(['job', 'visible' => [], 'mode' => 'auto', 'page' => ''])

@php
    $estTel = $mode === 'tel';
    $voir = fn (string $col) => in_array($col, $visible, true);
    $afficherAction = $voir('action') && $page !== 'machines';
    $groupe = fn (array $cols) => count(array_intersect($cols, $visible)) > 0;
    $categorie = $job->categorie?->nom;
@endphp

<div @class([  'job-card-grid flex flex-col gap-3 px-4 sm:px-6 py-4 bg-white rounded-2xl border border-slate-200/80 shadow-sm hover:shadow-md transition-shadow group relative','xl:grid xl:[grid-template-columns:var(--jobs-cols)] xl:gap-x-4 xl:items-start' => ! $estTel,])>

    @if ($voir('description'))
        <x-cartes.cellule label="Description" :valeur="$job->description" taille="text-sm"  :mode="$mode" :class="! $estTel ? 'xl:order-1' : ''"/>
    @endif

    @if ($groupe(['machine', 'catégorie', 'consommables']))
        <div class="grid grid-cols-2 gap-x-4 gap-y-3 {{ ! $estTel ? 'xl:contents' : '' }}">
            @if ($voir('machine'))
                <x-cartes.cellule  label="Machine"  :valeur="$job->machine?->nom" :mode="$mode" :class="! $estTel ? 'xl:order-2' : ''" />
            @endif
            @if ($voir('catégorie'))
                <x-cartes.cellule label="Catégorie"  :valeur="$categorie" :mode="$mode" :class="! $estTel ? 'xl:order-9' : ''"  />
            @endif
            @if ($voir('consommables'))
                <div class="col-span-2 {{ ! $estTel ? 'xl:col-span-1 xl:order-3' : '' }} max-h-[3.75rem] overflow-y-auto pr-1 space-y-1 font-body text-xs">
                    <span class="block {{ ! $estTel ? 'xl:hidden' : '' }} mb-0.5 text-[11px] font-bold uppercase tracking-wider text-slate-400">Consommable & Quantité</span>

                    @forelse ($job->jobConsommables as $jobConsommable)
                        <div class="flex items-center justify-between gap-2 w-fit">
                            <div class="flex items-center space-x-1.5 min-w-0">
                                <span class="{{ $jobConsommable->consommable?->nom ? 'text-slate-800' : 'text-slate-400' }} font-medium break-normal"> {{$jobConsommable->consommable?->nom ?: 'Aucun'}}</span>
                                <span class="text-slate-800">-</span>
                                <span class="{{ $jobConsommable->quantite ? 'text-slate-800' : 'text-slate-400' }} whitespace-nowrap"> {{$jobConsommable->quantite ? $jobConsommable->quantite . $jobConsommable->consommable->uniteObjet->unite : 'Aucun'}}</span>
                            </div>
                            @if ($voir('prix'))
                                <span class="{{ $jobConsommable->cout_tot ? 'text-slate-800' : 'text-slate-400' }} whitespace-nowrap ml-5"> {{$jobConsommable->cout_tot ? number_format($jobConsommable->cout_tot, 2, ',', '') . '€' : ''}}</span>
                            @endif
                        </div>
                    @empty
                        <span class="text-slate-400">Aucun</span>
                    @endforelse
                </div>
            @endif
        </div>
    @endif

    @if ($groupe(['debut', 'fin']))
        <div class="grid grid-cols-2 gap-x-4 gap-y-3 {{ ! $estTel ? 'xl:contents' : '' }}">
            @if ($voir('debut'))
                <x-cartes.cellule label="Début" :valeur="$job->debut?->format('d/m H:i')" taille="text-xs whitespace-nowrap" :mode="$mode" :class="! $estTel ? 'xl:order-6' : ''" />
            @endif
            @if ($voir('fin'))
                <x-cartes.cellule label="Fin" :valeur="$job->fin?->format('d/m H:i')" taille="text-xs whitespace-nowrap" :mode="$mode"   :class="! $estTel ? 'xl:order-7' : ''" />
            @endif
        </div>
    @endif

    @if ($groupe(['client', 'projet', 'operateur']))
        <div class="grid grid-cols-2 {{ ! $estTel ? 'sm:grid-cols-3 xl:contents' : '' }} gap-x-4 gap-y-3">
            @if ($voir('client'))
                <x-cartes.cellule  label="Client" :valeur="$job->client?->nom" :mode="$mode"  :class="! $estTel ? 'xl:order-4' : ''" />
            @endif
            @if ($voir('projet'))
                <x-cartes.cellule label="Projet" :valeur="$job->projet?->nom" :mode="$mode" :class="! $estTel ? 'xl:order-5' : ''" />
            @endif
            @if ($voir('operateur'))
                <x-cartes.cellule   label="Opérateur" :valeur="$job->operateur?->nom" :mode="$mode" :class="! $estTel ? 'xl:order-8' : ''" />
            @endif
        </div>
    @endif

    @if ($voir('statut') || $afficherAction )
        <div class="order-first flex items-center justify-between gap-3 pb-3 border-b border-slate-100 {{ ! $estTel ? 'xl:contents' : '' }}">

            @if ($voir('statut'))
            <div @class([ 'self-stretch h-full py-1 flex flex-col items-start justify-center', 'xl:order-10 xl:sticky xl:z-30 xl:w-full xl:min-w-0 bg-white xl:pl-2 xl:items-center xl:shadow-[-6px_0_10px_-4px_rgba(0,0,0,0.06)]' => ! $estTel, 'xl:right-20' => ! $estTel && $afficherAction, 'xl:right-0'  => ! $estTel && ! $afficherAction, ])>
                <div class="flex flex-col items-center justify-center">
                    @if ($job->statut === 'en cours')
                        <span class="inline-flex items-center whitespace-nowrap space-x-1 px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider bg-cyan-100 text-cyan-800"> {{$job->statut}} </span>
                        <span
                            x-data="{
                                fin: @js($job->fin),
                                secondesRestantes: 0,
                                intervalle: null,
                                expire: false,
                                init() {
                                    this.calculerTempsRestant();
                                    this.intervalle = setInterval(() => this.calculerTempsRestant(), 1000);
                                    if (this.secondesRestantes == 0 && !this.expire) {
                                        this.expire = true;
                                        $wire.marquerJobTermine({{ $job->id }});
                                    }
                                },
                                calculerTempsRestant() {
                                    this.secondesRestantes = Math.max(
                                        0,
                                        Math.floor((Date.parse(this.fin) - Date.now()) / 1000)
                                    );
                                },
                                get tempsRestant() {
                                    const heures = Math.floor(this.secondesRestantes / 3600);
                                    const minutes = Math.floor((this.secondesRestantes % 3600) / 60);
                                    return heures > 0
                                        ? `${heures}h ${minutes.toString().padStart(2, '0')}m`
                                        : `${minutes}m`;
                                }
                            }"
                            x-text="tempsRestant"
                            class="text-[10px] font-semibold text-[#10203E] mt-1 font-body whitespace-nowrap"
                        ></span>
                    @endif
                    @if ($job->statut === 'en attente')
                        <span class="inline-flex items-center px-2.5 py-1 whitespace-nowrap rounded-full text-[10px] font-bold uppercase tracking-wider bg-[#ffbe00]/50 text-amber-800">En attente</span>
                    @endif
                    @if ($job->statut === 'terminé')
                        <span class="inline-flex items-center px-2.5 py-1 whitespace-nowrap rounded-full text-[10px] font-bold uppercase tracking-wider bg-emerald-100 text-emerald-800">Terminé</span>
                    @endif
                    @if ($job->statut === 'validé')
                        <span class="inline-flex items-center px-2.5 py-1 whitespace-nowrap rounded-full text-[10px] font-bold uppercase tracking-wider bg-orange-100 text-orange-900">Validé</span>
                    @endif
                    @if ($job->statut === 'arrêté')
                        <span class="inline-flex items-center px-2.5 py-1 whitespace-nowrap rounded-full text-[10px] font-bold uppercase tracking-wider bg-red-100 text-red-900">Arrêté</span>
                    @endif
                </div>
            </div>
            @endif

            @if ($afficherAction)
            <div @class([ 'self-stretch h-full flex items-center justify-around gap-2', 'xl:order-11 xl:sticky xl:right-0 xl:z-30 xl:w-full xl:min-w-0 bg-white xl:pl-2 xl:justify-center xl:gap-0' => ! $estTel,])>
                @if ($job->statut === 'en attente' || $job->statut === 'validé' )
                <button type="button" @click="modalAjout = true"  wire:click="$dispatch('modifier-job', { idJob: {{$job->id}} })"  class="flex items-center justify-center mr-2 text-[#E2912C] hover:text-[#ffbe00] hover:cursor-pointer transition-colors">
                    <x-icones.crayon class="w-6 h-6 hover:cursor-pointer" />
                </button>
                @endif
                @if ($job->statut === 'en cours')
                <button type="button" wire:click="stopJob({{ $job->id }})" class="flex items-center justify-center  text-red-500  hover:text-red-400 hover:cursor-pointer transition-colors">
                    <x-icones.stop  class="w-6 h-6 hover:cursor-pointer "  />
                </button>
                @endif
            </div>
            @endif

        </div>
    @endif

</div>