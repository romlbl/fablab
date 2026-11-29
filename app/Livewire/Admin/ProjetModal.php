<?php

namespace App\Livewire\Admin;

use Livewire\Component; 

class ProjetModal extends Component
{
    public string $titreModal = 'Nouveau projet';
    public string $boutonModal = 'Créer le projet';

    public function creer(){
        dump('oui');
    }

    public function render()
    {
        return view('livewire.admin.projet-modal');
    }
}
 