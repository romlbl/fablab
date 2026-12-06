<span wire:poll.3s="actualiserCompteur" class="inline-flex items-center">
    @if ($nbEnAttente > 0)
        <span class="ml-2 inline-flex h-5 w-5 items-center justify-center rounded-full bg-[#F3B000] p-0 text-xs font-bold leading-none text-white">
            {{ $nbEnAttente }}
        </span>
    @endif
</span>