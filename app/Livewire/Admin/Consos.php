<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\Attributes\Computed; 
use Livewire\Attributes\On;
use App\Models\Collaborateurs;
use App\Models\Categories;
use App\Models\Consommables;
use App\Models\Fournisseurs;
use App\Models\Unites;
use Illuminate\Support\Facades\Storage;

class Consos extends Component
{

    public ?Collaborateurs $admin = null;
    public string $search = '';
    public $consommables;
    public array $filtres = [
        'categories'   => [],
        'fournisseurs'   => [],
        'visible'      => ['visible'],
        'unites'      => [],
        'dateDebut'    => null,
        'dateFin'      => null,
    ];

    public function mount()
    {
        // client connecté et non archivé, sinon accès refusé
        $this->admin = Collaborateurs::whereNull('date_archive')->find(session('auth_user_id'));
        abort_unless($this->admin, 403);
        $this->consommables = Consommables::all();
        return view('livewire.admin.consos');
    }

    public function archiverConso($idConso)
    {
        $conso = Consommables::find($idConso);

        if (! $conso) {
            return;
        }

        if ($conso->date_archive === null) {
            $conso->date_archive = now();

            if (filled($conso->chemin_image) && Storage::disk('public')->exists($conso->chemin_image)) {
                Storage::disk('public')->delete($conso->chemin_image);
            }

            $conso->chemin_image = null;
        } else {
            $conso->date_archive = null;
        }

        $conso->save();
        $this->resultats();
    }

    #[On('conso-enregistre')]
    public function rafraichirListeConsommables() {
        $this->resultats();
    }

    #[Computed]
    public function items(){
        return [
            'categories'   => ['Catégories', Categories::pluck('nom', 'id')->toArray(), 'recherche'],
            'visible'      => ['Visibilité', Consommables::STATUTS, 'selection'],
            'fournisseurs'  => ['Fournisseurs', Fournisseurs::pluck('nom', 'id')->toArray(), 'recherche'],
            'unites'  =>      ['Unités', Unites::pluck('unite', 'id')->toArray(), 'recherche']
        ];
    }

    #[Computed]
    public function resultats()
    {
        $this->consommables = Consommables::avecDetails()
            ->filtrer($this->filtres)
            ->rechercher($this->search)
            ->orderBy('nom')
            ->get();

        return $this->consommables;
    }


    public function render()
    {
        return view('livewire.admin.consos',[
            'items' => $this->items,
        ]);
    }
}
