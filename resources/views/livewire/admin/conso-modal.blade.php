@php
    $uid = $this->getId();

    $etiquette = 'mb-2 block text-xs font-bold uppercase tracking-wider text-slate-700 font-sans';
    $champ = 'w-full rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2.5 text-base sm:text-sm text-slate-900 outline-none transition-all placeholder:text-slate-400 hover:border-slate-300 focus:border-[#10203E] focus:bg-white focus:ring-2 focus:ring-[#10203E]/15';
    $champAuto = 'w-full rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2.5 text-base sm:text-sm font-medium text-slate-800 outline-none transition-all hover:border-slate-300 focus:border-[#10203E] focus:bg-white focus:ring-2 focus:ring-[#10203E]/15';
    $boiteSuggestions = 'absolute left-0 right-0 z-50 max-h-44 overflow-y-auto rounded-xl border border-slate-200 bg-white shadow-card';
    $optionSuggestion = 'block w-full px-3.5 py-2.5 text-left text-sm text-slate-700 transition-colors sm:py-2 hover:bg-slate-50 hover:text-[#10203E] hover:cursor-pointer';
    $boutonAjoutRapide = 'flex w-full items-center gap-1.5 border-t border-slate-100 bg-slate-50/70 px-3.5 py-2.5 text-left text-xs font-bold text-[#10203E] transition-colors sm:py-2 hover:bg-slate-100 hover:text-[#004e60] hover:cursor-pointer';
    $aide = 'mt-1 text-xs text-rose-600';
@endphp

<div
    @conso-charge.window="$nextTick(() => init())"
    @fermer-ajout.window="$dispatch('cropper-discard'); reinitialiser(); $wire.reinitialiser();"
    @option-rapide-selectionnee.window="if (Object.prototype.hasOwnProperty.call(saisie, $event.detail.champ)) { saisie[$event.detail.champ] = $event.detail.nom; conso[$event.detail.champ + '_id'] = $event.detail.id; active = null; }"
    x-data="{
        active: null,
        conso: $wire.$entangle('conso'),
        saisie: { categorie: '', unite: '', fournisseur: '', format: '' },

        init() {
            this.reinitialiser();
            this.syncChamp('categorie', 'categories');
            this.syncChamp('unite', 'unites');
            this.syncChamp('fournisseur', 'fournisseurs');
            this.syncChamp('format', 'formats');
        },

        reinitialiser() {
            this.active = null;
            this.saisie = { categorie: '', unite: '', fournisseur: '', format: '' };
        },

        syncChamp(champ, listeNom) {
            const id = this.conso[champ + '_id'];
            if (!id) return;
            const item = this.liste(listeNom).find((o) => Number(o.id) === Number(id));
            if (item) this.saisie[champ] = item.nom;
        },

        liste(nom) {
            const brut = this.$wire.suggestions?.[nom] ?? [];
            if (Array.isArray(brut)) return brut;
            return Object.entries(brut).map(([id, libelle]) => ({
                id: /^\d+$/.test(id) ? Number(id) : id,
                nom: libelle,
            }));
        },

        options(nom, valeur) {
            const q = (valeur || '').trim().toLocaleLowerCase();
            return this.liste(nom).filter((o) => o.nom.toLocaleLowerCase().includes(q));
        },

        correspondance(nom, valeur) {
            const q = (valeur || '').trim().toLocaleLowerCase();
            return this.liste(nom).find((o) => o.nom.toLocaleLowerCase() === q) ?? null;
        },

        saisir(champ, nom, valeur) {
            this.active = champ;
            this.conso[champ + '_id'] = this.correspondance(nom, valeur)?.id ?? null;
        },

        choisir(champ, option) {
            this.saisie[champ] = option.nom;
            this.conso[champ + '_id'] = option.id;
            this.active = null;
        },

        choisirPremier(event, champ, nom) {
            const premier = this.options(nom, this.saisie[champ])[0];
            if (!premier) return;
            event.preventDefault();
            this.choisir(champ, premier);
        },

        ouvrirAjoutOption(type, champ) {
            this.active = null;
            this.$dispatch('ouvrir-option-rapide', {
                type,
                suggestionNom: this.saisie[champ] || ''
            });
        }
    }"
