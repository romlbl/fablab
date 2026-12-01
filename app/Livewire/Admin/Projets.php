<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\Attributes\Computed;
use App\Models\Projets as ProjetsModel;
use App\Models\Collaborateurs;
use App\Models\Categories_projets;
use App\Models\Clients;
use Livewire\Attributes\On;
use Illuminate\Support\Facades\Storage;

class Projets extends Component
{
    public ?Collaborateurs $admin = null;
    public string $search = '';
    public $projets;
    public array $filtres = [
        'clients'      => [],
        'categories'   => [],
        'visible'      => ['visible'],
        'coutMin'      => 0,
        'coutMax'      => 0,
        'dateDebut'    => null,
        'dateFin'      => null,
    ];

    public function mount()
    {   
        // client connecté et non archivé, sinon accès refusé
        $this->admin = Collaborateurs::whereNull('date_archive')->find(session('auth_user_id'));
        abort_unless($this->admin, 403);
        $this->projets = ProjetsModel::all();
        $this->filtres['coutMax'] = $this->plafondCout;
    }

    public function archiverProjet($idProjet) {
        $projet = ProjetsModel::find($idProjet);

        if (! $projet) {
            return;
        }

        if ($projet->date_archive === null) {
            $projet->date_archive = now();
            if ( Storage::disk('public')->exists($projet->chemin_image )) {
                Storage::disk('public')->delete($projet->chemin_image );
            }
            $projet->chemin_image = null;
        } else {
            $projet->date_archive = null;
        }

        $projet->save();
        $this->resultats();

    }
    #[On('projet-enregistre')]
    public function rafraichirListeProjets() {
        $this->resultats();
    }

    // plus gros coût de projet
    #[Computed]
    public function plafondCout(): int
    {
        $max = ProjetsModel::with('jobs.jobConsommables')->get()->max(fn ($p) => $p->valorisation());

        return (int) ceil($max ?? 0);
    }

    #[Computed]
    public function items(){
        return [
            'clients'      => ['Clients', Clients::pluck('nom', 'id')->toArray(), 'recherche'],
            'categories'   => ['Catégories', Categories_projets::pluck('nom', 'id')->toArray(), 'recherche'],
            'visible'      => ['Visibilité', ProjetsModel::STATUTS, 'selection'],
        ];
    }

    #[Computed]
    public function resultats()
    {
        $this->projets = ProjetsModel::avecDetails()
            ->filtrer($this->filtres)
            ->rechercher($this->search)
            ->whereNull('date_archive')
            ->orderBy('nom')
            ->get();

        $this->projets = ProjetsModel::filtrerValorisation(
            $this->projets,
            (float) ($this->filtres['coutMin'] ?? 0),
            (float) ($this->filtres['coutMax'] ?? 0)
        );

        return $this->projets;
    }

    public function render()
    {
        return view('livewire.admin.projets',[
            'items' => $this->items,
        ]);
    }
}
 