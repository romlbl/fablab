@props(['libelle' => '', 'modeleMin', 'modeleMax', 'plafond' => 100])

<div {{ $attributes->merge(['class' => 'flex flex-col gap-2 w-full']) }}
    x-data="{
        min: Number($wire.$get('{{ $modeleMin }}')) || 0,
        max: Number($wire.$get('{{ $modeleMax }}')) || {{ $plafond }},
        plafond: {{ $plafond }},
        get pourcentMin() { return (this.min / this.plafond) * 100 },
        get pourcentMax() { return (this.max / this.plafond) * 100 },
        changerMin() {
            if (this.min > this.max) this.min = this.max;
            $wire.$set('{{ $modeleMin }}', this.min);
        },
        changerMax() {
            if (this.max < this.min) this.max = this.min;
            $wire.$set('{{ $modeleMax }}', this.max);
        }
    }">

    <div class="flex items-center justify-between">
        <span class="text-xs font-semibold text-slate-600">{{ $libelle }}</span>
        <span class="text-xs text-slate-500" x-text="min + ' € - ' + max + ' €'"></span>
    </div>

    <div class="relative flex items-center w-full h-5">
        <div class="absolute w-full h-1.5 bg-slate-200 rounded-full"></div>
        <div class="absolute h-1.5 bg-[#10203E] rounded-full"
             :style="`left: ${pourcentMin}%; width: ${pourcentMax - pourcentMin}%`"></div>

        <input type="range" min="0" :max="plafond" step="1"
               x-model.number="min"
               @input="if (min > max) min = max"
               @change="changerMin()"
               :class="min > plafond - 10 ? 'z-30' : 'z-10'"
               class="absolute w-full appearance-none bg-transparent pointer-events-none
                      [&::-webkit-slider-thumb]:pointer-events-auto [&::-webkit-slider-thumb]:appearance-none
                      [&::-webkit-slider-thumb]:w-4 [&::-webkit-slider-thumb]:h-4 [&::-webkit-slider-thumb]:rounded-full
                      [&::-webkit-slider-thumb]:bg-[#10203E] [&::-webkit-slider-thumb]:cursor-pointer [&::-webkit-slider-thumb]:shadow
                      [&::-moz-range-thumb]:pointer-events-auto [&::-moz-range-thumb]:border-0
                      [&::-moz-range-thumb]:w-4 [&::-moz-range-thumb]:h-4 [&::-moz-range-thumb]:rounded-full
                      [&::-moz-range-thumb]:bg-[#10203E] [&::-moz-range-thumb]:cursor-pointer">

        <input type="range" min="0" :max="plafond" step="1"
               x-model.number="max"
               @input="if (max < min) max = min"
               @change="changerMax()"
               class="absolute w-full z-20 appearance-none bg-transparent pointer-events-none
                      [&::-webkit-slider-thumb]:pointer-events-auto [&::-webkit-slider-thumb]:appearance-none
                      [&::-webkit-slider-thumb]:w-4 [&::-webkit-slider-thumb]:h-4 [&::-webkit-slider-thumb]:rounded-full
                      [&::-webkit-slider-thumb]:bg-[#10203E] [&::-webkit-slider-thumb]:cursor-pointer [&::-webkit-slider-thumb]:shadow
                      [&::-moz-range-thumb]:pointer-events-auto [&::-moz-range-thumb]:border-0
                      [&::-moz-range-thumb]:w-4 [&::-moz-range-thumb]:h-4 [&::-moz-range-thumb]:rounded-full
                      [&::-moz-range-thumb]:bg-[#10203E] [&::-moz-range-thumb]:cursor-pointer">
    </div>
</div>