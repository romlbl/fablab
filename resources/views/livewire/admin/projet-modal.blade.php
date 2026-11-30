@php
    $uid = $this->getId();
@endphp

<div
    @fermer-ajout.window="$dispatch('cropper-discard'); $wire.reinitialiser();"
>
    <div @click.self="$dispatch('fermer-ajout')" class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto overscroll-contain p-4 sm:p-6">
        <div class="my-auto flex h-[80dvh] w-full max-w-2xl flex-col overflow-hidden rounded-3xl border border-slate-200/90 bg-white shadow-modal sm:h-auto sm:max-h-[calc(100dvh-3rem)]">

            <div class="flex items-center justify-between border-b border-slate-100 bg-white px-6 py-4 sm:px-8 sm:py-5">
                <h2 id="{{ $uid }}-titre" class="text-lg font-bold tracking-tight text-slate-900">{{ $titreModal }}</h2>
                <button type="button" @click="$dispatch('fermer-ajout')" class="-mr-2 flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-slate-400 transition-colors hover:bg-slate-100 hover:cursor-pointer hover:text-slate-700 sm:mr-0 sm:h-9 sm:w-9">
                    <x-icones.close class="w-5 h-5" />
                </button>
            </div>

            <form id="{{ $uid }}-form" wire:submit="enregistrerProjet" class="flex-1 overflow-y-auto p-6 sm:px-8">
                <livewire:admin.champ-cropper-image
                    ratio="16/9"
                    folder="projets"
                    filename="couverture-projet"
                    wire:model="imagePath"
                />
            </form>

            <div class="flex items-center justify-end gap-3 border-t border-slate-100 bg-slate-50/80 px-6 py-4 sm:px-8">
                <button
                    type="button"
                    @click="$dispatch('fermer-ajout')"
                    class="flex-1 rounded-xl px-4 py-3 text-sm font-semibold text-slate-600 transition-colors hover:bg-slate-200/60 hover:cursor-pointer hover:text-slate-900 sm:flex-none sm:py-2.5 sm:text-xs"
                >Annuler</button>
                <button
                    type="submit"
                    form="{{ $uid }}-form"
                    wire:loading.attr="disabled"
                    wire:target="enregistrerProjet"
                    class="flex-1 rounded-xl bg-[#10203E] px-5 py-3 text-sm font-bold text-white shadow-sm transition-all hover:bg-[#004e60] hover:cursor-pointer active:scale-95 disabled:opacity-60 sm:flex-none sm:py-2.5 sm:text-xs"
                >{{ $boutonModal }}</button>
            </div>

        </div>
    </div>
</div>