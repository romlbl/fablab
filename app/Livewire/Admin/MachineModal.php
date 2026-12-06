<?php

namespace App\Livewire\Admin;

use App\Livewire\Commun\ChampCropperImage;
use App\Models\Categories;
use App\Models\Machines;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\On;
use Livewire\Component;

class MachineModal extends Component
{
    public string $titreModal = 'Nouvelle machine';
    public string $boutonModal = 'Ajouter la machine';
    public ?int $machineId = null;
    public ?string $cheminImage = null;
    public ?string $cheminImageBase = null;

    public array $suggestions = [
        'categories' => [],
    ];

    public array $machine = [
        'nom'          => '',
        'description'  => '',
        'categorie_id' => null,
    ];

    public function mount(){
        $this->chargerSuggestions();
    }

    private function chargerSuggestions(){
        $this->suggestions = [
            'categories' => Categories::orderBy('nom')->pluck('nom', 'id')->toArray(),
        ];
    }

    #[On('ouvrir-ajout-machine')]
    public function ouvrirCreation(){
        $this->machineId = null;
        $this->titreModal = 'Nouvelle machine';
        $this->boutonModal = 'Ajouter la machine';
        $this->cheminImage = null;
        $this->cheminImageBase = null;
        $this->machine = [
            'nom'          => '',
            'description'  => '',
            'categorie_id' => null,
        ];

        $this->chargerSuggestions();
        $this->resetErrorBag();
        $this->dispatch('cropper-set-image', path: null, filename: null);
        $this->dispatch('machine-charge');
    }

    #[On('modifier-machine')]
    public function modifierMachine($idMachine) {
        $machine = Machines::find($idMachine);

        if (! $machine) {
            return;
        }

        $this->machineId = $machine->id;
        $this->titreModal = 'Modifier la machine';
        $this->boutonModal = 'Enregistrer';
        $this->cheminImage = $machine->chemin_image ?? null;
        $this->cheminImageBase = $this->cheminImage;
        $this->machine = [
            'nom'          => $machine->nom ?? '',
            'description'  => $machine->description ?? '',
            'categorie_id' => $machine->id_categorie ?? $machine->categorie_id ?? null,
        ];

        $this->chargerSuggestions();
        $this->resetErrorBag();

        $this->dispatch(
            'cropper-set-image',
            path: $this->cheminImage,
            filename: 'machine-' . $machine->id
        );
        $this->dispatch('machine-charge');
    }

    #[On('option-rapide-ajoutee')]
    public function onOptionRapideAjoutee($champ, i$id, $nom) {
        $this->chargerSuggestions();

        $cleId = $champ . '_id';
        if (array_key_exists($cleId, $this->machine)) {
            $this->machine[$cleId] = is_numeric($id) ? (int) $id : $id;
            $this->dispatch('option-rapide-selectionnee', champ: $champ, id: $id, nom: $nom);
        }
    }

    public function enregistrerMachine() {
        $this->validate([
            'machine.nom'          => ['required', 'string', 'max:255'],
            'machine.description'  => ['nullable', 'string'],
            'machine.categorie_id' => ['nullable', Rule::exists('categories', 'id')],
        ],[
            'machine.nom.required' => 'Veuillez saisir un nom pour la machine.',
            'machine.nom.max' => 'Le nom de la machine ne peut pas dépasser 255 caractères.',
            'machine.description.nullable' => 'La description de la machine doit être une chaîne de caractères.',
            'machine.categorie_id.exists' => 'La catégorie de la machine sélectionnée n\'existe pas.',
        ]);

        $nomMachine = trim((string) ($this->machine['nom'] ?? ''));

        $this->cheminImage = ChampCropperImage::finaliserImage(
            currentPath: $this->cheminImage,
            originalPath: $this->cheminImageBase,
            folder: 'machines',
            filename: $nomMachine !== '' ? $nomMachine : null
        );

        $this->cheminImageBase = $this->cheminImage;

        $donnees = [
            'nom'          => $this->machine['nom'],
            'description'  => $this->machine['description'],
            'id_categorie' => $this->machine['categorie_id'],
            'chemin_image' => $this->cheminImage,
        ];

        if ($this->machineId) {
            Machines::whereKey($this->machineId)->update($donnees);
        } else {
            Machines::create($donnees);
        }

        $this->dispatch('machine-enregistre');
        $this->dispatch('fermer-ajout');
    }

    public function reinitialiser() {
        $this->machineId = null;
        $this->titreModal = 'Nouvelle machine';
        $this->boutonModal = 'Ajouter la machine';
        $this->cheminImage = null;
        $this->cheminImageBase = null;
        $this->machine = [
            'nom'          => '',
            'description'  => '',
            'categorie_id' => null,
        ];
        $this->resetErrorBag();
    }

    public function render(){
        return view('livewire.admin.machine-modal');
    }
}