{{-- resources/views/components/cartes/client-carte.blade.php --}}
@props(['client'])

<article class="w-full max-w-sm md:w-85  h-[320px] flex flex-col justify-between bg-white rounded-2xl border border-slate-200/80 shadow-sm hover:shadow-md transition-shadow p-5 gap-3">
    {{-- En-tête : Nom (moitié de largeur, 1 ligne + scroll horizontal), Type et Code connexion --}}
    <div class="flex items-start justify-between gap-3 border-b border-slate-100 pb-3 shrink-0">
        <div class="w-1/2 min-w-0">
            <h4 class="text-base font-bold text-slate-900 whitespace-nowrap overflow-x-auto custom-scroll pb-0.5">
                {{ $client->nom }}
            </h4>
            <span class="inline-block mt-1 px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wider rounded-full bg-slate-100 text-slate-700">
                {{ $client->typeClient?->nom ?? '—' }}
            </span>
        </div>

        <div class="w-1/2 shrink-0 flex flex-col items-end text-right">
            <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">
                Code connexion
            </span>
            <span class="inline-block mt-0.5 px-2 py-1 text-xs font-mono font-semibold text-slate-800  max-w-full ">
                {{ $client->code_acces_chiffre ?? '—' }}
            </span>
        </div>
    </div>

    {{-- Corps : Liste des projets (hauteur limitée à ~2 projets + scroll vertical) --}}
    <div class="flex-1 min-h-0 flex flex-col gap-1.5">
        <div class="flex items-center justify-between text-[11px] font-bold uppercase tracking-wider text-slate-400 shrink-0">
            <span>Projets</span>
        </div>

        <div class="h-16 max-h-16 overflow-y-auto custom-scroll space-y-1.5 bg-slate-50/70 rounded-xl p-2.5 border border-slate-100">
            @forelse ($client->projets as $projet)
                <div class="flex items-center justify-between gap-3 text-xs leading-5">
                    <span class="text-slate-800 font-medium truncate">
                        {{ $projet->nom }}
                    </span>
                    <span class="text-slate-900 font-semibold whitespace-nowrap shrink-0">
                        {{ number_format($projet->valorisation(), 2, ',', ' ') }}€
                    </span>
                </div>
            @empty
                <p class="text-xs text-slate-400 italic leading-5">Aucun projet</p>
            @endforelse
        </div>
    </div>

    {{-- Synthèse : Dépenses totales et Date de création --}}
    <div class="grid grid-cols-2 gap-3 pt-2 border-t border-slate-100 text-xs shrink-0">
        <div>
            <span class="block text-[11px] font-bold uppercase tracking-wider text-slate-400">
                Dépenses totales
            </span>
            <span class="mt-0.5 block text-sm font-bold text-slate-900 truncate">
                {{ number_format($client->depensesTotal(), 2, ',', ' ') }}€
            </span>
        </div>

        <div class="text-right">
            <span class="block text-[11px] font-bold uppercase tracking-wider text-slate-400">
                Date création
            </span>
            <span class="mt-0.5 block text-xs font-medium text-slate-700">
                {{ $client->date_creation?->format('d/m/Y') ?? '—' }}
            </span>
        </div>
    </div>
    <div class="flex items-center gap-2 pt-2 border-t border-slate-100 shrink-0">
        <button type="button" @click="modalAjout = true" onclick="event.preventDefault(); event.stopPropagation();" wire:click="$dispatch('modifier-client', { idClient: {{$client->id}} })"
                class="inline-flex h-10 w-10 sm:h-9 sm:w-9 items-center justify-center rounded-xl border border-slate-200 bg-white/95 backdrop-blur text-[#E2912C] hover:text-[#ffbe00] hover:bg-slate-50 shadow-sm hover:cursor-pointer transition-colors">
            <x-icones.crayon class="w-5 h-5" />
        </button>
        <button type="button" onclick="event.preventDefault(); event.stopPropagation();"  wire:click="archiverClient({{$client->id}})"
                class="inline-flex h-10 w-10 sm:h-9 sm:w-9 items-center justify-center rounded-xl border border-slate-200 bg-white/95 backdrop-blur text-red-500 hover:text-red-400 hover:bg-slate-50 shadow-sm hover:cursor-pointer transition-colors">
            @if ($client->date_archive === null)
                <x-icones.archive class="w-5 h-5" />
            @else
                <x-icones.archive_plein class="w-5 h-5" />
            @endif
        </button>
    </div>
</article>