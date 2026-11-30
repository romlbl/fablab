@props(['projet', 'modifiable' => false])

<a href="{{ session('auth_role') === 'admin' ? route('admin.projets.show', $projet) : route('client.projets.show', $projet) }}"
   class="group relative flex flex-col w-full max-w-xs sm:aspect-[2/3] min-h-[26rem] sm:min-h-0
          bg-white rounded-3xl border border-slate-200/80 shadow-card
          overflow-hidden transition-all duration-500
          hover:shadow-card-hover hover:-translate-y-1 hover:scale-[1.02]">

    @if (session('auth_role') === 'admin' && $modifiable)
        <div class="absolute top-3 right-3 z-10 flex gap-2">
            <button type="button"
                    @click="modalAjout = true"
                    onclick="event.preventDefault(); event.stopPropagation();"
                    wire:click="$dispatch('modifier-projet', { idProjet: {{$projet->id}} })"
                    class="inline-flex h-10 w-10 sm:h-9 sm:w-9 items-center justify-center rounded-xl
                           border border-slate-200 bg-white/95 backdrop-blur text-[#E2912C]
                           hover:text-[#ffbe00] hover:bg-slate-50 shadow-sm hover:cursor-pointer transition-colors">
                <x-icones.crayon class="w-5 h-5" />
            </button>
            <button type="button"
                    onclick="event.preventDefault(); event.stopPropagation();"
                    wire:click="archiverProjet({{$projet->id}})"
                    class="inline-flex h-10 w-10 sm:h-9 sm:w-9 items-center justify-center rounded-xl
                           border border-slate-200 bg-white/95 backdrop-blur text-red-500
                           hover:text-red-400 hover:bg-slate-50 shadow-sm hover:cursor-pointer transition-colors">
                @if ($projet->date_archive === null)
                    <x-icones.archive class="w-5 h-5" />
                @else
                    <x-icones.archive_plein class="w-5 h-5" />
                @endif
            </button>
        </div>
    @endif

    @if (!empty($projet->chemin_image))
        <div class="shrink-0 w-full aspect-[16/10] bg-slate-100 overflow-hidden">
            <img class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105"
                 loading="lazy"
                 src="{{ \Illuminate\Support\Facades\Storage::url($projet->chemin_image) }}"
                 alt="{{ $projet->nom }}">
        </div>
    @endif

    <div class="flex flex-1 min-h-0 flex-col gap-2 p-4 sm:p-5">
        <h3 class="shrink-0 text-base font-bold text-slate-900 leading-snug">
            {{ $projet->nom }}
        </h3>

        @if (!empty($projet->description))
            <div class="flex-1 min-h-0 overflow-y-auto overscroll-contain pr-1
                        [scrollbar-width:thin] [scrollbar-color:theme(colors.slate.300)_transparent]">
                <p class="text-xs sm:text-sm text-slate-500 leading-relaxed font-body">
                    {{ $projet->description }}
                </p>
            </div>
        @else
            <div class="flex-1"></div>
        @endif

        @if (session('auth_role') === 'admin')
            <div class="shrink-0 flex flex-wrap items-center justify-between gap-x-3 gap-y-1 border-t border-slate-100 pt-3">
                <span class="text-sm font-semibold text-slate-800 whitespace-nowrap">
                    {{ $projet->valorisation() }} €
                </span>
                <span class="text-xs text-slate-500">
                    {{ \Carbon\Carbon::parse($projet->date_creation)->format('d/m/Y') }}
                </span>
                @if ($projet->date_archive !== null)
                    <span class="text-xs text-slate-500">
                        {{ \Carbon\Carbon::parse($projet->date_archive)->format('d/m/Y') }}
                    </span>
                @endif
            </div>
        @endif
    </div>
</a>