>
    <div @click.self="$dispatch('fermer-ajout')" class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto overscroll-contain p-4 sm:p-6">
        <div class="my-auto flex h-[80dvh] w-full max-w-2xl flex-col overflow-hidden rounded-3xl border border-slate-200/90 bg-white shadow-modal sm:h-auto sm:max-h-[calc(100dvh-3rem)]">

            <div class="flex items-center justify-between border-b border-slate-100 bg-white px-6 py-4 sm:px-8 sm:py-5">
                <h2 id="{{ $uid }}-nom" class="text-lg font-bold tracking-tight text-slate-900">{{ $titreModal }}</h2>
                <button type="button" @click="$dispatch('fermer-ajout')" class="-mr-2 flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-slate-400 transition-colors hover:bg-slate-100 hover:cursor-pointer hover:text-slate-700 sm:mr-0 sm:h-9 sm:w-9">
                    <x-icones.close class="w-5 h-5" />
                </button>
            </div>

            <form id="{{ $uid }}-form" wire:submit="enregistrerConso" @keydown.enter.prevent class="custom-scroll flex-1 overflow-y-auto overscroll-contain p-5 font-body sm:p-8">
                <div class="flex flex-col items-center gap-6 md:flex-row md:items-start">
                    <div class="w-40 shrink-0">
                        <livewire:commun.champ-cropper-image
                            ratio="2/3"
                            folder="consommables"
                            filename="couverture-conso"
                            wire:model="cheminImage"
                        />
                        @error('cheminImage')
                            <p class="{{ $aide }}">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="w-full min-w-0 flex-1 space-y-5">
                        <div>
                            <label for="{{ $uid }}-nom-input" class="{{ $etiquette }}">Intitulé</label>
                            <input id="{{ $uid }}-nom-input" type="text" x-model="conso.nom" required class="{{ $champ }}">
                            @error('conso.nom')
                                <p class="{{ $aide }}">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="{{ $uid }}-description" class="{{ $etiquette }}">Description</label>
                            <textarea id="{{ $uid }}-description" rows="4" x-model="conso.description" class="{{ $champ }} resize-y"></textarea>
                            @error('conso.description')
                                <p class="{{ $aide }}">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- suggestion catégorie -->
                        <div class="relative" @click.outside="active === 'categorie' && (active = null)">
                            <label for="{{ $uid }}-categorie" class="{{ $etiquette }}">Catégorie</label>
                            <input type="text" class="{{ $champAuto }}" id="{{ $uid }}-categorie" autocomplete="off"
                                x-model="saisie.categorie"
                                @focus="active = 'categorie'"
                                @input="saisir('categorie', 'categories', $event.target.value)"
                                @keydown.enter="choisirPremier($event, 'categorie', 'categories')"
                                @keydown.escape="active = null">
                            <p x-show="saisie.categorie.trim() && conso.categorie_id === null && active !== 'categorie'" x-cloak style="display: none;" class="{{ $aide }}">
                                Choisissez une valeur dans la liste ou ajoutez-en une.
                            </p>
                            <div x-show="active === 'categorie'" x-cloak style="display: none;" class="{{ $boiteSuggestions }} bottom-full mb-1.5">
                                <template x-for="option in options('categories', saisie.categorie)" :key="option.id">
                                    <button type="button" x-text="option.nom" @click="choisir('categorie', option)" class="{{ $optionSuggestion }}"></button>
                                </template>

                                <button type="button" @click="ouvrirAjoutOption('categorie_conso', 'categorie')" class="{{ $boutonAjoutRapide }}">
                                    <span aria-hidden="true">+</span>
                                    <span>Ajouter une catégorie</span>
                                </button>
                            </div>
                            @error('conso.categorie_id')
                                <p class="{{ $aide }}">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <!-- suggestion unité -->
                            <div class="relative" @click.outside="active === 'unite' && (active = null)">
                                <label for="{{ $uid }}-unite" class="{{ $etiquette }}">Unité</label>
                                <input type="text" class="{{ $champAuto }}" id="{{ $uid }}-unite" autocomplete="off"
                                    x-model="saisie.unite"
                                    @focus="active = 'unite'"
                                    @input="saisir('unite', 'unites', $event.target.value)"
                                    @keydown.enter="choisirPremier($event, 'unite', 'unites')"
                                    @keydown.escape="active = null">
                                <p x-show="saisie.unite.trim() && conso.unite_id === null && active !== 'unite'" x-cloak style="display: none;" class="{{ $aide }}">
                                    Choisissez une valeur dans la liste ou ajoutez-en une.
                                </p>
                                <div x-show="active === 'unite'" x-cloak style="display: none;" class="{{ $boiteSuggestions }} bottom-full mb-1.5">
                                    <template x-for="option in options('unites', saisie.unite)" :key="option.id">
                                        <button type="button" x-text="option.nom" @click="choisir('unite', option)" class="{{ $optionSuggestion }}"></button>
                                    </template>

                                    <button type="button" @click="ouvrirAjoutOption('unite', 'unite')" class="{{ $boutonAjoutRapide }}">
                                        <span aria-hidden="true">+</span>
                                        <span>Ajouter une unité</span>
                                    </button>
                                </div>
                                @error('conso.unite_id')
                                    <p class="{{ $aide }}">{{ $message }}</p>
                                @enderror
                            </div>

                            <!-- suggestion fournisseur -->
                            <div class="relative" @click.outside="active === 'fournisseur' && (active = null)">
                                <label for="{{ $uid }}-fournisseur" class="{{ $etiquette }}">Fournisseur</label>
                                <input type="text" class="{{ $champAuto }}" id="{{ $uid }}-fournisseur" autocomplete="off"
                                    x-model="saisie.fournisseur"
                                    @focus="active = 'fournisseur'"
                                    @input="saisir('fournisseur', 'fournisseurs', $event.target.value)"
                                    @keydown.enter="choisirPremier($event, 'fournisseur', 'fournisseurs')"
                                    @keydown.escape="active = null">
                                <p x-show="saisie.fournisseur.trim() && conso.fournisseur_id === null && active !== 'fournisseur'" x-cloak style="display: none;" class="{{ $aide }}">
                                    Choisissez une valeur dans la liste ou ajoutez-en un.
                                </p>
                                <div x-show="active === 'fournisseur'" x-cloak style="display: none;" class="{{ $boiteSuggestions }} bottom-full mb-1.5">
                                    <template x-for="option in options('fournisseurs', saisie.fournisseur)" :key="option.id">
                                        <button type="button" x-text="option.nom" @click="choisir('fournisseur', option)" class="{{ $optionSuggestion }}"></button>
                                    </template>

                                    <button type="button" @click="ouvrirAjoutOption('fournisseur', 'fournisseur')" class="{{ $boutonAjoutRapide }}">
                                        <span aria-hidden="true">+</span>
                                        <span>Ajouter un fournisseur</span>
                                    </button>
                                </div>
                                @error('conso.fournisseur_id')
                                    <p class="{{ $aide }}">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <!-- suggestion format -->
                            <div class="relative" @click.outside="active === 'format' && (active = null)">
                                <label for="{{ $uid }}-format" class="{{ $etiquette }}">Format</label>
                                <input type="text" class="{{ $champAuto }}" id="{{ $uid }}-format" autocomplete="off"
                                    x-model="saisie.format"
                                    @focus="active = 'format'"
                                    @input="saisir('format', 'formats', $event.target.value)"
                                    @keydown.enter="choisirPremier($event, 'format', 'formats')"
                                    @keydown.escape="active = null">
                                <p x-show="saisie.format.trim() && conso.format_id === null && active !== 'format'" x-cloak style="display: none;" class="{{ $aide }}">
                                    Choisissez une valeur dans la liste ou ajoutez-en un.
                                </p>
                                <div x-show="active === 'format'" x-cloak style="display: none;" class="{{ $boiteSuggestions }} bottom-full mb-1.5">
                                    <template x-for="option in options('formats', saisie.format)" :key="option.id">
                                        <button type="button" x-text="option.nom" @click="choisir('format', option)" class="{{ $optionSuggestion }}"></button>
                                    </template>

                                    <button type="button" @click="ouvrirAjoutOption('format', 'format')" class="{{ $boutonAjoutRapide }}">
                                        <span aria-hidden="true">+</span>
                                        <span>Ajouter un format</span>
                                    </button>
                                </div>
                                @error('conso.format_id')
                                    <p class="{{ $aide }}">{{ $message }}</p>
                                @enderror
                            </div>
 
                            <!-- prix unitaire -->
                            <div>
                                <label for="{{ $uid }}-prix" class="{{ $etiquette }}">Prix unitaire</label>
                                <input id="{{ $uid }}-prix" type="number" step="0.001" min="0" inputmode="decimal" x-model="conso.prix" placeholder="0.000" class="{{ $champ }}">
                                @error('conso.prix')
                                    <p class="{{ $aide }}">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>
            </form>

            <div class="flex items-center justify-end gap-3 border-t border-slate-100 bg-slate-50/80 px-6 py-4 sm:px-8">
                <button type="button" @click="$dispatch('fermer-ajout')" class="flex-1 rounded-xl px-4 py-3 text-sm font-semibold text-slate-600 transition-colors hover:bg-slate-200/60 hover:cursor-pointer hover:text-slate-900 sm:flex-none sm:py-2.5 sm:text-xs">
                    Annuler
                </button>
                <button type="submit" form="{{ $uid }}-form" wire:loading.attr="disabled" wire:target="enregistrerConso" class="flex-1 rounded-xl bg-[#10203E] px-5 py-3 text-sm font-bold text-white shadow-sm transition-all hover:bg-[#004e60] hover:cursor-pointer active:scale-95 disabled:opacity-60 sm:flex-none sm:py-2.5 sm:text-xs">
                    {{ $boutonModal }}
                </button>
            </div>

        </div>
    </div>

    <livewire:admin.option-rapide-modal type="categorie_conso" />
</div>