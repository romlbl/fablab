<?php

namespace App\Livewire\Admin;

use Livewire\Component;

use Livewire\Attributes\Computed; 
use Livewire\Attributes\On;
use App\Models\Clients as ClientsModel;
use App\Models\Collaborateurs;
use App\Models\Types_client;

class Clients extends Component
{

    public ?Collaborateurs $admin = null;
    public string $search = '';
    public $clients;
    public array $filtres = [
        'type'       => [],
        'visible'    => ['visible'],
        'dateDebut'  => null,
        'dateFin'    => null,
    ];

    public function mount()
    {   
        // admin connecté et non archivé, sinon accès refusé
        $this->admin = Collaborateurs::whereNull('date_archive')->find(session('auth_user_id'));
        abort_unless($this->admin, 403);
        $this->clients = ClientsModel::all();
    }

    public function archiverClient($idClient) {
        $client = ClientsModel::find($idClient);

        if (! $client) {
            return;
        }

        if ($client->date_archive === null) {
            $client->date_archive = now();
        } else {
            $client->date_archive = null;
        }
 
        $client->save();
        $this->resultats();

    }

    #[On('client-enregistre')]
    public function rafraichirListeClients() {
        $this->resultats();
    }

    #[Computed]
    public function items(){
        return [
            'type'     => ['Type', Types_client::pluck('nom', 'id')->toArray(), 'recherche'],
            'visible'   => ['Visibilité', ClientsModel::STATUTS, 'selection'],
        ];
    }

    #[Computed]
    public function resultats()
    {
        $this->clients = ClientsModel::avecDetails()
            ->filtrer($this->filtres)
            ->rechercher($this->search)
            ->orderBy('nom')
            ->get();

        return $this->clients;
    }

    public function render()
    {
        return view('livewire.admin.clients',[
            'items' => $this->items,
        ]);
    } 
}
