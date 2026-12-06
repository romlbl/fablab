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

    public function nbJobs(){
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

    public function dureeMoyenne() {
        return $this->nbJobs() > 0
            ? intdiv($this->tempsConception() + $this->tempsMachines(), $this->nbJobs())
            : 0;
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

    public function kpis() {
        $statuts = collect($this->nbJobsParStatut())->map(fn ($n, $s) => $n . ' ' . $s)->implode(' - ');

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

    public function donuts() {
        return [
            ['titre' => 'Temps par machine', 'format' => 'temps', 'donnees' => $this->donutParMachine()],
            ['titre' => 'Temps par catégorie de machine', 'format' => 'temps', 'donnees' => $this->donutParCategorieMachine()],
            ['titre' => 'Temps conception', 'format' => 'temps', 'donnees' => $this->donutConception()],
            ['titre' => 'Jobs par statut', 'format' => 'nombre', 'donnees' => $this->donutStatuts()],
            ['titre' => 'Temps par type de client', 'format' => 'temps', 'donnees' => $this->donutTypesClients()],
            ['titre' => 'Coût consommables', 'format' => 'euro', 'donnees' => $this->donutCoutCategories()],
        ];
    }

    public function histogrammes() {
        return [
            ['titre' => 'Évolution du temps', 'format' => 'temps', 'couleur' => '#00b1d8', 'donnees' => $this->barresEvolution()],
            ['titre' => 'Top valorisation par projet ', 'format' => 'euro', 'couleur' => '#10203E', 'donnees' => $this->barresValorisationProjets()],
            ['titre' => 'Top heures par client', 'format' => 'temps', 'couleur' => '#5BADCB', 'donnees' => $this->barresHeuresClients()],
            ['titre' => 'Top consommables', 'format' => 'euro', 'couleur' => '#E1AE17', 'donnees' => $this->barresConsommables()],
        ];
    }

    public function tableaux() {
        return [
            ['titre' => 'Par machine', 'colonnes' => ['Machine', 'Jobs', 'Temps', 'Consommables'], 'lignes' => $this->tableMachines()],
            ['titre' => 'Par projet', 'colonnes' => ['Projet', 'Client', 'Jobs', 'Temps', 'Valorisation'], 'lignes' => $this->tableProjets()],
            ['titre' => 'Par consommable', 'colonnes' => ['Consommable', 'Catégorie', 'Quantité', 'Coût'], 'lignes' => $this->tableConsommables()],
            ['titre' => 'Jobs arrêtés', 'colonnes' => ['Description', 'Projet', 'Machine / catégorie', 'Début', 'Durée', 'Opérateur'], 'lignes' => $this->tableArretes()],
        ];
    }

}