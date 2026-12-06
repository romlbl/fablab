<?php

namespace App\Services;

use App\Models\Jobs;
use Illuminate\Support\Collection;
use Carbon\Carbon;

class BilanDonnees
{
    public Collection $jobs;

    public function __construct(public ?string $debut, public ?string $fin)
    {
        $this->jobs = Jobs::with([
                'machine', 'categorie', 'client.typeClient', 'projet', 'operateur',
                'jobConsommables.consommable.categorie',
                'jobConsommables.consommable.uniteObjet',
            ])
            ->whereIn('statut', ['en cours', 'terminé', 'arrêté'])
            ->whereNotNull('debut')
            ->when($debut, fn ($q) => $q->whereDate('debut', '>=', $debut))
            ->when($fin, fn ($q) => $q->whereDate('debut', '<=', $fin))
            ->get();
    }

    public static function formater(float $valeur, string $format = 'temps'): string
    {
        return match ($format) {
            'nombre' => (string) round($valeur),
            'euro'   => number_format($valeur, 2, ',', ' ') . ' €',
            default  => self::formaterTemps((int) $valeur),
        };
    }

    public static function formaterTemps(int $minutes): string
    {
        return sprintf('%02dh %02dm', intdiv($minutes, 60), $minutes % 60);
    }

    private function minutes(Collection $jobs): int
    {
        return $jobs->sum(fn ($job) => $job->dureeMinutes());
    }

    public function tempsConception(): int
    {
        return $this->minutes($this->jobs->whereNull('id_machine'));
    }

    public function tempsMachines(): int
    {
        return $this->minutes($this->jobs->whereNotNull('id_machine'));
    }

    public function nbJobs(): int
    {
        return $this->jobs->count();
    }

    public function nbJobsParStatut(): array
    {
        return $this->jobs->countBy('statut')->all();
    }

    public function valorisation(): float
    {
        return (float) $this->jobs->sum(fn ($job) => $job->jobConsommables->sum('cout_tot'));
    }

    public function nbProjets(): int
    {
        return $this->jobs->pluck('id_projet')->filter()->unique()->count();
    }

    public function nbClients(): int
    {
        return $this->jobs->pluck('id_client')->filter()->unique()->count();
    }

    public function nbArretes(): int
    {
        return $this->jobs->where('statut', 'arrêté')->count();
    }

    public function tauxArret(): float
    {
        return $this->nbJobs() > 0 ? round($this->nbArretes() / $this->nbJobs() * 100, 1) : 0;
    }

    public function dureeMoyenne(): int
    {
        return $this->nbJobs() > 0
            ? intdiv($this->tempsConception() + $this->tempsMachines(), $this->nbJobs())
            : 0;
    }

    private array $couleursDispo = [
        '#E1AE17', '#132340', '#5BADCB', '#F2C94C', '#F2994A', '#6FCF97', '#27AE60',
        '#219653', '#56CCF2', '#2D9CDB', '#BB6BD9', '#9B51E0', '#EB5757', '#FF0000',
    ];

    // regroupe par libellé et additionne une valeur, format attendu par x-stats.donut
    private function segments(Collection $lignes, callable $libelle, callable $valeur): array
    {
        $segments = [];

        foreach ($lignes->groupBy($libelle) as $label => $groupe) {
            $total = $groupe->sum($valeur);

            if ($total > 0) {
                $segments[] = [
                    'label' => (string) $label,
                    'value' => $total,
                    'color' => $this->couleur($segments, (string) $label),
                ];
            }
        }

        return [
            'segments' => $segments,
            'total'    => array_sum(array_column($segments, 'value')),
        ];
    }

    private function couleur(array $segments, string $label): string
    {
        $utilisees = array_column($segments, 'color');
        $prefere = $this->couleursDispo[abs(crc32($label)) % count($this->couleursDispo)];

        if (! in_array($prefere, $utilisees, true)) {
            return $prefere;
        }

        foreach ($this->couleursDispo as $couleur) {
            if (! in_array($couleur, $utilisees, true)) {
                return $couleur;
            }
        }

        return $this->couleursDispo[0];
    }

    private function jobsMachines(): Collection
    {
        return $this->jobs->whereNotNull('id_machine');
    }

    // 9
    public function donutParMachine(): array
    {
        return $this->segments($this->jobsMachines(), fn ($j) => $j->machine->nom, fn ($j) => $j->dureeMinutes());
    }

    // 10
    public function donutParCategorieMachine(): array
    {
        return $this->segments($this->jobsMachines(), fn ($j) => $j->categorie->nom, fn ($j) => $j->dureeMinutes());
    }

    // 11
    public function donutConception(): array
    {
        return $this->segments($this->jobs->whereNull('id_machine'), fn ($j) => $j->categorie->nom, fn ($j) => $j->dureeMinutes());
    }

    // 12
    public function donutStatuts(): array
    {
        return $this->segments($this->jobs, fn ($j) => ucfirst($j->statut), fn ($j) => 1);
    }

