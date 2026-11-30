<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\Attributes\Computed;
use App\Models\Collaborateurs;
use Illuminate\Support\Collection;
use App\Models\Jobs;
use App\Models\Machines;
use App\Models\Categories;
use App\Models\Projets; 
use App\Models\Consommables;
use App\Models\Clients;
use Livewire\Attributes\On;

class Accueil extends Component
{
    public ?Collaborateurs $admin = null;
    public string $selecteurConceptionGlobal = 'semaine';
    public string $selecteurConception = 'semaine';
    public array $valeursDefaults = [];

    protected array $couleursDispo = [
        '#E1AE17', '#132340', '#5BADCB', '#F2C94C', '#F2994A', '#6FCF97', '#27AE60',
        '#219653', '#56CCF2', '#2D9CDB', '#BB6BD9', '#9B51E0', '#EB5757', '#FF0000',
    ];

    public function mount() {
        // admin connecté et non archivé, sinon accès refusé
        $this->admin = Collaborateurs::whereNull('date_archive')->find(session('auth_user_id'));
        abort_unless($this->admin, 403);
        
        $this->valeursDefaults["operateur_id"] = $this->admin->id;
    }

    //tri par job les plus chere
    //bputon modifer

    #[Computed]
    public function statsConceptionTotal(){
        $jobs = Jobs::query()->whereNull('id_machine')->get();

        return $this->segments($jobs, $this->selecteurConceptionGlobal);
    }
 
    #[Computed]
    public function statsConception(){
        $jobs = Jobs::query()
            ->whereNull('id_machine')
            ->where('id_operateur', $this->admin->id)
            ->get();

        return $this->segments($jobs, $this->selecteurConception, "perso");
    }

    // regroupe les jobs par categorie conception et additionne les minutes
    private function segments($jobs, $periode, $type = "total"): array
    {
        $segments = [];

        $debut = match ($periode) {
            'semaine' => now()->startOfWeek(),
            'mois' => now()->startOfMonth(),
            'annee' => now()->startOfYear(),
            default => now()->startOfWeek(),
        };

        $fin = now();

        $jobsFiltres = $jobs->filter(fn ($job) =>
            $job->debut !== null &&
            $job->fin !== null &&
            $job->debut > $debut &&
            $job->fin < $fin &&
            $job->id_machine === null
        );

        // Regroupement par catégorie 
        $groupes = $jobsFiltres->groupBy(fn ($job) => $job->categorie->nom);

        foreach ($groupes as $categorie => $groupe) {
            $minutes = $groupe->sum(fn ($job) => $job->dureeMinutes());

            if ($minutes > 0) {
                $label = (string) $categorie;

                $segments[] = [
                    'label' => $label,
                    'value' => $minutes,
                    'color' => $this->couleurPourSegment($segments, $label . $type ),
                ];
            }
        }

        return [
            'segments' => $segments,
            'total'    => array_sum(array_column($segments, 'value')),
        ];
    }

    private function couleurPourSegment($segments,$label){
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

    //jobs 
    public array $filtres = [
        'machines'     => [],
        'categories'   => [],
        'projets'      => [],
        'clients'      => [],
        'operateurs'   => [],
        'consommables' => [],
        'statut'       => ['en attente'],
        'dateDebut'    => null,
        'dateFin'      => null,
    ];

    #[Computed]
    public function items(){
        return [
            'machines'     => ['Machines', Machines::pluck('nom', 'id')->toArray(), 'recherche'],
            'categories'   => ['Catégories', Categories::pluck('nom', 'id')->toArray(), 'recherche'],
            'clients'      => ['Clients', Clients::pluck('nom', 'id')->toArray(), 'recherche'],
            'operateurs'   => ['Operateurs', Collaborateurs::pluck('nom', 'id')->toArray(), 'recherche'],
            'projets'      => ['Projets', Projets::pluck('nom', 'id')->toArray(), 'recherche'],
            'consommables' => ['Consommables', Consommables::pluck('nom', 'id')->toArray(), 'recherche'],
            'statut'       => ['Statuts', Jobs::STATUTS, 'selection'],
        ];
    }

    public function render()
    {
        return view('livewire.admin.accueil', [
            'statsConceptionTotal'    => $this->statsConceptionTotal,
            'statsConception'    => $this->statsConception,
            'items' => $this->items,
        ]);
    }
}
 