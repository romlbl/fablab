<?php

namespace App\Livewire\Commun;

use Livewire\Component;
use Livewire\Attributes\On;
use Livewire\Attributes\Computed;
use App\Models\Categories;
use App\Models\Clients;
use App\Models\Consommables;
use App\Models\Collaborateurs;
use App\Models\Jobs;
use App\Models\Machines;
use App\Models\Projets;

class OngletJobs extends Component
{
    public Projets $projet;
    private $role;
    public array $filtres = [];
    public array $valeursDefaults = [];

    function mount() {
        $this->role = session('auth_role');
 
        $this->filtres = [
            'machines'     => [],
            'categories'   => [],
            'projets'      => [$this->projet->id],
            'consommables' => [],
            'statut'       => [],
            'dateDebut'    => null,
            'dateFin'      => null,
        ];

        $this->valeursDefaults["projet_id"] = $this->projet->id;
        if($this->role === 'admin' ){
            $this->valeursDefaults["operateur_id"] = session('auth_user_id');
        }
    }

    // listes des filtres : [libellé, [id => nom]]
    #[Computed]
    public function items(){

        if($this->role === 'client' ){
            return [
                'machines'     => ['Machines', Machines::pluck('nom', 'id')->toArray(), 'recherche'],
                'categories'   => ['Catégories', Categories::pluck('nom', 'id')->toArray(), 'recherche'],
                'consommables' => ['Consommables', Consommables::pluck('nom', 'id')->toArray(), 'recherche'],
                'statut'       => ['Statuts', Jobs::STATUTS, 'selection'],
            ];
        }elseif($this->role === 'admin' ){
            return [
                'machines'     => ['Machines', Machines::pluck('nom', 'id')->toArray(), 'recherche'],
                'categories'   => ['Catégories', Categories::pluck('nom', 'id')->toArray(), 'recherche'],
                'clients'      => ['Clients', Clients::pluck('nom', 'id')->toArray(), 'recherche'],
                'operateurs'   => ['Operateurs', Collaborateurs::pluck('nom', 'id')->toArray(), 'recherche'],
                'projets'      => ['Projets', Projets::whereNull('date_archive')->pluck('nom', 'id')->toArray(), 'recherche'],
                'consommables' => ['Consommables', Consommables::pluck('nom', 'id')->toArray(), 'recherche'],
                'statut'       => ['Statuts', Jobs::STATUTS, 'selection'],
            ];
        }
    }

    public function render()
    {
        return view('livewire.commun.onglet-jobs',[
            'items'=> $this->items,
        ]);
    }
}
