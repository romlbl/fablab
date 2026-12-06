<?php

namespace App\Livewire\Admin;

use App\Models\Collaborateurs;
use App\Models\Type_collab as Type;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\On;
use Livewire\Component;
use Illuminate\Validation\Rule;

class CollabModal extends Component
{
    public string $titreModal = 'Nouveau collaborateur';
    public string $boutonModal = 'Ajouter';

    public array $suggestions = [
        'types' => [],
    ];

    public array $collab = [
        'nom'     => '',
        'type_id' => null,
        'mdp'     => '',
    ];

    public function mount() {
        $this->chargerSuggestions();
    }

    private function chargerSuggestions(){
        $this->suggestions = [
            'types' => Type::orderBy('nom')->pluck('nom', 'id')->toArray(),
        ];
    }

    #[On('ouvrir-ajout-collab')]
    public function ouvrirCreation() {
        $this->reinitialiser();
        $this->chargerSuggestions();
        $this->dispatch('collab-charge');
    }

    #[On('option-rapide-ajoutee')]
    public function onOptionRapideAjoutee($champ, $id, $nom){
        $this->chargerSuggestions();

        $cleId = $champ . '_id';
        if (array_key_exists($cleId, $this->collab)) {
            $idNormalise = is_numeric($id) ? $id : $id;
            $this->collab[$cleId] = $idNormalise;
            $this->dispatch('option-rapide-selectionnee', champ: $champ, id: $idNormalise, nom: $nom);
        }
    }

    public function enregistrerCollab(){
        $this->validate([
            'collab.nom'     => ['required', 'string', 'max:255'],
            'collab.type_id' => ['nullable', 'integer', Rule::exists('type_collabs', 'id')],
            'collab.mdp'     => ['required', 'string', 'min:4'],
        ],[
            'collab.nom.required' => 'Veuillez saisir un nom.',
            'collab.mdp.required' => 'Veuillez saisir un mot de passe ',
            'collab.mdp.min'      => 'Le mot de passe doit contenir au moins 4 caractères.',
            'collab.type_id.exists'   => 'Le type de collaborateur sélectionné est invalide.',
        ]);

        $donnees = [
            'nom'     => trim( $this->collab['nom']),
            'id_type' => $this->collab['type_id'],
        ];

        if (! empty($this->collab['mdp'])) {
            $donnees['mdp_hash'] = Hash::make($this->collab['mdp']);
        }

        Collaborateurs::create($donnees);

        $this->dispatch('collab-enregistre');
        $this->dispatch('fermer-ajout');
    }

    public function reinitialiser() {
        $this->collabId = null;
        $this->titreModal = 'Nouveau collaborateur';
        $this->boutonModal = 'Ajouter';
        $this->collab = [
            'nom'     => '',
            'type_id' => null,
            'mdp'     => '',
        ];
        $this->resetErrorBag();
    }

    public function render()
    {
        return view('livewire.admin.collab-modal');
    }
}