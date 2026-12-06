@props(['machine', 'modifiable' => false])

@php($aImage = filled($machine->chemin_image))

<article @click="$dispatch('ouvrir-details')"  wire:click="$dispatch('details-machine', { idMachine: {{$machine->id}} })" @class(['group relative flex h-[300px] md:h-[520px]  w-full max-w-[280px] flex-col items-center gap-2.5 overflow-hidden rounded-2xl border border-slate-200/80 bg-white px-6 py-4 shadow-sm transition-shadow hover:shadow-md', 'justify-between' => ! $aImage,])>
    @if (session('auth_role') === 'admin' && $modifiable)
        <div class="absolute top-3 right-3 z-10 flex gap-2">
            <button type="button" @click="modalAjout = true" onclick="event.preventDefault(); event.stopPropagation();" wire:click="$dispatch('modifier-machine', { idMachine: {{$machine->id}} })"
                    class="inline-flex h-10 w-10 sm:h-9 sm:w-9 items-center justify-center rounded-xl border border-slate-200 bg-white/95 backdrop-blur text-[#E2912C] hover:text-[#ffbe00] hover:bg-slate-50 shadow-sm hover:cursor-pointer transition-colors">
                <x-icones.crayon class="w-5 h-5" />
            </button>
            <button type="button" onclick="event.preventDefault(); event.stopPropagation();"  wire:click="archiverMachine({{$machine->id}})"
                    class="inline-flex h-10 w-10 sm:h-9 sm:w-9 items-center justify-center rounded-xl border border-slate-200 bg-white/95 backdrop-blur text-red-500 hover:text-red-400 hover:bg-slate-50 shadow-sm hover:cursor-pointer transition-colors">
                @if ($machine->date_archive === null)
                    <x-icones.archive class="w-5 h-5" />
                @else
                    <x-icones.archive_plein class="w-5 h-5" />
                @endif
            </button>
        </div>
    @endif  
    @if ($aImage)
        <img class="aspect-[2/3] h-auto w-[75%] shrink-0 rounded-2xl object-cover object-center shadow-sm" loading="lazy" src="{{ \Illuminate\Support\Facades\Storage::url($machine->chemin_image) }}" alt="{{ $machine->nom ?? 'Image non disponible' }}">
    @endif

    <div class="w-full shrink-0 text-center">
        <h3 class="line-clamp-1 text-base font-medium text-slate-800">
            {{ $machine->nom }}
        </h3>
    </div>
 
    <div
        @class([ 'min-h-0 w-full overflow-y-auto pr-1 text-center', 'flex-1' => $aImage,])>
        <p class="mt-1 max-h-[4.5rem] min-w-0 overflow-x-hidden overflow-y-auto break-words pr-1 text-sm leading-6 text-slate-700">
            {{ $machine->description }}
        </p>
    </div>

    <div class="flex flex-col items-center" >
        <div @class(['w-full shrink-0 pt-1 text-center', 'mt-auto' => $aImage])>
            <span class="line-clamp-1 text-xs text-slate-400">
                {{ $machine->categorie->nom }}
            </span>
        </div>

        @if (session('auth_role') === 'admin')
            <div class="shrink-0 flex flex-wrap items-center justify-between gap-x-3 gap-y-1 border-t border-slate-100 pt-3">
                <span class="text-xs text-slate-500">
                    {{ \Illuminate\Support\Carbon::parse($machine->date_creation)->format('d/m/Y') }}
                </span>
                @if ($machine->date_archive !== null)
                    <span class="text-xs text-slate-500">
                        {{ \Illuminate\Support\Carbon::parse($machine->date_archive)->format('d/m/Y') }}
                    </span>
                @endif
            </div>
        @endif
    </div>


</article>