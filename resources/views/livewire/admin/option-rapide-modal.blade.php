<div>
    @if ($ouverte)
        <div @keydown.escape.window="$wire.fermer()" @click.self="$wire.fermer()" class="fixed inset-0 z-[60] flex items-center justify-center overflow-y-auto bg-slate-950/50 p-4">
            <div class="w-full max-w-md overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                    <h3 class="text-base font-bold text-slate-900">{{$titre}}</h3>
                    <button type="button" wire:click="fermer" class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-700 hover:cursor-pointer">
                        <x-icones.close class="w-4 h-4" />
                    </button>
                </div>

                <form wire:submit="enregistrerCategorie" class="space-y-4 p-5">
                    <div>
                        <label for="option-rapide-categorie-nom" class="mb-2 block text-xs font-bold uppercase tracking-wider text-slate-700">
                            Nom de la catégorie
                        </label>
                        <input id="option-rapide-categorie-nom" type="text" wire:model.defer="nom" autofocus class="w-full rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2.5 text-sm text-slate-900 outline-none transition-all focus:border-[#10203E] focus:bg-white focus:ring-2 focus:ring-[#10203E]/15">
                        @error('nom')
                            <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                        @enderror

                        @if ($table === 'categories')
                            <div class="mt-3 flex items-center gap-2.5">
                                <input id="option-rapide-type-machine" type="checkbox" wire:model.defer="typeMachine" checked class="h-4 w-4 rounded border-slate-300 text-[#10203E] transition-colors focus:ring-2 focus:ring-[#10203E]/20 hover:cursor-pointer">
                                <label for="option-rapide-type-machine" class="text-sm font-medium text-slate-700 hover:cursor-pointer">
                                    Catégorie machine
                                </label>
                            </div>
                        @endif
                    </div>

                    <div class="flex justify-end gap-2.5 border-t border-slate-100 pt-4">
                        <button type="button" wire:click="fermer" class="rounded-xl px-4 py-2 text-xs font-bold text-slate-600 transition-colors hover:bg-slate-100 hover:cursor-pointer">
                            Annuler
                        </button>
                        <button type="submit" wire:loading.attr="disabled" wire:target="enregistrerCategorie" class="rounded-xl bg-[#10203E] px-4 py-2 text-xs font-bold text-white shadow-sm transition-colors hover:bg-[#004e60] hover:cursor-pointer disabled:opacity-60">
                            Ajouter
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>