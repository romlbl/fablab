<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <style>
        @page { margin: 30px 28px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #1e293b; }
        h1 { font-size: 18px; margin: 0; }
        h2 { font-size: 13px; margin: 18px 0 8px; color: #10203E; }
        h3 { font-size: 10px; margin: 0 0 6px; }
        table { width: 100%; border-collapse: collapse; }
        .bloc { border: 1px solid #e2e8f0; padding: 8px; margin-bottom: 8px; page-break-inside: avoid; }
        .gris { color: #64748b; }
        .droite { text-align: right; }
        .kpi td { width: 25%; padding: 4px; }
        .kpi .bloc { margin: 0; }
        .valeur { font-size: 14px; font-weight: bold; }
        .tab th { text-align: left; font-size: 8px; text-transform: uppercase; color: #94a3b8; border-bottom: 1px solid #e2e8f0; padding: 4px 3px; }
        .tab td { border-bottom: 1px solid #f1f5f9; padding: 4px 3px; }
        .piste { background: #f1f5f9; height: 7px; }
        .barre { height: 7px; }
        .puce { display: inline-block; width: 7px; height: 7px; }
        .groupe { border-bottom: 2px solid #10203E; margin: 22px 0 10px; padding-bottom: 3px; font-size: 15px; color: #10203E; page-break-after: avoid; }
    </style>
</head>
<body>

    <h1>Bilan Fablab</h1>
    <p class="gris">
        Période : {{ $b->debut ? \Carbon\Carbon::parse($b->debut)->format('d/m/Y') : '...' }} au {{ $b->fin ? \Carbon\Carbon::parse($b->fin)->format('d/m/Y') : '...' }} - généré le {{ now()->format('d/m/Y H:i') }}
    </p>

    @foreach ($b->groupes() as $g)

        <h2 class="groupe">{{ $g['titre'] }}</h2>

        @if ($g['kpis'])
            <table class="kpi">
                @foreach (array_chunk($g['kpis'], 4) as $ligne)
                    <tr>
                        @foreach ($ligne as $kpi)
                            <td>
                                <div class="bloc">
                                    <div class="gris">{{ $kpi['titre'] }}</div>
                                    <div class="valeur">{{ $kpi['valeur'] }}</div>
                                    @if ($kpi['detail'])
                                        <div class="gris">{{ $kpi['detail'] }}</div>
                                    @endif
                                </div>
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </table>
        @endif

        @if ($g['donuts'])
            <table style="margin-top: 8px;">
                @foreach (array_chunk($g['donuts'], 2) as $ligne)
                    <tr>
                        @foreach ($ligne as $d)
                            <td style="width: 50%; vertical-align: top; padding: 0 4px;">
                                <x-pdf.donut :titre="$d['titre']" :format="$d['format']" :donnees="$d['donnees']" />
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </table>
        @endif

        @foreach ($g['histogrammes'] as $h)
            @php($max = collect($h['donnees'])->max('value') ?: 1)
            <div class="bloc">
                <h3>{{ $h['titre'] }}</h3>
                <table>
                    @forelse ($h['donnees'] as $ligne)
                        <tr>
                            <td style="width: 28%;">{{ $ligne['label'] }}</td>
                            <td style="width: 54%;">
                                <div class="piste"><div class="barre" style="width: {{ round($ligne['value'] / $max * 100) }}%; background: {{ $h['couleur'] }};"></div></div>
                            </td>
                            <td class="droite" style="width: 18%;">{{ \App\Services\BilanDonnees::formater($ligne['value'], $h['format']) }}</td>
                        </tr>
                    @empty
                        <tr><td class="gris">Aucune donnée</td></tr>
                    @endforelse
                </table>
            </div>
        @endforeach

        @foreach ($g['tableaux'] as $t)
            <h3 style="margin-top: 10px;">{{ $t['titre'] }}</h3>
            <table class="tab" style="margin-bottom: 12px;">
                <thead>
                    <tr>
                        @foreach ($t['colonnes'] as $colonne)
                            <th>{{ $colonne }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($t['lignes'] as $ligne)
                        <tr>
                            @foreach ($ligne as $cellule)
                                <td>{{ $cellule }}</td>
                            @endforeach
                        </tr>
                    @empty
                        <tr><td colspan="{{ count($t['colonnes']) }}" class="gris">Aucune donnée</td></tr>
                    @endforelse
                </tbody>
            </table>
        @endforeach

    @endforeach

</body>
</html>