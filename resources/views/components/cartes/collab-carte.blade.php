
 @props(['collaborateur'])
<article @click="$dispatch('ouvrir-details')"  wire:click="$dispatch('details-collab', { idCollab: {{$collaborateur->id}} })"  class=" cursor-pointer w-full md:w-80 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-card transition-shadow hover:shadow-card-hover">
    <div class="flex items-start justify-between gap-4">
        <div class="min-w-0">
            <h2 class="break-words text-lg font-bold text-slate-900"> {{$collaborateur->nom}} </h2>
            <p class="mt-1 text-sm font-medium text-[#10203E]">{{$collaborateur->typeContrat->nom}}</p>
        </div>
        <button type="button" onclick="event.preventDefault(); event.stopPropagation();"  wire:click="archiverCollab({{$collaborateur->id}})"
                    class="inline-flex h-10 w-10 sm:h-9 sm:w-9 items-center justify-center rounded-xl border border-slate-200 bg-white/95 backdrop-blur text-red-500 hover:text-red-400 hover:bg-slate-50 shadow-sm hover:cursor-pointer transition-colors">
                @if ($collaborateur->date_archive === null)
                    <x-icones.archive class="w-5 h-5" />
                @else
                    <x-icones.archive_plein class="w-5 h-5" />
                @endif
        </button>


    </div>
    <div class="shrink-0 flex flex-wrap items-center justify-between gap-x-3 gap-y-1 mt-1 ">
        <span class="text-xs text-slate-500">
            {{ \Carbon\Carbon::parse($collaborateur->date_creation)->format('d/m/Y') }}
        </span>
        @if ($collaborateur->date_archive !== null)
            <span class="text-xs text-slate-500">
                {{ \Carbon\Carbon::parse($collaborateur->date_archive)->format('d/m/Y') }}
            </span>
        @endif
    </div>
</article> 