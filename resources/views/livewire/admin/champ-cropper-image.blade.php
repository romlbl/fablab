<div
    x-data="cropperImage({ aspectRatio: {{ $this->aspectRatioFloat }} })"
    x-on:keydown.escape.window="if ($refs.cropDialog?.open) { $event.preventDefault(); closeModal(); }"
    class="mx-auto w-full max-w-xs">
    <input
        x-ref="fileInput"
        type="file"
        accept="image/*"
        class="hidden"
        x-on:change="onFileSelected($event)" >

    <div
        style="aspect-ratio: {{ $this->cssAspectRatio }};"
        class="relative w-full overflow-hidden rounded-2xl border-2 border-dashed border-slate-200 bg-slate-100 transition-colors hover:border-[#10203E]/40 hover:bg-slate-50">
        @if ($this->previewUrl)
            <img
                src="{{ $this->previewUrl }}"
                alt="Aperçu de l'image"
                class="h-full w-full object-cover" >

            <button
                type="button"
                x-on:click="openFilePicker()"
                aria-label="Remplacer l'image"
                class="absolute inset-0 flex items-end justify-start bg-gradient-to-t from-slate-950/50 via-transparent to-transparent p-3 text-xs font-semibold text-white opacity-0 transition-opacity hover:opacity-100 focus:opacity-100">
                Modifier l'image
            </button>

            <button
                type="button"
                wire:click="removeImage"
                wire:loading.attr="disabled"
                aria-label="Supprimer l'image"
                class="absolute top-2.5 right-2.5 z-10 flex h-8 w-8 items-center justify-center rounded-full bg-slate-900/75 text-white shadow-sm transition-colors hover:bg-red-600 focus:outline-none focus:ring-2 focus:ring-red-500"
            >
                 <x-icones.poubelle class="w-5 h-5" />
            </button>
        @else
            <button
                type="button"
                x-on:click="openFilePicker()"
                wire:loading.attr="disabled"
                aria-label="Ajouter une image"
                class="flex h-full w-full flex-col items-center justify-center gap-1 text-slate-400 transition-colors hover:text-[#10203E]">
                 <x-icones.ajouter class="w-5 h-5" />
            </button>
        @endif
    </div>

    @error('croppedUpload')
        <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
    @enderror

    <dialog
        x-ref="cropDialog"
        class="fixed inset-0 m-auto max-h-[90dvh] w-[calc(100%-2rem)] max-w-xl rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-950/70"
    >
        <div class="flex flex-col overflow-hidden rounded-2xl">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-3.5">
                <h3 class="text-sm font-bold text-slate-900">
                    Recadrer l'image
                </h3>
                <button
                    type="button"
                    x-on:click="closeModal()"
                    aria-label="Fermer le recadrage"
                    class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-700"
                >
                    <x-icones.close class="w-5 h-5" />
                </button>
            </div>

            <div class="bg-slate-950 p-4">
                <div class="h-72 w-full overflow-hidden sm:h-80">
                    <img
                        x-ref="cropImage"
                        :src="imageSrc"
                        alt="Image à recadrer"
                        class="block max-w-full"
                    >
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 bg-slate-50 px-5 py-3">
                <div class="flex items-center gap-1.5">
                    <button type="button" x-on:click="zoom(0.1)" class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100">Zoom +</button>
                    <button type="button" x-on:click="zoom(-0.1)" class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100">Zoom -</button>
                    <button type="button" x-on:click="rotate(-90)" class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100">↺ -90°</button>
                    <button type="button" x-on:click="rotate(90)" class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100">↻ +90°</button>
                    <button type="button" x-on:click="reset()" class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-100">Reset</button>
                </div>

                <div class="flex items-center gap-2">
                    <button type="button" x-on:click="closeModal()" class="rounded-xl px-3.5 py-2 text-xs font-bold text-slate-600 hover:bg-slate-200/70">
                        Annuler
                    </button>
                    <button
                        type="button"
                        x-on:click="applyCrop()"
                        :disabled="isSubmitting"
                        class="rounded-xl bg-[#10203E] px-4 py-2 text-xs font-bold text-white transition-colors hover:bg-[#00566a] disabled:opacity-50"
                    >
                        <span x-show="!isSubmitting">Valider</span>
                        <span x-show="isSubmitting">Enregistrement...</span>
                    </button>
                </div>
            </div>
        </div>
    </dialog>
</div>