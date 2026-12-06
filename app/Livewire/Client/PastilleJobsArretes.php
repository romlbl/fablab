<?php

namespace App\Livewire\Client;

use App\Models\Jobs;
use Livewire\Component;

class PastilleJobsArretes extends Component
{
    public int $nbArretes = 0;

    public function mount(){
        $this->actualiserCompteur();
    }

    public function actualiserCompteur() {
        $clientId = session('auth_user_id') ?? auth()->id();

        if (! $clientId) {
            $this->nbArretes = 0;
            return;
        }

        $this->nbArretes = Jobs::where('id_client', $clientId)
            ->where('statut', 'arrêté')
            ->whereBetween('fin', [now()->subDays(7), now()])
            ->count();
    }

    public function render()
    {
        return view('livewire.client.pastille-jobs-arretes');
    }
}