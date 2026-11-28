<span wire:poll.5s>
    @if ($nombre > 0)
        <span class="ml-auto inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-[#E1AE17] px-1.5 text-[11px] font-bold text-white">
            {{ $nombre }}
        </span>
    @endif
</span>