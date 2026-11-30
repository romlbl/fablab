<?php

namespace App\Livewire\Admin;

use App\Models\Projets;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\On;
use Livewire\Component;

class ProjetModal extends Component
{
    public string $titreModal = 'Nouveau projet';
    public string $boutonModal = 'Créer le projet';
    public ?int $projetId = null;
    public ?string $imagePath = null;
    public ?string $originalImagePath = null;

    #[On('ouvrir-ajout-projet')]
    public function ouvrirCreation(){
        $this->projetId = null;
        $this->titreModal = 'Nouveau projet';
        $this->boutonModal = 'Créer le projet';
        $this->imagePath = null;
        $this->originalImagePath = null;

        $this->dispatch('cropper-set-image', path: null, filename: null);
    }

    #[On('modifier-projet')]
    public function modifierProjet($idProjet) {
        $projet = Projets::find($idProjet);

        if (! $projet) {
            return;
        }

        $this->projetId = $projet->id;
        $this->titreModal = 'Modifier le projet';
        $this->boutonModal = 'Modifier le projet';
        $this->imagePath = $projet->image ?? null;
        $this->originalImagePath = $this->imagePath;

        $this->dispatch(
            'cropper-set-image',
            path: $this->imagePath,
            filename: 'projet-' . $projet->id
        );
    }

    public function enregistrerProjet() {
        // Déplace l'image 
        $this->imagePath = ChampCropperImage::finaliserImage(
            currentPath: $this->imagePath,
            originalPath: $this->originalImagePath,
            folder: 'projets',
            filename: 'couverture-projet'
        );

        $this->originalImagePath = $this->imagePath;

        /*if ($this->projetId) {
            Projets::whereKey($this->projetId)->update([
                'image' => $this->imagePath,
            ]);
        } else {
            Projets::create([
                'image' => $this->imagePath,
            ]);
        }*/

        $this->dispatch('fermer-ajout');
    }

    public function reinitialiser(){
        $this->projetId = null;
        $this->titreModal = 'Nouveau projet';
        $this->boutonModal = 'Créer le projet';
        $this->imagePath = null;
        $this->originalImagePath = null;
    }

    public function render(): View
    {
        return view('livewire.admin.projet-modal');
    }
}