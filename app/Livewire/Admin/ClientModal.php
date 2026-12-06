<?php

namespace App\Livewire\Admin;

use App\Models\Clients;
use App\Models\Types_client as TypeClient;
use Illuminate\Support\Str;
use Livewire\Attributes\On;
use Illuminate\Validation\Rule;
use Livewire\Component;

class ClientModal extends Component
{
    public string $titreModal = 'Nouveau client';
    public string $boutonModal = 'Ajouter';
    public ?int $clientId = null;

    public array $suggestions = [
        'types' => [],
    ];

    public array $client = [
        'nom'            => '',
        'type_client_id' => null,
        'code_acces'     => '',
    ];

    public function mount() {
        $this->chargerSuggestions();
        $this->reinitialiser();
    }

    private function chargerSuggestions(){
        $this->suggestions = [
            'types' => TypeClient::orderBy('nom')->pluck('nom', 'id')->toArray(),
        ];
    }

    public function reinitialiser(){
        $this->resetValidation();
        $this->clientId = null;
        $this->titreModal = 'Nouveau client';
        $this->boutonModal = 'Ajouter';
        $this->client = [
            'nom'            => '',
            'type_client_id' => null,
            'code_acces'     => $this->genererCodeUnique(),
        ];
    }

    public function genererCodeUnique(){
        do {
            $code = Str::upper(Str::random(8));
            $hash = Clients::hashCode($code);
        } while (
            Clients::where('code_acces_hash', $hash)
                ->when($this->clientId, fn ($q) => $q->where('id', '!=', $this->clientId))
                ->exists()
        );

        return $code;
    }

    #[On('ouvrir-ajout-client')]
    public function ouvrirCreation(){
        $this->reinitialiser();
        $this->chargerSuggestions();
        $this->dispatch('client-charge');
    }

    #[On('ouvrir-modif-client')]
    public function ouvrirModification($id) {
        $this->resetValidation();
        $this->chargerSuggestions();

        $modele = Clients::findOrFail($id);

        $this->clientId = $modele->id;
        $this->titreModal = 'Modifier le client';
        $this->boutonModal = 'Enregistrer';
        $this->client = [
            'nom'            => $modele->nom,
            'type_client_id' => $modele->id_type_client,
            'code_acces'     => $modele->code_acces_chiffre ?? $this->genererCodeUnique(),
        ];

        $this->dispatch('client-charge');
    }

    #[On('option-rapide-ajoutee')]
    public function onOptionRapideAjoutee($champ, $id, $nom){
        $this->chargerSuggestions();

        if ($champ === 'type') {
            $this->client['type_client_id'] = $id;
            $this->dispatch('option-rapide-selectionnee', champ: $champ, id: $id, nom: $nom);
        }
    }

    #[On('modifier-client')]
    public function modifierClient($idClient){
        $client = Clients::find($idClient);

        if (! $client) {
            return;
        }

        $this->clientId = $client->id;
        $this->titreModal = 'Modifier le client';
        $this->boutonModal = 'Enregistrer';
        $this->client = [
            'nom'            => $client->nom ?? '',
            'type_client_id' => $client->id_type_client ?? null,
            'code_acces'     => $client->code_acces_chiffre ?? $this->genererCodeUnique(),
        ];

        $this->chargerSuggestions();
        $this->resetErrorBag();

        $this->dispatch('client-charge');
    }

    public function enregistrerClient(){
        $this->validate([
            'client.nom'            => ['required', 'string', 'max:255'],
            'client.type_client_id' => ['required', 'integer', Rule::exists('types_clients', 'id')],
            'client.code_acces'     => ['nullable', 'string', 'min:2', 'max:64'],
        ], [
            'client.nom.required'            => 'Veuillez saisir un nom de client.',
            'client.type_client_id.required' => 'Veuillez choisir un type de client.',
            'client.type_client_id.exists'   => 'Le type de client sélectionné est invalide.',
            'client.code_acces.min'          => 'Le code de connexion doit contenir au moins 2 caractères.',
        ]);

        $codeClair = trim((string) ($this->client['code_acces'] ?? ''));
        if ($codeClair === '') {
            $codeClair = $this->genererCodeUnique();
        }

        $hash = Clients::hashCode($codeClair);
        $doublon = Clients::where('code_acces_hash', $hash)
            ->when($this->clientId, fn ($q) => $q->where('id', '!=', $this->clientId))
            ->exists();

        if ($doublon) {
            $this->addError('client.code_acces', 'Ce code de connexion est déjà utilisé.');
            return;
        }

        $modele = $this->clientId ? Clients::findOrFail($this->clientId) : new Clients();

        $modele->nom = trim($this->client['nom']);
        $modele->id_type_client = $this->client['type_client_id'];

        if (! $this->clientId) {
            $modele->date_creation = now();
        }

        $modele->definirCode($codeClair);
        $modele->save();

        $this->reinitialiser();
        $this->dispatch('client-enregistre');
        $this->dispatch('fermer-ajout');
    }

    public function render()
    {
        return view('livewire.admin.client-modal');
    }
}