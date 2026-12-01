<?php

namespace App\Livewire\Admin;

use App\Models\Categories_projets as Categories;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Livewire\Attributes\On;
use Livewire\Component;

class OptionRapideModal extends Component
{
    public bool $ouverte = false;
    public string $nom = '';

    #[On('ouvrir-option-rapide-categorie')]
    public function ouvrir($suggestionNom = null){
        $this->resetValidation();
        $this->nom = trim((string) $suggestionNom);
        $this->ouverte = true;
    }

    public function fermer() {
        $this->ouverte = false;
        $this->reset(['nom']);
        $this->resetValidation();
    }

    public function enregistrerCategorie() {
        $this->validate([
            'nom' => ['required', 'string', 'min:2', 'max:120'],
        ], [
            'nom.required' => 'Veuillez saisir un nom de catégorie.',
            'nom.min' => 'Le nom doit contenir au moins 2 caractères.',
        ]);

        $nomPropre = trim($this->nom);

        $categorie = Categories::firstOrCreate(
            ['nom' => $nomPropre],
        );

        $this->dispatch('categorie-ajoutee', id: $categorie->id, nom: $categorie->nom);
        $this->fermer();
    }

    public function render(): View
    {
        return view('livewire.admin.option-rapide-modal');
    }
}