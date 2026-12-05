<?php

namespace App\Livewire\Admin;

use App\Models\Collaborateurs;
use App\Models\Type_collab as Type;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\On;
use Livewire\Component;

class CollabModal extends Component
{
    public string $titreModal = 'Nouveau collaborateur';
    public string $boutonModal = 'Ajouter';
    public ?int $collabId = null;

    public array $suggestions = [
        'types' => [],
    ];

    public array $collab = [
        'nom'     => '',
        'type_id' => null,
        'mdp'     => '',
    ];

    public function mount(): void
    {
        $this->chargerSuggestions();
    }

    private function chargerSuggestions(): void
    {
        $this->suggestions = [
            'types' => Type::orderBy('nom')->pluck('nom', 'id')->toArray(),
        ];
    }

    #[On('ouvrir-ajout-collab')]
    public function ouvrirCreation(): void
    {
        $this->reinitialiser();
        $this->chargerSuggestions();
        $this->dispatch('collab-charge');
    }

    #[On('option-rapide-ajoutee')]
    public function onOptionRapideAjoutee(string $champ, int|string $id, string $nom): void
    {
        $this->chargerSuggestions();

        $cleId = $champ . '_id';
        if (array_key_exists($cleId, $this->collab)) {
            $idNormalise = is_numeric($id) ? (int) $id : $id;
            $this->collab[$cleId] = $idNormalise;
            $this->dispatch('option-rapide-selectionnee', champ: $champ, id: $idNormalise, nom: $nom);
        }
    }

    public function enregistrerCollab(): void
    {
        $reglesMdp = $this->collabId
            ? ['nullable', 'string', 'min:4']
            : ['required', 'string', 'min:4'];

        $this->validate([
            'collab.nom'     => ['required', 'string', 'max:255'],
            'collab.type_id' => ['nullable', 'integer', 'exists:type_collabs,id'],
            'collab.mdp'     => $reglesMdp,
        ]);

        $donnees = [
            'nom'     => trim((string) $this->collab['nom']),
            'id_type' => $this->collab['type_id'],
        ];

        if (! empty($this->collab['mdp'])) {
            $donnees['mdp_hash'] = Hash::make($this->collab['mdp']);
        }

        if ($this->collabId) {
            Collaborateurs::whereKey($this->collabId)->update($donnees);
        } else {
            Collaborateurs::create($donnees);
        }

        $this->dispatch('collab-enregistre');
        $this->dispatch('fermer-ajout');
    }

    public function reinitialiser(): void
    {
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