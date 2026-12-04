<?php

namespace App\Livewire\Admin;

use App\Models\Categories_projets;
use App\Models\Categories;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Livewire\Attributes\On;
use Livewire\Component;

class OptionRapideModal extends Component
{
    public bool $ouverte = false;
    public string $nom = '';
    public string $table = 'categories_projets';
    public string $titre = 'Nouvelle catégorie';
    public bool $typeMachine = true;

    public function mount($table = 'categories_projets' ){
        $this->table = $table;
    }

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

        if($this->table === "categories_projets" ){
            $categorie = Categories_projets::firstOrCreate(
                ['nom' => $nomPropre],
            );
        }elseif($this->table === "categories" ){
            $categorie = Categories::firstOrCreate(
                ['nom' => $nomPropre],
                ['type' => $this->typeMachine ? 'machine': 'humain'],
            );
        }

        $this->dispatch('categorie-ajoutee', id: $categorie->id, nom: $categorie->nom, table: $this->table);
        $this->fermer();
    }

    public function render(): View
    {
        return view('livewire.admin.option-rapide-modal');
    }
}