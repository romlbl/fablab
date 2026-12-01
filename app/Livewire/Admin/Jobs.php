<?php

namespace App\Livewire\Admin;

use Livewire\Component;

use Livewire\Attributes\Computed;
use App\Models\Collaborateurs;
use Illuminate\Support\Collection;
use App\Models\Jobs as JobsModel;
use App\Models\Machines;
use App\Models\Categories;
use App\Models\Projets; 
use App\Models\Consommables;
use App\Models\Clients;
use Livewire\Attributes\On;

class Jobs extends Component
{

    public ?Collaborateurs $admin = null;
    public array $valeursDefaults = [];
    public string $recherche = '';


    public function mount() {
        // admin connecté et non archivé, sinon accès refusé
        $this->admin = Collaborateurs::whereNull('date_archive')->find(session('auth_user_id'));
        abort_unless($this->admin, 403);
        
        $this->valeursDefaults["operateur_id"] = $this->admin->id;
    }

    public array $filtres = [
        'machines'     => [],
        'categories'   => [],
        'projets'      => [],
        'clients'      => [],
        'operateurs'   => [],
        'consommables' => [],
        'statut'       => [],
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
            'projets'      => ['Projets', Projets::whereNull('date_archive')->pluck('nom', 'id')->toArray(), 'recherche'],
            'consommables' => ['Consommables', Consommables::pluck('nom', 'id')->toArray(), 'recherche'],
            'statut'       => ['Statuts', JobsModel::STATUTS, 'selection'],
        ];
    }


    public function render()
    {
        return view('livewire.admin.jobs',[
            'items' => $this->items,
        ]);
        
    }
}
 