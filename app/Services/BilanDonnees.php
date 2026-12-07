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

    public static function formater( $valeur, $format = 'temps'){
        return match ($format) {
            'nombre' => round($valeur),
            'euro'   => number_format($valeur, 2, ',', ' ') . ' €',
            default  => self::formaterTemps($valeur),
        };
    }

    public static function formaterTemps($minutes){
        return sprintf('%02dh %02dm', intdiv($minutes, 60), $minutes % 60);
    }

    private function minutes(Collection $jobs) {
        return $jobs->sum(fn ($job) => $job->dureeMinutes());
    }

    public function tempsConception() {
        return $this->minutes($this->jobs->whereNull('id_machine'));
    }

    public function tempsMachines(){
        return $this->minutes($this->jobs->whereNotNull('id_machine'));
    }

    public function nbJobs($type="tout"){
        if($type === "machine") {
            return $this->jobs->whereNotNull('id_machine')->count();
        }
        if($type === "conception") {
            return $this->jobs->whereNull('id_machine')->count();
        }
        return $this->jobs->count();
    }

    public function nbJobsParStatut() {
        return $this->jobs->countBy('statut')->all();
    }

    public function valorisation() {
        return (float) $this->jobs->sum(fn ($job) => $job->jobConsommables->sum('cout_tot'));
    }

    public function nbProjets(){
        return $this->jobs->pluck('id_projet')->filter()->unique()->count();
    }

    public function nbClients() {
        return $this->jobs->pluck('id_client')->filter()->unique()->count();
    }

    public function nbArretes(){
        return $this->jobs->where('statut', 'arrêté')->count();
    }

    public function tauxArret(){
        return $this->nbJobs() > 0 ? round($this->nbArretes() / $this->nbJobs() * 100, 1) : 0;
    }

    public function dureeMoyenneMachine() {
        return $this->nbJobs("machine") > 0 ? intdiv($this->tempsMachines(), $this->nbJobs("machine")) : 0;
    }

    public function dureeMoyenneConception() {
        return $this->nbJobs("conception") > 0 ? intdiv($this->tempsConception(), $this->nbJobs("conception")) : 0;
    }

    private array $couleursDispo = [
        '#E1AE17', '#132340', '#5BADCB', '#F2C94C', '#F2994A', '#6FCF97', '#27AE60',
        '#219653', '#56CCF2', '#2D9CDB', '#BB6BD9', '#9B51E0', '#EB5757', '#FF0000',
    ];

    // regroupe par libellé et additionne une valeur
    private function segments(Collection $lignes, $libelle, $valeur) {
        $segments = [];

        foreach ($lignes->groupBy($libelle) as $label => $groupe) {
            $total = $groupe->sum($valeur);

            if ($total > 0) {
                $segments[] = [
                    'label' => $label,
                    'value' => $total,
                    'color' => $this->couleur($segments, $label),
                ];
            }
        }

        return [
            'segments' => $segments,
            'total'    => array_sum(array_column($segments, 'value')),
        ];
    }

    private function couleur($segments, $label){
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

    private function jobsMachines() {
        return $this->jobs->whereNotNull('id_machine');
    }

    public function donutParMachine() {
        return $this->segments($this->jobsMachines(), fn ($j) => $j->machine->nom, fn ($j) => $j->dureeMinutes());
    }

    public function donutParCategorieMachine(){
        return $this->segments($this->jobsMachines(), fn ($j) => $j->categorie->nom, fn ($j) => $j->dureeMinutes());
    }

    public function donutConception()  {
        return $this->segments($this->jobs->whereNull('id_machine'), fn ($j) => $j->categorie->nom, fn ($j) => $j->dureeMinutes());
    }

    public function donutStatuts() {
        return $this->segments($this->jobs, fn ($j) => ucfirst($j->statut), fn ($j) => 1);
    }

    public function donutTypesClients()  {
        return $this->segments($this->jobs, fn ($j) => $j->client?->typeClient?->nom ?? 'Sans client', fn ($j) => $j->dureeMinutes());
    }

    public function donutCoutCategories() {
        $lignes = $this->jobs->flatMap(fn ($j) => $j->jobConsommables);

        return $this->segments($lignes, fn ($l) => $l->consommable?->categorie?->nom ?? 'Sans catégorie', fn ($l) => $l->cout_tot);
    }

    // top n 
    private function classement(Collection $lignes, $libelle, $valeur, $limite = 10) {
        return $lignes->groupBy($libelle)
            ->map(fn ($groupe, $label) => ['label' => $label, 'value' => $groupe->sum($valeur)])
            ->filter(fn ($ligne) => $ligne['value'] > 0)
            ->sortByDesc('value')
            ->take($limite)
            ->values()
            ->all();
    }

    public function barresValorisationProjets() {
        return $this->classement(
            $this->jobs->whereNotNull('id_projet'),
            fn ($j) => $j->projet->nom,
            fn ($j) => $j->jobConsommables->sum('cout_tot')
        );
    }

    public function barresHeuresClients()  {
        return $this->classement(
            $this->jobs->whereNotNull('id_client'),
            fn ($j) => $j->client->nom,
            fn ($j) => $j->dureeMinutes()
        );
    }

    public function barresConsommables()  {
        $lignes = $this->jobs->flatMap(fn ($j) => $j->jobConsommables)->filter(fn ($l) => $l->consommable);

        return $this->classement(
            $lignes,
            fn ($l) => $l->consommable->nom . ' (' . ($l->consommable->uniteObjet?->unite ?? '') . ')',
            fn ($l) => $l->cout_tot
        );
    }

    public function barresEvolution(){
        $jours = ($this->debut && $this->fin) ? Carbon::parse($this->debut)->diffInDays(Carbon::parse($this->fin)): 365;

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

    private function resumeConsommables(Collection $jobs)  {
        $texte = $jobs->flatMap(fn ($j) => $j->jobConsommables)
            ->filter(fn ($l) => $l->consommable)
            ->groupBy('id_consommable')
            ->map(function ($lignes) {
                $conso = $lignes->first()->consommable;

                return $conso->nom . ' ' . $lignes->sum('quantite') . ' ' . ($conso->uniteObjet?->unite ?? '');
            })
            ->implode(', ');

        return $texte ?: '-';
    }

    public function tableMachines() {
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

    public function tableProjets()  {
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

    public function tableConsommables()  {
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
                        $lignes->sum('quantite') . ' ' . ($conso->uniteObjet?->unite ?? ''),
                        self::formater($lignes->sum('cout_tot'), 'euro'),
                    ],
                ];
            })
            ->sortByDesc('tri')->pluck('ligne')->values()->all();
    }

    public function tableArretes()  {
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

    private function kpi(string $titre, $valeur, ?string $detail = null): array
    {
        return compact('titre', 'valeur', 'detail');
    }

    private function donut(string $titre, string $format, array $donnees): array
    {
        return compact('titre', 'format', 'donnees');
    }

    private function histo(string $titre, string $format, string $couleur, array $donnees): array
    {
        return compact('titre', 'format', 'couleur', 'donnees');
    }

    private function tableau(string $titre, array $colonnes, array $lignes): array
    {
        return compact('titre', 'colonnes', 'lignes');
    }


    public function groupes(): array
    {
        $statuts = collect($this->nbJobsParStatut())->map(fn ($n, $s) => $n . ' ' . $s)->implode(' - ');

        return [
            [
                'id' => 'ensemble',
                'titre' => "Vue d'ensemble",
                'kpis' => [
                    $this->kpi('Jobs', $this->nbJobs()),
                    $this->kpi('Temps total', self::formaterTemps($this->tempsConception() + $this->tempsMachines())),
                    $this->kpi('Durée moyenne / job machine', self::formaterTemps($this->dureeMoyenneMachine())),
                    $this->kpi('Durée moyenne / job conception', self::formaterTemps($this->dureeMoyenneConception())),
                ],
                'donuts' => [
                    $this->donut('Jobs par statut', 'nombre', $this->donutStatuts()),
                ],
                'histogrammes' => [
                    $this->histo('Temps par période', 'temps', '#00b1d8', $this->barresEvolution()),
                ],
                'tableaux' => [],
            ],
            [
                'id' => 'machines',
                'titre' => 'Machines',
                'kpis' => [
                    $this->kpi('Temps machines', self::formaterTemps($this->tempsMachines())),
                ],
                'donuts' => [
                    $this->donut('Temps par machine', 'temps', $this->donutParMachine()),
                    $this->donut('Temps par catégorie de machine', 'temps', $this->donutParCategorieMachine()),
                ],
                'histogrammes' => [],
                'tableaux' => [
                    $this->tableau('Par machine', ['Machine', 'Jobs', 'Temps', 'Consommables'], $this->tableMachines()),
                ],
            ],
            [
                'id' => 'conception',
                'titre' => 'Conception',
                'kpis' => [
                    $this->kpi('Temps conception', self::formaterTemps($this->tempsConception())),
                ],
                'donuts' => [
                    $this->donut('Temps conception', 'temps', $this->donutConception()),
                ],
                'histogrammes' => [],
                'tableaux' => [],
            ],
            [
                'id' => 'projets',
                'titre' => 'Projets et clients',
                'kpis' => [
                    $this->kpi('Projets actifs', $this->nbProjets()),
                    $this->kpi('Clients actifs', $this->nbClients()),
                ],
                'donuts' => [
                    $this->donut('Temps par type de client', 'temps', $this->donutTypesClients()),
                ],
                'histogrammes' => [
                    $this->histo('Top valorisation par projet', 'euro', '#10203E', $this->barresValorisationProjets()),
                    $this->histo('Top heures par client ', 'temps', '#5BADCB', $this->barresHeuresClients()),
                ],
                'tableaux' => [
                    $this->tableau('Par projet', ['Projet', 'Client', 'Jobs', 'Temps', 'Valorisation'], $this->tableProjets()),
                ],
            ],
            [
                'id' => 'consommables',
                'titre' => 'Consommables',
                'kpis' => [
                    $this->kpi('Valorisation', self::formater($this->valorisation(), 'euro')),
                ],
                'donuts' => [
                    $this->donut('Coût consommables', 'euro', $this->donutCoutCategories()),
                ],
                'histogrammes' => [
                    $this->histo('Top Consommables ', 'euro', '#E1AE17', $this->barresConsommables()),
                ],
                'tableaux' => [
                    $this->tableau('Par consommable', ['Consommable', 'Catégorie', 'Quantité', 'Coût'], $this->tableConsommables()),
                ],
            ],
           /* [
                'id' => 'arrets',
                'titre' => "Suivi des arrêts",
                'kpis' => [
                    $this->kpi('Jobs arrêtés', $this->nbArretes(), $this->tauxArret() . ' % des jobs'),
                ],
                'donuts' => [],
                'histogrammes' => [],
                'tableaux' => [
                    $this->tableau('Jobs arrêtés', ['Description', 'Projet', 'Machine / catégorie', 'Début', 'Durée', 'Opérateur'], $this->tableArretes()),
                ],
            ],*/
        ];
    }

}