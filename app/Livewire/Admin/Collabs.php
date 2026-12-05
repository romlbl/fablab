<?php

namespace App\Livewire\Admin;

use Livewire\Component;

use Livewire\Attributes\Computed; 
use Livewire\Attributes\On;
use App\Models\Collaborateurs;
use App\Models\Type_collab;

class Collabs extends Component
{
 
    public ?Collaborateurs $admin = null;
    public string $search = '';
    public $collaborateurs;
    public array $filtres = [
        'type'       => [],
        'visible'    => ['visible'],
        'dateDebut'  => null,
        'dateFin'    => null,
    ];

    public function mount()
    {   
        // client connecté et non archivé, sinon accès refusé
        $this->admin = Collaborateurs::whereNull('date_archive')->find(session('auth_user_id'));
        abort_unless($this->admin, 403);
        $this->collaborateurs = Collaborateurs::all();
    }

    public function archiverCollab($idCollab) {
        $collab = Collaborateurs::find($idCollab);

        if (! $collab) {
            return;
        }

        if ($collab->date_archive === null) {
            $collab->date_archive = now();
        } else {
            $collab->date_archive = null;
        }
 
        $collab->save();
        $this->resultats();

    }

    #[On('collab-enregistre')]
    public function rafraichirListeCollabs() {
        $this->resultats();
    }

    #[Computed]
    public function items(){
        return [
            'type'     => ['Type', Type_collab::pluck('nom', 'id')->toArray(), 'recherche'],
            'visible'   => ['Visibilité', Collaborateurs::STATUTS, 'selection'],
        ];
    }

    #[Computed]
    public function resultats()
    {
        $this->collaborateurs = Collaborateurs::avecDetails()
            ->filtrer($this->filtres)
            ->rechercher($this->search)
            ->orderBy('nom')
            ->get();

        return $this->collaborateurs;
    }

    public function render()
    {
        return view('livewire.admin.collabs',[
            'items' => $this->items,
        ]);
    }
}
 