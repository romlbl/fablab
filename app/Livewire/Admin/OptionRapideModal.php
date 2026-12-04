<?php

namespace App\Livewire\Admin;

use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\On;
use Livewire\Component;

class OptionRapideModal extends Component
{
    public bool $ouverte = false;
    public string $type = 'categorie_machine';
    public string $nom = '';
    public string $titre = 'Nouvelle option';
    public string $labelChamp = 'Nom';
    public bool $afficherTypeMachine = false;
    public bool $typeMachine = true;

    public function mount($type = null){
        if ($type && config("options_rapides.{$type}")) {
            $this->appliquerConfig($type);
        }
    }

    #[On('ouvrir-option-rapide')]
    #[On('ouvrir-option-rapide-categorie')]
    public function ouvrir($suggestionNom = null, $type = null) {
        $typeCible = $type && config("options_rapides.{$type}")
            ? $type
            : $this->type;

        $this->appliquerConfig($typeCible);
        $this->resetValidation();
        $this->nom = trim((string) $suggestionNom);
        $this->typeMachine = true;
        $this->ouverte = true;
    }

    public function fermer() {
        $this->ouverte = false;
        $this->reset(['nom']);
        $this->resetValidation();
    }

    public function enregistrer() {
        $cfg = $this->configActuelle();
        $min = (int) ($cfg['min_longueur'] ?? 2);

        $this->validate([
            'nom' => ['required', 'string', "min:{$min}", 'max:120'],
        ], [
            'nom.required' => $cfg['requis_message'] ?? 'Veuillez saisir une valeur.',
            'nom.min' => $cfg['min_message'] ?? "La valeur doit contenir au moins {$min} caractères.",
        ]);

        $nomPropre = trim($this->nom);

        /** @var class-string<Model> $modelClass */
        $modelClass = $cfg['model'];
        $colonneNom = $cfg['colonne_nom'] ?? 'nom';

        $attributsRecherche = [
            $colonneNom => $nomPropre,
        ];

        $valeursCreation = $cfg['valeurs_creation'] ?? [];
        if (! empty($cfg['afficher_type_machine'])) {
            $valeursCreation['type'] = $this->typeMachine ? 'machine' : 'humain';
        }

        $enregistrement = $modelClass::firstOrCreate(
            $attributsRecherche,
            $valeursCreation
        );

        $libelle = (string) ($enregistrement->{$colonneNom} ?? $nomPropre);

        $this->dispatch(
            'option-rapide-ajoutee',
            type: $this->type,
            champ: $cfg['champ'],
            table: $cfg['table'] ?? null,
            id: $enregistrement->getKey(),
            nom: $libelle,
        );

        // Compatibilité rétroactive avec l'ancien événement catégorie
        if (($cfg['champ'] ?? null) === 'categorie') {
            $this->dispatch(
                'categorie-ajoutee',
                id: $enregistrement->getKey(),
                nom: $libelle,
                table: $cfg['table'] ?? null,
            );
        }

        $this->fermer();
    }

    private function appliquerConfig($type) {
        $cfg = config("options_rapides.{$type}") ?? config('options_rapides.categorie_machine');
        $this->type = $type;
        $this->titre = $cfg['titre'] ?? 'Nouvelle option';
        $this->labelChamp = $cfg['label'] ?? 'Nom';
        $this->afficherTypeMachine = (bool) ($cfg['afficher_type_machine'] ?? false);
    }

    private function configActuelle() {
        return config("options_rapides.{$this->type}") ?? config('options_rapides.categorie_machine');
    }

    public function render() {
        return view('livewire.admin.option-rapide-modal');
    }
}