    // 13
    public function donutTypesClients(): array
    {
        return $this->segments($this->jobs, fn ($j) => $j->client?->typeClient?->nom ?? 'Sans client', fn ($j) => $j->dureeMinutes());
    }

    // 14 : lignes de consommables, pas jobs
    public function donutCoutCategories(): array
    {
        $lignes = $this->jobs->flatMap(fn ($j) => $j->jobConsommables);

        return $this->segments($lignes, fn ($l) => $l->consommable?->categorie?->nom ?? 'Sans catégorie', fn ($l) => (float) $l->cout_tot);
    }

    // top n : [['label' => ..., 'value' => ...], ...] trié par valeur décroissante
    private function classement(Collection $lignes, callable $libelle, callable $valeur, int $limite = 10): array
    {
        return $lignes->groupBy($libelle)
            ->map(fn ($groupe, $label) => ['label' => (string) $label, 'value' => $groupe->sum($valeur)])
            ->filter(fn ($ligne) => $ligne['value'] > 0)
            ->sortByDesc('value')
            ->take($limite)
            ->values()
            ->all();
    }

    // 16
    public function barresValorisationProjets(): array
    {
        return $this->classement(
            $this->jobs->whereNotNull('id_projet'),
            fn ($j) => $j->projet->nom,
            fn ($j) => (float) $j->jobConsommables->sum('cout_tot')
        );
    }

    // 17
    public function barresHeuresClients(): array
    {
        return $this->classement(
            $this->jobs->whereNotNull('id_client'),
            fn ($j) => $j->client->nom,
            fn ($j) => $j->dureeMinutes()
        );
    }

    // 19 : classé par coût, quantité dans le libellé
    public function barresConsommables(): array
    {
        $lignes = $this->jobs->flatMap(fn ($j) => $j->jobConsommables)->filter(fn ($l) => $l->consommable);

        return $this->classement(
            $lignes,
            fn ($l) => $l->consommable->nom . ' (' . ($l->consommable->uniteObjet?->unite ?? '') . ')',
            fn ($l) => (float) $l->cout_tot
        );
    }

    // 18 : jour / semaine / mois selon la taille de la période
    public function barresEvolution(): array
    {
        $jours = ($this->debut && $this->fin)
            ? (int) Carbon::parse($this->debut)->diffInDays(Carbon::parse($this->fin))
            : 365;

        [$cle, $libelle] = match (true) {
            $jours <= 31  => ['Y-m-d', 'd/m'],
            $jours <= 120 => ['o-W', '\SW'],
            default       => ['Y-m', 'm/Y'],
        };

        return $this->jobs->sortBy('debut')
            ->groupBy(fn ($j) => $j->debut->format($cle))
            ->map(fn ($groupe) => [
                'label' => $groupe->first()->debut->format($libelle),
                'value' => $groupe->sum(fn ($j) => $j->dureeMinutes()),
            ])
            ->values()
            ->all();
    }

    // "PLA 210 g, MDF 3 0.5 m²" pour un ensemble de jobs
    private function resumeConsommables(Collection $jobs): string
    {
        $texte = $jobs->flatMap(fn ($j) => $j->jobConsommables)
            ->filter(fn ($l) => $l->consommable)
            ->groupBy('id_consommable')
            ->map(function ($lignes) {
                $conso = $lignes->first()->consommable;

                return $conso->nom . ' ' . (float) $lignes->sum('quantite') . ' ' . ($conso->uniteObjet?->unite ?? '');
            })
            ->implode(', ');

        return $texte ?: '-';
    }

    // 21 : par machine
    public function tableMachines(): array
    {
        return $this->jobs->whereNotNull('id_machine')
            ->groupBy('id_machine')
            ->map(function ($groupe) {
                return [
                    'tri'   => $groupe->sum(fn ($j) => $j->dureeMinutes()),
                    'ligne' => [
                        $groupe->first()->machine->nom,
                        $groupe->count(),
                        self::formaterTemps($groupe->sum(fn ($j) => $j->dureeMinutes())),
                        $this->resumeConsommables($groupe),
                    ],
                ];
            })
            ->sortByDesc('tri')->pluck('ligne')->values()->all();
    }

    // 22 : par projet
    public function tableProjets(): array
    {
        return $this->jobs->whereNotNull('id_projet')
            ->groupBy('id_projet')
            ->map(function ($groupe) {
                $projet = $groupe->first()->projet;

                return [
                    'tri'   => $groupe->sum(fn ($j) => $j->jobConsommables->sum('cout_tot')),
                    'ligne' => [
                        $projet->nom,
                        $groupe->first()->client?->nom ?? '-',
                        $groupe->count(),
                        self::formaterTemps($groupe->sum(fn ($j) => $j->dureeMinutes())),
                        self::formater($groupe->sum(fn ($j) => $j->jobConsommables->sum('cout_tot')), 'euro'),
                    ],
                ];
            })
            ->sortByDesc('tri')->pluck('ligne')->values()->all();
    }

