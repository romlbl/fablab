<main class="flex flex-col gap-6"
    x-data="{ modalFiltres: false, modalAjout : false, modalDetails : false}" 
    @fermer-filtres.window="modalFiltres = false" 
    @fermer-ajout.window="modalAjout = false" 
    @fermer-details.window="modalDetails = false" 
    @ouvrir-details.window="modalDetails = true" 
    @keydown.escape.window="modalFiltres = false, modalAjout = false, modalDetails = false">

    <section>
        <div class="max-w-2xl mx-auto">
            <div class="relative flex items-center bg-surface-container-lowest rounded-full shadow-card border border-slate-200/80 px-4 py-3 sm:py-2.5">
                <x-icones.rechercher class="w-5 h-5 text-on-surface-variant material-symbols-outlined text-outline text-[20px] pointer-events-none mr-3" />
                <input wire:model.live.debounce.300ms="search" class="w-full min-w-0 text-body-md font-body-md text-on-surface placeholder:text-outline-variant bg-transparent border-0 focus:ring-0 focus:outline-none p-0" placeholder="Rechercher une machine..." type="text">
            </div>
        </div>
        <div class="w-full flex items-center justify-around md: justify-between ">
            <button type="button" @click="modalFiltres = true" class="flex-1 m-2 md:flex-none inline-flex items-center justify-center space-x-1.5 px-3.5 py-2.5 md:py-2 rounded-xl text-sm font-semibold text-slate-700 bg-white border border-slate-200 hover:bg-slate-50 hover:cursor-pointer transition-colors shadow-sm active:scale-95 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#10203E]">
                <x-icones.filtrer class=" h-4 w-4" />
                <span>Trier</span>
            </button>
            <button type="button" @click="modalAjout = true; $dispatch('ouvrir-ajout-machine')" class="flex-1 md:flex-none inline-flex items-center justify-center space-x-1.5 px-4 py-2.5 md:py-2 rounded-xl text-sm font-semibold text-white bg-[#10203E] hover:bg-[#004e60] hover:cursor-pointer shadow-sm transition-all active:scale-95 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#10203E] focus-visible:ring-offset-2">
                <x-icones.ajouter class="w-4 h-4" />
                <span class="whitespace-nowrap">Ajouter une machine</span>
            </button>
        </div>

    </section>

    <div x-show="modalFiltres" x-cloak @click.self="modalFiltres = false" class="fixed inset-0 z-50 flex items-center justify-center p-4 ">
        <x-filtres.modal :items="$items" />
    </div>

    <section class="w-full grid grid-cols-2 items-start gap-3 p-2 md:flex md:flex-row md:flex-wrap md:gap-6">
        @foreach ($this->resultats as $machine)
            <x-cartes.machine-carte :machine="$machine" modifiable='true'  :key="'results-' . md5($search)" />
        @endforeach
    </section>

    <div x-show="modalAjout" x-cloak @click.self="modalAjout = false" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm">
        <livewire:admin.machine-modal />
    </div>

    <div x-show="modalDetails" x-cloak @click.self="modalDetails = false" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm">
        <livewire:admin.machine-detail-modal />
    </div>

</main> 