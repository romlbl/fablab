<?php

namespace App\Livewire\Commun;

use App\Models\Jobs;
use Livewire\Component;

class BadgeArretes extends Component
{
    public function render()
    {
        // compte seulement les jobs du client connecté
        $nombre = Jobs::where('id_client', session('auth_user_id'))
            ->where('statut', 'arrêté')
            ->count();

        return view('livewire.commun.badge-arretes', ['nombre' => $nombre]);
    }
}