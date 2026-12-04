<?php

namespace App\Livewire\Admin;

use App\Models\Categories;
use App\Models\Consommables;
use App\Models\Fournisseurs;
use App\Models\Unites;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\On;
use Livewire\Component;

class ConsoModal extends Component
{
    public string $titreModal = 'Nouveau consommable';
    public string $boutonModal = 'Ajouter le consommable';
    public ?int $consoId = null;
    public ?string $cheminImage = null;
    public ?string $cheminImageBase = null;

    public array $suggestions = [
        'categories'   => [],
        'unites'       => [],
        'fournisseurs' => [],
    ];

    public array $conso = [
        'nom'            => '',
        'description'    => '',
        'categorie_id'   => null,
        'unite_id'       => null,
        'fournisseur_id' => null,
        'prix'           => null,
        'format'         => '',
    ];

    public function mount() {
        $this->chargerSuggestions();
    }

    private function chargerSuggestions() {
        $this->suggestions = [
            'categories'   => Categories::orderBy('nom')->pluck('nom', 'id')->toArray(),
            'unites'       => Unites::orderBy('unite')->pluck('unite', 'id')->toArray(),
            'fournisseurs' => Fournisseurs::orderBy('nom')->pluck('nom', 'id')->toArray(),
        ];
    }

    #[On('ouvrir-ajout-conso')]
    public function ouvrirCreation() {
        $this->consoId = null;
        $this->titreModal = 'Nouveau consommable';
        $this->boutonModal = 'Ajouter le consommable';
        $this->cheminImage = null;
        $this->cheminImageBase = null;
        $this->conso = [
            'nom'            => '',
            'description'    => '',
            'categorie_id'   => null,
            'unite_id'       => null,
            'fournisseur_id' => null,
            'prix'           => null,
            'format'         => '',
        ];

        $this->chargerSuggestions();
        $this->resetErrorBag();
        $this->dispatch('cropper-set-image', path: null, filename: null);
        $this->dispatch('conso-charge');
    }

    #[On('modifier-conso')]
    public function modifierConso($idConso) {
        $conso = Consommables::find($idConso);

        if (! $conso) {
            return;
        }

        $this->consoId = $conso->id;
        $this->titreModal = 'Modifier le consommable';
        $this->boutonModal = 'Enregistrer';
        $this->cheminImage = $conso->chemin_image ?? null;
        $this->cheminImageBase = $this->cheminImage;
        $this->conso = [
            'nom'            => $conso->titre ?? $conso->nom ?? '',
            'description'    => $conso->description ?? '',
            'categorie_id'   => $conso->id_categorie ?? $conso->categorie_id ?? null,
            'unite_id'       => $conso->id_unite ?? $conso->id_unit ?? $conso->unite_id ?? null,
            'fournisseur_id' => $conso->fournisseur ?? $conso->fournisseur_id ?? null,
            'prix'           => $conso->prix_unite ?? $conso->prix ?? null,
            'format'         => $conso->format_brute_vente ?? $conso->format ?? '',
        ];

        $this->chargerSuggestions();
        $this->resetErrorBag();

        $this->dispatch(
            'cropper-set-image',
            path: $this->cheminImage,
            filename: 'conso-' . $conso->id
        );
        $this->dispatch('conso-charge');
    }

    #[On('option-rapide-ajoutee')]
    public function onOptionRapideAjoutee($champ, $id,  $nom){
        $this->chargerSuggestions();

        $cleId = $champ . '_id';
        if (array_key_exists($cleId, $this->conso)) {
            $this->conso[$cleId] = is_numeric($id) ? (int) $id : $id;
            $this->dispatch('option-rapide-selectionnee', champ: $champ, id: $id, nom: $nom);
        }
    }

    public function enregistrerConso(){
        $this->validate([
            'conso.nom'            => ['required', 'string', 'max:255'],
            'conso.description'    => ['nullable', 'string'],
            'conso.categorie_id'   => ['nullable', Rule::exists('categories', 'id')],
            'conso.unite_id'       => ['required', Rule::exists('unites', 'id')],
            'conso.fournisseur_id' => ['nullable', Rule::exists('fournisseurs', 'id')],
            'conso.prix'           => ['nullable', 'numeric', 'min:0'],
            'conso.format'         => ['nullable', 'string', 'max:255'],
        ]);

        $nomConso = trim((string) ($this->conso['nom'] ?? ''));

        $this->cheminImage = ChampCropperImage::finaliserImage(
            currentPath: $this->cheminImage,
            originalPath: $this->cheminImageBase,
            folder: 'consommables',
            filename: $nomConso !== '' ? $nomConso : null
        );

        $this->cheminImageBase = $this->cheminImage;

        $donnees = [
            'nom'                => $this->conso['nom'],
            'description'        => $this->conso['description'],
            'id_categorie'       => $this->conso['categorie_id'],
            'chemin_image'       => $this->cheminImage,
            'id_unite'           => $this->conso['unite_id'],
            'fournisseur'        => $this->conso['fournisseur_id'],
            'prix_unite'         => $this->conso['prix'],
            'format_brute_vente' => $this->conso['format'],
        ];

        if ($this->consoId) {
            Consommables::whereKey($this->consoId)->update($donnees);
        } else {
            Consommables::create($donnees);
        }

        $this->dispatch('conso-enregistre');
        $this->dispatch('fermer-ajout');
    }

    public function reinitialiser(){
        $this->consoId = null;
        $this->titreModal = 'Nouveau consommable';
        $this->boutonModal = 'Ajouter le consommable';
        $this->cheminImage = null;
        $this->cheminImageBase = null;
        $this->conso = [
            'nom'            => '',
            'description'    => '',
            'categorie_id'   => null,
            'unite_id'       => null,
            'fournisseur_id' => null,
            'prix'           => null,
            'format'         => '',
        ];
        $this->resetErrorBag();
    }

    public function render(){
        return view('livewire.admin.conso-modal');
    }
}