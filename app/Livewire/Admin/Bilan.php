<?php

namespace App\Livewire\Admin;

use App\Models\Collaborateurs;
use App\Services\BilanDonnees;
use Livewire\Attributes\Computed;
use Livewire\Component;

class Bilan extends Component
{
    public array $periode = ['dateDebut' => null, 'dateFin' => null];

    public function mount()
    {
        // admin connecté et non archivé, sinon accès refusé
        abort_unless(Collaborateurs::whereNull('date_archive')->find(session('auth_user_id')), 403);

        $this->periode = [
            'dateDebut' => now()->startOfMonth()->toDateString(),
            'dateFin'   => now()->toDateString(),
        ];
    }

    #[Computed]
    public function bilan(): BilanDonnees
    {
        return new BilanDonnees($this->periode['dateDebut'], $this->periode['dateFin']);
    }

    public function render()
    {
        return view('livewire.admin.bilan');
    }
}