@php
    $uid = $this->getId();

    $etiquette = 'mb-2 block text-xs font-bold uppercase tracking-wider text-slate-700 font-sans';
    $champ = 'w-full rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2.5 text-base sm:text-sm text-slate-900 outline-none transition-all placeholder:text-slate-400 hover:border-slate-300 focus:border-[#10203E] focus:bg-white focus:ring-2 focus:ring-[#10203E]/15';
    $champAuto = 'w-full rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2.5 text-base sm:text-sm font-medium text-slate-800 outline-none transition-all hover:border-slate-300 focus:border-[#10203E] focus:bg-white focus:ring-2 focus:ring-[#10203E]/15';
    $boiteSuggestions = 'absolute left-0 right-0 z-[60] max-h-44 overflow-y-auto rounded-xl border border-slate-200 bg-white shadow-card';
    $optionSuggestion = 'block w-full px-3.5 py-2.5 text-left text-sm text-slate-700 transition-colors sm:py-2 hover:bg-slate-50 hover:text-[#10203E] hover:cursor-pointer';
    $boutonAjoutRapide = 'flex w-full items-center gap-1.5 border-t border-slate-100 bg-slate-50/70 px-3.5 py-2.5 text-left text-xs font-bold text-[#10203E] transition-colors sm:py-2 hover:bg-slate-100 hover:text-[#004e60] hover:cursor-pointer';
    $aide = 'mt-1 text-xs text-rose-600';
@endphp

<div
    @collab-charge.window="$nextTick(() => init())"
    @fermer-ajout.window="reinitialiser(); $wire.reinitialiser();"
    @option-rapide-selectionnee.window="
        if ($event.detail.champ === 'type') {
            saisie.type = $event.detail.nom;
            collab.type_id = $event.detail.id;
            active = null;
        }
    "
    x-data="{
        active: null,
        collab: $wire.$entangle('collab'),
        saisie: { type: '' },

        init() {
            this.reinitialiser();
            this.syncType();
        },

        reinitialiser() {
            this.active = null;
            this.saisie = { type: '' };
        },

        syncType() {
            const id = this.collab.type_id;
            if (!id) return;
            const item = this.liste('types').find((o) => Number(o.id) === Number(id));
            if (item) this.saisie.type = item.nom;
        },

        liste(nom) {
            const brut = this.$wire.suggestions?.[nom] ?? [];
            if (Array.isArray(brut)) return brut;
            return Object.entries(brut).map(([id, libelle]) => ({
                id: /^\d+$/.test(id) ? Number(id) : id,
                nom: libelle,
            }));
        },

        options(valeur) {
            const q = (valeur || '').trim().toLocaleLowerCase();
            return this.liste('types').filter((o) => o.nom.toLocaleLowerCase().includes(q));
        },

        correspondance(valeur) {
            const q = (valeur || '').trim().toLocaleLowerCase();
            return this.liste('types').find((o) => o.nom.toLocaleLowerCase() === q) ?? null;
        },

        saisirType(valeur) {
            this.active = 'type';
            this.collab.type_id = this.correspondance(valeur)?.id ?? null;
        },

        choisirType(option) {
            this.saisie.type = option.nom;
            this.collab.type_id = option.id;
            this.active = null;
        },

        choisirPremierType(event) {
            const premier = this.options(this.saisie.type)[0];
            if (!premier) return;
            event.preventDefault();
            this.choisirType(premier);
        },

        ouvrirAjoutType() {
            this.active = null;
            this.$dispatch('ouvrir-option-rapide', {
                type: 'type_collab',
                suggestionNom: this.saisie.type || ''
            });
        },

        genererMotDePasse(longueur = 12) {
            const minuscules = 'abcdefghjkmnpqrstuvwxyz';
            const majuscules = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
            const chiffres = '23456789';
            const tous = minuscules + majuscules + chiffres;

            const aleatoire = (jeu) => {
                const tableau = new Uint32Array(1);
                crypto.getRandomValues(tableau);
                return jeu[tableau[0] % jeu.length];
            };

            const chars = [
                aleatoire(minuscules),
                aleatoire(majuscules),
                aleatoire(chiffres),
            ];

            for (let i = chars.length; i < longueur; i++) {
                chars.push(aleatoire(tous));
            }

            for (let i = chars.length - 1; i > 0; i--) {
                const j = new Uint32Array(1);
                crypto.getRandomValues(j);
                const idx = j[0] % (i + 1);
                [chars[i], chars[idx]] = [chars[idx], chars[i]];
            }

            this.collab.mdp = chars.join('');
        }
    }"
