<?php

namespace App\Livewire\Admin;

use App\Livewire\Commun\ChampCropperImage;
use App\Models\Categories_projets as Categories;
use App\Models\Clients;
use App\Models\Projets;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\On;
use Livewire\Component;

class ProjetModal extends Component
{
    public string $titreModal = 'Nouveau projet';
    public string $boutonModal = 'Créer le projet';
    public ?int $projetId = null;
    public ?string $cheminImage = null;
    public ?string $cheminImageBase = null;

    public array $suggestions = [
        'clients'    => [],
        'categories' => [],
    ];

    public array $projet = [
        'titre'        => '',
        'description'  => '',
        'client_id'    => null,
        'categorie_id' => null,
    ];

    public function mount() {
        $this->chargerSuggestions();
    }

    private function chargerSuggestions()  {
        $this->suggestions = [
            'clients'    => Clients::orderBy('nom')->pluck('nom', 'id')->toArray(),
            'categories' => Categories::orderBy('nom')->pluck('nom', 'id')->toArray(),
        ];
    }

    #[On('ouvrir-ajout-projet')]
    public function ouvrirCreation() {
        $this->projetId = null;
        $this->titreModal = 'Nouveau projet';
        $this->boutonModal = 'Créer le projet';
        $this->cheminImage = null;
        $this->cheminImageBase = null;
        $this->projet = [
            'titre'        => '',
            'description'  => '',
            'client_id'    => null,
            'categorie_id' => null,
        ];

        $this->chargerSuggestions();
        $this->resetErrorBag();
        $this->dispatch('cropper-set-image', path: null, filename: null);
        $this->dispatch('projet-charge');
    }

    #[On('modifier-projet')]
    public function modifierProjet($idProjet){
        $projet = Projets::find($idProjet);

        if (! $projet) {
            return;
        }

        $this->projetId = $projet->id;
        $this->titreModal = 'Modifier le projet';
        $this->boutonModal = 'Enregistrer';
        $this->cheminImage = $projet->chemin_image ?? null;
        $this->cheminImageBase = $this->cheminImage;
        $this->projet = [
            'titre'        => $projet->titre ?? $projet->nom ?? '',
            'description'  => $projet->description ?? '',
            'client_id'    => $projet->id_client ?? $projet->client_id ?? null,
            'categorie_id' => $projet->id_categorie_projet ?? $projet->categorie_id ?? null,
        ];

        $this->chargerSuggestions();
        $this->resetErrorBag();

        $this->dispatch(
            'cropper-set-image',
            path: $this->cheminImage,
            filename: 'projet-' . $projet->id
        );
        $this->dispatch('projet-charge');
    }

    #[On('option-rapide-ajoutee')]
    public function onOptionRapideAjoutee($champ, $id, $nom){
        $this->chargerSuggestions();

        $cleId = $champ . '_id';
        if (array_key_exists($cleId, $this->projet)) {
            $this->projet[$cleId] = $id;
            $this->dispatch('option-rapide-selectionnee', champ: $champ, id: $id, nom: $nom);
        }
    }

    public function enregistrerProjet() {
        $this->validate([
            'projet.titre'        => ['required', 'string', 'max:255'],
            'projet.description'  => ['nullable', 'string'],
            'projet.client_id'    => ['nullable', 'exists:clients,id'],
            'projet.categorie_id' => ['nullable', Rule::exists('categories_projets', 'id')],
        ],[
            'projet.titre.required' => 'Veuillez saisir un titre pour le projet.',
            'projet.titre.max' => 'Le titre du projet ne peut pas dépasser 255 caractères.',
            'projet.description.nullable' => 'La description du projet doit être une chaîne de caractères.',
            'projet.client_id.exists' => 'Le client sélectionné n\'existe pas.',
            'projet.categorie_id.exists' => 'La catégorie du projet sélectionnée n\'existe pas.',
        ]);

        $nomProjet = trim($this->projet['titre'] ?? '');

        $this->cheminImage = ChampCropperImage::finaliserImage(
            currentPath: $this->cheminImage,
            originalPath: $this->cheminImageBase,
            folder: 'projets',
            filename: $nomProjet !== '' ? $nomProjet : null
        );

        $this->cheminImageBase = $this->cheminImage;

        $donnees = [
            'nom'                 => $this->projet['titre'],
            'description'         => $this->projet['description'],
            'id_client'           => $this->projet['client_id'],
            'id_categorie_projet' => $this->projet['categorie_id'],
            'chemin_image'        => $this->cheminImage,
        ];

        if ($this->projetId) {
            Projets::whereKey($this->projetId)->update($donnees);
        } else {
            Projets::create($donnees);
        }

        $this->dispatch('projet-enregistre');
        $this->dispatch('fermer-ajout');
    }

    public function reinitialiser() {
        $this->projetId = null;
        $this->titreModal = 'Nouveau projet';
        $this->boutonModal = 'Créer le projet';
        $this->cheminImage = null;
        $this->cheminImageBase = null;
        $this->projet = [
            'titre'        => '',
            'description'  => '',
            'client_id'    => null,
            'categorie_id' => null,
        ];
        $this->resetErrorBag();
    }

    public function render(): View
    {
        return view('livewire.admin.projet-modal');
    }
}