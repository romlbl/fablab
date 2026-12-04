<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use App\Models\Collaborateurs;
use Livewire\Attributes\Computed;
use App\Models\Categories;
use App\Models\Machines as MachinesModel;
use Livewire\Attributes\On;
use Illuminate\Support\Facades\Storage;

class Machines extends Component
{

    public ?Collaborateurs $admin = null;
    public string $search = '';
    public $machines;
    public array $filtres = [
        'categories'   => [],
        'visible'      => ['visible'],
        'dateDebut'    => null,
        'dateFin'      => null,
    ];

    public function mount()
    {
        // client connecté et non archivé, sinon accès refusé
        $this->admin = Collaborateurs::whereNull('date_archive')->find(session('auth_user_id'));
        abort_unless($this->admin, 403);
        $this->machines = MachinesModel::all();
        return view('livewire.admin.machines');
    }

    public function archiverMachine($idMachine)
    {
        $machine = MachinesModel::find($idMachine);

        if (! $machine) {
            return;
        }

        if ($machine->date_archive === null) {
            $machine->date_archive = now();

            if (filled($machine->chemin_image) && Storage::disk('public')->exists($machine->chemin_image)) {
                Storage::disk('public')->delete($machine->chemin_image);
            }

            $machine->chemin_image = null;
        } else {
            $machine->date_archive = null;
        }

        $machine->save(); 
        $this->resultats();
    }

    #[On('machine-enregistre')]
    public function rafraichirListeMachines() {
        $this->resultats();
    }

    #[Computed]
    public function items(){
        return [
            'categories'   => ['Catégories', Categories::pluck('nom', 'id')->toArray(), 'recherche'],
            'visible'      => ['Visibilité', MachinesModel::STATUTS, 'selection'],
        ];
    }

    #[Computed]
    public function resultats()
    {
        $this->machines = MachinesModel::avecDetails()
            ->filtrer($this->filtres)
            ->rechercher($this->search)
            ->orderBy('nom')
            ->get();

        return $this->machines;
    }

    public function render()
    {
        return view('livewire.admin.machines',[
            'items' => $this->items,
        ]);
    }

}
 