>
    <div @click.self="$dispatch('fermer-ajout')" class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto overscroll-contain p-4 sm:p-6">
        <div
            :class="active === 'type' ? 'overflow-visible' : 'overflow-hidden'"
            class="relative my-auto flex h-[80dvh] w-full max-w-lg flex-col rounded-3xl border border-slate-200/90 bg-white shadow-modal sm:h-auto sm:max-h-[calc(100dvh-3rem)]"
        >

            <div class="relative z-10 flex items-center justify-between rounded-t-3xl border-b border-slate-100 bg-white px-6 py-4 sm:px-8 sm:py-5">
                <h2 id="{{ $uid }}-titre" class="text-lg font-bold tracking-tight text-slate-900">{{ $titreModal }}</h2>
                <button type="button" @click="$dispatch('fermer-ajout')" class="-mr-2 flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-slate-400 transition-colors hover:bg-slate-100 hover:cursor-pointer hover:text-slate-700 sm:mr-0 sm:h-9 sm:w-9">
                    <x-icones.close class="w-5 h-5" />
                </button>
            </div>

            <form id="{{ $uid }}-form" wire:submit="enregistrerCollab" @keydown.enter.prevent :class="active === 'type' ? 'overflow-visible' : 'overflow-y-auto'" class="custom-scroll relative z-10 flex-1 overscroll-contain p-5 font-body sm:p-8">
                <div class="space-y-5">
                    <div>
                        <label for="{{ $uid }}-nom" class="{{ $etiquette }}">Nom</label>
                        <input id="{{ $uid }}-nom" type="text" x-model="collab.nom" required class="{{ $champ }}">
                        @error('collab.nom')
                            <p class="{{ $aide }}">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- suggestion type -->
                    <div class="relative z-30" @click.outside="active === 'type' && (active = null)">
                        <label for="{{ $uid }}-type" class="{{ $etiquette }}">Type de collaborateur</label>
                        <input type="text" class="{{ $champAuto }}" id="{{ $uid }}-type" autocomplete="off"
                            x-model="saisie.type"
                            @focus="active = 'type'"
                            @input="saisirType($event.target.value)"
                            @keydown.enter="choisirPremierType($event)"
                            @keydown.escape="active = null">
                        <p x-show="saisie.type.trim() && collab.type_id === null && active !== 'type'" x-cloak style="display: none;" class="{{ $aide }}">
                            Choisissez un type dans la liste ou ajoutez-en un.
                        </p>
                        <div x-show="active === 'type'" x-cloak style="display: none;" class="{{ $boiteSuggestions }} z-50 top-full mt-1.5">
                            <template x-for="option in options(saisie.type)" :key="option.id">
                                <button type="button" x-text="option.nom" @click="choisirType(option)" class="{{ $optionSuggestion }}"></button>
                            </template>

                            <button type="button" @click="ouvrirAjoutType()" class="{{ $boutonAjoutRapide }}">
                                <span aria-hidden="true">+</span>
                                <span>Ajouter un type</span>
                            </button>
                        </div>
                        @error('collab.type_id')
                            <p class="{{ $aide }}">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="{{ $uid }}-mdp" class="{{ $etiquette }}">Mot de passe</label>
                        <div class="flex gap-2">
                            <input id="{{ $uid }}-mdp" type="text" x-model="collab.mdp" autocomplete="new-password" class="min-w-0 flex-1 {{ $champ }}">
                            <button
                                type="button"
                                @click="genererMotDePasse(12)"
                                class="flex-none rounded-xl border border-[#10203E] px-4 py-2.5 text-sm font-bold text-[#10203E] transition-colors hover:bg-[#10203E]/5 hover:cursor-pointer active:scale-95"
                            >
                                Générer
                            </button>
                        </div>
                        @error('collab.mdp')
                            <p class="{{ $aide }}">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </form>

            <div class="flex items-center justify-end gap-3 rounded-b-3xl border-t border-slate-100 bg-slate-50/80 px-6 py-4 sm:px-8">
                <button type="button" @click="$dispatch('fermer-ajout')" class="flex-1 rounded-xl px-4 py-3 text-sm font-semibold text-slate-600 transition-colors hover:bg-slate-200/60 hover:cursor-pointer hover:text-slate-900 sm:flex-none sm:py-2.5 sm:text-xs">
                    Annuler
                </button>
                <button type="submit" form="{{ $uid }}-form" wire:loading.attr="disabled" wire:target="enregistrerCollab" class="flex-1 rounded-xl bg-[#10203E] px-5 py-3 text-sm font-bold text-white shadow-sm transition-all hover:bg-[#004e60] hover:cursor-pointer active:scale-95 disabled:opacity-60 sm:flex-none sm:py-2.5 sm:text-xs">
                    {{ $boutonModal }}
                </button>
            </div>

        </div>
    </div>

    <livewire:admin.option-rapide-modal type="type_collab" />
</div>