    // 23 : par consommable
    public function tableConsommables(): array
    {
        return $this->jobs->flatMap(fn ($j) => $j->jobConsommables)
            ->filter(fn ($l) => $l->consommable)
            ->groupBy('id_consommable')
            ->map(function ($lignes) {
                $conso = $lignes->first()->consommable;

                return [
                    'tri'   => $lignes->sum('cout_tot'),
                    'ligne' => [
                        $conso->nom,
                        $conso->categorie?->nom ?? '-',
                        (float) $lignes->sum('quantite') . ' ' . ($conso->uniteObjet?->unite ?? ''),
                        self::formater($lignes->sum('cout_tot'), 'euro'),
                    ],
                ];
            })
            ->sortByDesc('tri')->pluck('ligne')->values()->all();
    }

    // 24 : jobs arrêtés
    public function tableArretes(): array
    {
        return $this->jobs->where('statut', 'arrêté')
            ->sortByDesc('debut')
            ->map(fn ($j) => [
                $j->description ?: '-',
                $j->projet?->nom ?? '-',
                $j->machine?->nom ?? $j->categorie->nom,
                $j->debut->format('d/m/Y H:i'),
                self::formaterTemps($j->dureeMinutes()),
                $j->operateur?->nom ?? '-',
            ])
            ->values()->all();
    }

    public function kpis(): array
    {
        $statuts = collect($this->nbJobsParStatut())->map(fn ($n, $s) => $n . ' ' . $s)->implode(' · ');

        return [
            ['titre' => 'Temps conception', 'valeur' => self::formaterTemps($this->tempsConception()), 'detail' => null],
            ['titre' => 'Temps machines', 'valeur' => self::formaterTemps($this->tempsMachines()), 'detail' => null],
            ['titre' => 'Jobs', 'valeur' => $this->nbJobs(), 'detail' => $statuts],
            ['titre' => 'Valorisation', 'valeur' => self::formater($this->valorisation(), 'euro'), 'detail' => null],
            ['titre' => 'Projets actifs', 'valeur' => $this->nbProjets(), 'detail' => null],
            ['titre' => 'Clients actifs', 'valeur' => $this->nbClients(), 'detail' => null],
            ['titre' => 'Jobs arrêtés', 'valeur' => $this->nbArretes(), 'detail' => $this->tauxArret() . ' % des jobs'],
            ['titre' => 'Durée moyenne / job', 'valeur' => self::formaterTemps($this->dureeMoyenne()), 'detail' => null],
        ];
    }

    public function donuts(): array
    {
        return [
            ['titre' => 'Temps par machine', 'format' => 'temps', 'donnees' => $this->donutParMachine()],
            ['titre' => 'Temps par catégorie de machine', 'format' => 'temps', 'donnees' => $this->donutParCategorieMachine()],
            ['titre' => 'Temps conception', 'format' => 'temps', 'donnees' => $this->donutConception()],
            ['titre' => 'Jobs par statut', 'format' => 'nombre', 'donnees' => $this->donutStatuts()],
            ['titre' => 'Temps par type de client', 'format' => 'temps', 'donnees' => $this->donutTypesClients()],
            ['titre' => 'Coût consommables', 'format' => 'euro', 'donnees' => $this->donutCoutCategories()],
        ];
    }

    public function histogrammes(): array
    {
        return [
            ['titre' => 'Évolution du temps', 'format' => 'temps', 'couleur' => '#00b1d8', 'donnees' => $this->barresEvolution()],
            ['titre' => 'Valorisation par projet (top 10)', 'format' => 'euro', 'couleur' => '#10203E', 'donnees' => $this->barresValorisationProjets()],
            ['titre' => 'Heures par client (top 10)', 'format' => 'temps', 'couleur' => '#5BADCB', 'donnees' => $this->barresHeuresClients()],
            ['titre' => 'Consommables (top 10 par coût)', 'format' => 'euro', 'couleur' => '#E1AE17', 'donnees' => $this->barresConsommables()],
        ];
    }

    public function tableaux(): array
    {
        return [
            ['titre' => 'Par machine', 'colonnes' => ['Machine', 'Jobs', 'Temps', 'Consommables'], 'lignes' => $this->tableMachines()],
            ['titre' => 'Par projet', 'colonnes' => ['Projet', 'Client', 'Jobs', 'Temps', 'Valorisation'], 'lignes' => $this->tableProjets()],
            ['titre' => 'Par consommable', 'colonnes' => ['Consommable', 'Catégorie', 'Quantité', 'Coût'], 'lignes' => $this->tableConsommables()],
            ['titre' => 'Jobs arrêtés', 'colonnes' => ['Description', 'Projet', 'Machine / catégorie', 'Début', 'Durée', 'Opérateur'], 'lignes' => $this->tableArretes()],
        ];
    }

}