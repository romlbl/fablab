<?php

namespace App\Livewire\Admin;

use App\Models\Jobs;
use Livewire\Component;

class PastilleJobsEnAttente extends Component
{
    public int $nbEnAttente = 0;

    public function mount()  {
        $this->actualiserCompteur();
    }

    public function actualiserCompteur() {
        $this->nbEnAttente = Jobs::where('statut', 'en attente')->count();
    }

    public function render()
    {
        return view('livewire.admin.pastille-jobs-en-attente');
    }
}