@props(['projet', 'modifiable' => false, 'mode' => 'carte'])

@php
    $estLigne = $mode === 'ligne';
    $urlProjet = session('auth_role') === 'admin'
        ? route('admin.projets.show', $projet)
        : route('client.projets.show', $projet);
    $aImage = !empty($projet->chemin_image);
    $peutModifier = session('auth_role') === 'admin' && $modifiable;
@endphp

<a href="{{ $urlProjet }}"
   @class([
       'group relative bg-white rounded-3xl border border-slate-200/80 shadow-card overflow-hidden transition-all duration-500 hover:shadow-card-hover hover:-translate-y-1 hover:scale-[1.02]',
       'flex flex-col w-full max-w-xs sm:aspect-[2/3] min-h-[26rem] sm:min-h-0' => ! $estLigne,
       'flex flex-row items-stretch w-full max-w-none min-h-[7.5rem] p-1' => $estLigne,
   ])>

    @if ($peutModifier)
        <div @class([
            'z-10 flex gap-2',
            'absolute top-3 right-3' => ! $estLigne,
            'shrink-0 self-center pr-3 sm:pr-4' => $estLigne,
        ])>
            <button type="button" @click="modalAjout = true" onclick="event.preventDefault(); event.stopPropagation();" wire:click="$dispatch('modifier-projet', { idProjet: {{$projet->id}} })"
                    class="inline-flex h-10 w-10 sm:h-9 sm:w-9 items-center justify-center rounded-xl border border-slate-200 bg-white/95 backdrop-blur text-[#E2912C] hover:text-[#ffbe00] hover:bg-slate-50 shadow-sm hover:cursor-pointer transition-colors">
                <x-icones.crayon class="w-5 h-5" />
            </button>
            <button type="button" onclick="event.preventDefault(); event.stopPropagation();"  wire:click="archiverProjet({{$projet->id}})"
                    class="inline-flex h-10 w-10 sm:h-9 sm:w-9 items-center justify-center rounded-xl border border-slate-200 bg-white/95 backdrop-blur text-red-500 hover:text-red-400 hover:bg-slate-50 shadow-sm hover:cursor-pointer transition-colors">
                @if ($projet->date_archive === null)
                    <x-icones.archive class="w-5 h-5" />
                @else
                    <x-icones.archive_plein class="w-5 h-5" />
                @endif
            </button>
        </div>
    @endif

    @if ($aImage)
        <div @class([
            'shrink-0 bg-slate-100 overflow-hidden',
            'w-full aspect-[16/10]' => ! $estLigne,
            'h-28 sm:h-32 aspect-[16/10] self-center ml-3 sm:ml-4 rounded-2xl' => $estLigne,
        ])>
            <img class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105"
                 loading="lazy" src="{{ \Illuminate\Support\Facades\Storage::url($projet->chemin_image) }}" alt="{{ $projet->nom }}">
        </div>
    @endif

    <div @class([
        'flex flex-1 min-w-0 min-h-0 flex-col',
        'gap-2 p-4 sm:p-5' => ! $estLigne,
        'justify-between gap-2 px-4 py-3 sm:px-5 sm:py-4' => $estLigne,
    ])>
        <div class="min-w-0">
            <h3 class="text-base font-bold text-slate-900 leading-snug truncate">
                {{ $projet->nom }}
            </h3>

            @if (!empty($projet->description) && $estLigne)
                <p class="mt-1 line-clamp-2 break-words text-xs sm:text-sm text-slate-500 leading-relaxed font-body">
                    {{ $projet->description }}
                </p>
            @endif
        </div>

        @if (! $estLigne)
            @if (!empty($projet->description))
                <div class="flex-1 min-h-0 overflow-y-auto overscroll-contain pr-1 [scrollbar-width:thin] [scrollbar-color:theme(colors.slate.300)_transparent]">
                    <p class="max-h-[4.5rem] min-w-0 overflow-x-hidden overflow-y-auto break-words text-xs sm:text-sm text-slate-500 leading-relaxed font-body">
                        {{ $projet->description }}
                    </p>
                </div>
            @else
                <div class="flex-1"></div>
            @endif
        @endif

        @if (session('auth_role') === 'admin')
            <div @class([
                'shrink-0 flex flex-wrap items-center gap-x-3 gap-y-1 border-t border-slate-100',
                'justify-between pt-3' => ! $estLigne,
                'justify-between pt-2' => $estLigne,
            ])>
                <span class="text-sm font-semibold text-slate-800 whitespace-nowrap">
                    {{ $projet->valorisation() }} €
                </span>
                <div class="flex items-center gap-3">
                    <span class="text-xs text-slate-500">
                        {{ \Carbon\Carbon::parse($projet->date_creation)->format('d/m/Y') }}
                    </span>
                    @if ($projet->date_archive !== null)
                        <span class="text-xs text-slate-500">
                            {{ \Carbon\Carbon::parse($projet->date_archive)->format('d/m/Y') }}
                        </span>
                    @endif
                </div>
            </div>
        @endif
    </div>
</a>

