<div class="w-[90vw] max-w-[540px] sm:w-full rounded-3xl border border-brand-border bg-white shadow-2xl p-6 sm:p-8 md:p-10 text-brand-navy">
    <div class="flex items-start justify-between gap-4 pb-6 border-b border-brand-border/70">
        <h2 class="min-w-0 font-display text-xl sm:text-2xl font-bold text-brand-navy">
            Modifier le mot de passe
        </h2>
        <button type="button"
                @click="modalMdp = false"
                aria-label="Fermer"
                class="-mr-2 -mt-1 inline-flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-xl text-slate-400 transition-colors hover:bg-brand-input hover:text-brand-navy cursor-pointer touch-manipulation focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-cyan">
            <span class="text-2xl leading-none" aria-hidden="true">×</span>
        </button>
    </div>

    <form wire:submit="mettreAJourMotDePasse" class="mt-6 space-y-5 md:space-y-6">
        {{-- Mot de passe actuel --}}
        <div class="space-y-2.5" x-data="{ voir: false }">
            <label for="current-password-input" class="block font-display text-base font-semibold text-brand-navy">
                Mot de passe actuel
            </label>
            <div class="relative">
                <input id="current-password-input"
                       name="current_password"
                       :type="voir ? 'text' : 'password'"
                       wire:model="motDePasseActuel"
                       autocomplete="current-password"
                       required
                       class="block w-full min-w-0 h-14 pl-4 sm:pl-5 pr-12 rounded-2xl bg-brand-input border border-brand-border text-brand-navy text-base placeholder:text-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-cyan focus:border-brand-cyan transition-all">
                <button type="button"
                        @click="voir = !voir"
                        class="absolute right-2 top-1/2 -translate-y-1/2 w-10 h-10 flex items-center justify-center rounded-xl text-[#64748B] hover:text-brand-navy focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-cyan transition-colors cursor-pointer touch-manipulation">
                    <span x-show="!voir" x-cloak>
                        <x-dynamic-component component="icones.oeil-ouvert" class="w-5 h-5" />
                    </span>
                    <span x-show="voir" x-cloak>
                        <x-dynamic-component component="icones.oeil-ferme" class="w-5 h-5" />
                    </span>
                </button>
            </div>
            @error('motDePasseActuel')
                <p class="text-sm text-red-600" role="alert">{{ $message }}</p>
            @enderror
        </div>

        {{-- Nouveau mot de passe --}}
        <div class="space-y-2.5" x-data="{ voir: false }">
            <label for="new-password-input" class="block font-display text-base font-semibold text-brand-navy">
                Nouveau mot de passe
            </label>
            <div class="relative">
                <input id="new-password-input"
                       name="new_password"
                       :type="voir ? 'text' : 'password'"
                       wire:model="nouveauMotDePasse"
                       autocomplete="new-password"
                       minlength="8"
                       required
                       class="block w-full min-w-0 h-14 pl-4 sm:pl-5 pr-12 rounded-2xl bg-brand-input border border-brand-border text-brand-navy text-base placeholder:text-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-cyan focus:border-brand-cyan transition-all">
                <button type="button"
                        @click="voir = !voir"
                        class="absolute right-2 top-1/2 -translate-y-1/2 w-10 h-10 flex items-center justify-center rounded-xl text-[#64748B] hover:text-brand-navy focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-cyan transition-colors cursor-pointer touch-manipulation">
                    <span x-show="!voir" x-cloak>
                        <x-dynamic-component component="icones.oeil-ouvert" class="w-5 h-5" />
                    </span>
                    <span x-show="voir" x-cloak>
                        <x-dynamic-component component="icones.oeil-ferme" class="w-5 h-5" />
                    </span>
                </button>
            </div>
            @error('nouveauMotDePasse')
                <p class="text-sm text-red-600" role="alert">{{ $message }}</p>
            @enderror
        </div>

        {{-- Confirmation du mot de passe --}}
        <div class="space-y-2.5" x-data="{ voir: false }">
            <label for="confirm-password-input" class="block font-display text-base font-semibold text-brand-navy">
                Confirmation du mot de passe
            </label>
            <div class="relative">
                <input id="confirm-password-input"
                       name="new_password_confirmation"
                       :type="voir ? 'text' : 'password'"
                       wire:model="confirmationMotDePasse"
                       autocomplete="new-password"
                       minlength="8"
                       required
                       class="block w-full min-w-0 h-14 pl-4 sm:pl-5 pr-12 rounded-2xl bg-brand-input border border-brand-border text-brand-navy text-base placeholder:text-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-cyan focus:border-brand-cyan transition-all">
                <button type="button"
                        @click="voir = !voir"
                        class="absolute right-2 top-1/2 -translate-y-1/2 w-10 h-10 flex items-center justify-center rounded-xl text-[#64748B] hover:text-brand-navy focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-cyan transition-colors cursor-pointer touch-manipulation">
                    <span x-show="!voir" x-cloak>
                        <x-dynamic-component component="icones.oeil-ouvert" class="w-5 h-5" />
                    </span>
                    <span x-show="voir" x-cloak>
                        <x-dynamic-component component="icones.oeil-ferme" class="w-5 h-5" />
                    </span>
                </button>
            </div>
            @error('confirmationMotDePasse')
                <p class="text-sm text-red-600" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div class="pt-2 md:pt-4 flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-end gap-3">
            <button type="button"
                    @click="modalMdp = false"
                    class="w-full sm:w-auto justify-center font-display font-semibold text-base px-6 py-3 text-brand-navy transition-all duration-200 flex items-center gap-2 rounded-2xl cursor-pointer touch-manipulation focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-cyan">
                Annuler
            </button>

            <button type="submit"
                    wire:loading.attr="disabled"
                    class="w-full sm:w-auto justify-center font-display font-semibold text-base px-8 py-3 bg-brand-navy hover:bg-brand-navy-light text-white shadow-md hover:shadow-lg transition-all duration-200 transform active:scale-95 flex items-center gap-2 border border-brand-navy rounded-2xl cursor-pointer touch-manipulation focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-cyan focus-visible:ring-offset-2 disabled:opacity-50">
                <span wire:loading.remove wire:target="mettreAJourMotDePasse">Valider le changement</span>
                <span wire:loading wire:target="mettreAJourMotDePasse">Validation...</span>
            </button>
        </div>
    </form>
</div>