 @props([
    'titre' => 'Heures par projet',
    'barres' => [],
    'unite' => 'h',
    'max' => null,
    'couleurs' => ['#10203E', '#00b1d8', '#ffbe00', '#10b981', '#8b5cf6', '#f43f5e'],
    'videTexte' => 'Aucune donnée disponible.',
])

@php
    $listeBarres = collect($barres)->map(function ($barre, $index) use ($couleurs) {
        $nom = is_array($barre) ? ($barre['label'] ?? $barre['nom'] ?? '') : ($barre->label ?? $barre->nom ?? '');
        $valeur = is_array($barre) ? ($barre['value'] ?? $barre['valeur'] ?? 0) : ($barre->value ?? $barre->valeur ?? 0);
        $couleur = is_array($barre)
            ? ($barre['color'] ?? $barre['couleur'] ?? $couleurs[$index % count($couleurs)])
            : ($barre->color ?? $barre->couleur ?? $couleurs[$index % count($couleurs)]);

        return [
            'nom' => (string) $nom,
            'valeur' => (float) $valeur,
            'couleur' => (string) $couleur,
        ];
    })->filter(fn ($item) => $item['nom'] !== '');

    $valeurMax = $max !== null
        ? max((float) $max, 0.0001)
        : max((float) ($listeBarres->max('valeur') ?? 0), 0.0001);

    $formaterValeur = function (float $val) use ($unite): string {
        $arrondie = abs($val - round($val)) < 0.001
            ? (string) (int) round($val)
            : number_format($val, 1, ',', ' ');

        return trim($arrondie . ($unite !== '' ? ' ' . $unite : ''));
    };
@endphp

<div {{ $attributes->merge(['class' => 'min-w-0 rounded-2xl border border-slate-200 bg-white p-5 shadow-card']) }}>
    @if ($titre !== '')
        <h3 class="text-base font-bold text-slate-900">{{ $titre }}</h3>
    @endif

    @if ($listeBarres->isEmpty())
        <div class="mt-6 flex h-52 items-center justify-center rounded-xl  px-4 text-center text-xs font-medium text-slate-500">
            {{ $videTexte }}
        </div>
    @else
        <div class="mt-6 flex h-52 items-end justify-around gap-3 border-b border-l border-slate-200 px-3 pb-0">
            @foreach ($listeBarres as $barre)
                @php
                    $pourcentage = $barre['valeur'] > 0
                        ? max(4, min(100, round(($barre['valeur'] / $valeurMax) * 100, 1)))
                        : 0;
                @endphp

                <div class="flex h-full min-w-0 flex-1 flex-col items-center justify-end gap-2">
                    <span class="whitespace-nowrap text-xs font-semibold text-slate-500">
                        {{ $formaterValeur($barre['valeur']) }}
                    </span>

                    <div
                        class="w-full max-w-10 rounded-t-lg transition-all duration-300"
                        style="height: {{ $pourcentage }}%; background-color: {{ $barre['couleur'] }};"
                        title="{{ $barre['nom'] }} : {{ $formaterValeur($barre['valeur']) }}"
                    ></div>

                    <span class="max-w-full mb-1.5 text-center text-xs font-medium text-slate-600" title="{{ $barre['nom'] }}">
                        {{ $barre['nom'] }}
                    </span>
                </div>
            @endforeach
        </div>
    @endif
</div>