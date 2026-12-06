@props(['titre', 'donnees', 'format' => 'temps'])

@php
    $segments = $donnees['segments'];
    $somme = collect($segments)->sum('value');
    $centre = 60;
    $grand = 60;
    $petit = 36;
    $angle = -M_PI / 2;

    // un secteur plein par segment (anneau)
    $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="120" height="120" viewBox="0 0 120 120">';
    $svg .= '<circle cx="60" cy="60" r="48" fill="none" stroke="#F1F5F9" stroke-width="24"/>';

    foreach ($segments as $segment) {
        if ($somme <= 0) {
            break;
        }

        $part = min($segment['value'] / $somme, 0.9999);
        $fin = $angle + $part * 2 * M_PI;
        $large = $part > 0.5 ? 1 : 0;

        $x1 = round($centre + $grand * cos($angle), 2);
        $y1 = round($centre + $grand * sin($angle), 2);
        $x2 = round($centre + $grand * cos($fin), 2);
        $y2 = round($centre + $grand * sin($fin), 2);
        $x3 = round($centre + $petit * cos($fin), 2);
        $y3 = round($centre + $petit * sin($fin), 2);
        $x4 = round($centre + $petit * cos($angle), 2);
        $y4 = round($centre + $petit * sin($angle), 2);

        $svg .= '<path d="M ' . $x1 . ' ' . $y1 . ' A ' . $grand . ' ' . $grand . ' 0 ' . $large . ' 1 ' . $x2 . ' ' . $y2
            . ' L ' . $x3 . ' ' . $y3 . ' A ' . $petit . ' ' . $petit . ' 0 ' . $large . ' 0 ' . $x4 . ' ' . $y4
            . ' Z" fill="' . $segment['color'] . '"/>';

        $angle = $fin;
    }

    $svg .= '</svg>';
@endphp

<div class="bloc">
    <h3>{{ $titre }}</h3>
    <table>
        <tr>
            <td style="width: 90px; vertical-align: top;">
                <img src="data:image/svg+xml;base64,{{ base64_encode($svg) }}" width="85" height="85">
            </td>
            <td style="vertical-align: top;">
                <div class="gris">Total : {{ \App\Services\BilanDonnees::formater($donnees['total'], $format) }}</div>
                @foreach ($segments as $segment)
                    <div>
                        <span class="puce" style="background: {{ $segment['color'] }};"></span>
                        {{ $segment['label'] }} - {{ \App\Services\BilanDonnees::formater($segment['value'], $format) }}
                        ({{ $somme > 0 ? round($segment['value'] / $somme * 100) : 0 }}%)
                    </div>
                @endforeach
            </td>
        </tr>
    </table>
</div>