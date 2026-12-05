<div class="w-full h-full flex flex-col min-h-0" 
    x-data="{ modalFiltres: false, modalExport : false, modalAjout : false,  }" 
    @fermer-filtres.window="modalFiltres = false" 
    @fermer-export.window="modalExport = false" 
    @fermer-ajout.window="modalAjout = false" 
    @keydown.escape.window="modalFiltres = false, modalExport = false, modalAjout = false">
    <section class="w-full flex flex-col gap-4 xl:flex-row  xl: items-center xl:justify-between p-1">
        <div class="w-full xl:w-2xl">
            <div class="flex items-center bg-surface-container-lowest rounded-full shadow-card border border-slate-200/80 px-4 py-3 sm:py-2.5">
                <x-icones.rechercher class="w-5 h-5 text-on-surface-variant material-symbols-outlined text-outline text-[20px] pointer-events-none mr-3" />
                <input wire:model.live.debounce.300ms="recherche" type="text" placeholder="Rechercher un job..." class="w-full min-w-0 text-body-md font-body-md text-on-surface placeholder:text-outline-variant bg-transparent border-0 focus:ring-0 focus:outline-none p-0" placeholder="Rechercher un projet..." type="text">
            </div>
        </div>
        <div class="flex w-full justify-end items-center gap-2.5 xl:w-fit">
            <button type="button" @click="modalExport = true" class="flex-1 md:flex-none inline-flex items-center justify-center space-x-1.5 px-3.5 py-2.5 md:py-2 rounded-xl text-sm font-semibold text-slate-700 bg-white border border-slate-200 hover:bg-slate-50 hover:cursor-pointer transition-colors shadow-sm active:scale-95 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#10203E]">
                <x-icones.telecharger class="w-4 h-4" />
                <span class="whitespace-nowrap" >Exporter</span>
            </button>
            <button type="button" @click="modalAjout = true"  class="flex-1 md:flex-none inline-flex items-center justify-center space-x-1.5 px-4 py-2.5 md:py-2 rounded-xl text-sm font-semibold text-white bg-[#10203E] hover:bg-[#004e60] hover:cursor-pointer shadow-sm transition-all active:scale-95 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#10203E] focus-visible:ring-offset-2">
                <x-icones.ajouter class="w-4 h-4" />
                <span class="whitespace-nowrap" >Ajouter un job</span>
            </button>
        </div>

    </section>

    <!--jobs -->
    <section wire:key="section-jobs" class="flex flex-1 flex-col min-h-0">

        <div>
            <button type="button" @click="modalFiltres = true" class="flex-1 m-2 md:flex-none inline-flex items-center justify-center space-x-1.5 px-3.5 py-2.5 md:py-2 rounded-xl text-sm font-semibold text-slate-700 bg-white border border-slate-200 hover:bg-slate-50 hover:cursor-pointer transition-colors shadow-sm active:scale-95 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#10203E]">
                <x-icones.filtrer class=" h-4 w-4" />
                <span>Trier</span>
            </button>
        </div>

        <div x-show="modalFiltres" x-cloak @click.self="modalFiltres = false" class="fixed inset-0 z-50 flex items-center justify-center p-4 ">
            <x-filtres.modal :items="$items" />
        </div>

        <div x-show="modalExport" x-cloak x-transition.opacity @click.self="modalExport = false" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm">           
            <livewire:commun.export-modal :filtres="$filtres" :items="$items" :key="'export-' . md5(json_encode($filtres))" />
        </div>

        <div x-show="modalAjout" x-cloak @click.self="modalAjout = false" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm">
            <livewire:commun.job-modal :prerempli="$valeursDefaults" />
        </div>

        <div class="w-full flex-1 min-h-0 overflow-auto scrollbar-none xl:[scrollbar-width:thin]">
            <livewire:commun.liste-jobs :filtres="$filtres" :recherche="$recherche" :key="'liste-jobs-' . md5(json_encode($filtres))" />
        </div>
    </section>

</div>
 