<?php

namespace App\Livewire\Commun;


use App\Enums\TypeCategorie;
use App\Models\Categories;
use App\Models\Clients;
use App\Models\Collaborateurs;
use App\Models\Consommables;
use App\Models\Jobs;
use App\Models\Jobs_consommables;
use App\Models\Machines;
use App\Models\Projets;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\On;
use Livewire\Component;


class JobModal extends Component
{

    public string $role = '';
    public ?int $idUser = null;
    public ?int $idJobModif = null;
    public string $titreModal = 'Ajouter un job';
    public string $boutonModal = 'Créer le job';
    public bool $enModification = false;
    public array $suggestions = [];
    public array $valeursDefaut = [];
    public array $job = [
        'description'   => '',
        'machine_id'    => null,
        'projet_id'     => null,
        'client_id'     => null,
        'operateur_id'  => null,
        'categorie_id'  => null,
        'date_debut'    => '',
        'duree_heures'  => '',
        'duree_minutes' => '',
        'date_fin'      => '', 
        'consommables'  => [],
    ];

    public function mount($prerempli = []){
        $this->role = session('auth_role');
        $this->idUser = session('auth_user_id');
        $this->valeursDefaut = $prerempli;
        $this->initialiser();
    }

    private function initialiser(){
        $this->reset('job');
        $this->job['date_debut'] = now()->format('Y-m-d\TH:i');

        $this->suggestions = [
            'machines'   => Machines::pluck('nom', 'id')->toArray(),
            'categories' => Categories::deType(TypeCategorie::Humain)->pluck('nom', 'id')->toArray(),
        ];

        if ($this->role === 'admin') {
            $this->suggestions['operateurs'] = Collaborateurs::pluck('nom', 'id')->toArray();
            $this->suggestions['clients'] = Clients::pluck('nom', 'id')->toArray();
        }

        $clesAutorisees = array_intersect_key($this->valeursDefaut, $this->job);
        foreach ($clesAutorisees as $cle => $valeur) {
            if ($valeur !== null) {
                $this->job[$cle] = $valeur;
            }
        }

        $idClientFiltre = $this->role === 'client' ? $this->idUser : null;

        if (! empty($this->job['projet_id'])) {
            $projet = Projets::with('client:id,nom')->findOrFail( $this->job['projet_id']);

            if ($this->role === 'client' && $projet->id_client !== $this->idUser) {
                abort(403);
            }

            $this->job['projet_id'] = $projet->id;
            $this->job['client_id'] = $this->job['client_id'] ?? $projet->id_client;
            $idClientFiltre = $this->job['client_id'];
        } elseif ($this->role === 'admin' && ! empty($this->job['client_id'])) {
            $idClientFiltre = $this->job['client_id'];
        }

        $this->chargerSuggestionsProjets($idClientFiltre);

        $idCategorieConsommables = null;
        if (! empty($this->job['machine_id'])) {
            $machine = Machines::findOrFail($this->job['machine_id']);
            $this->job['machine_id'] = $machine->id;
            $this->job['categorie_id'] = null;
            $idCategorieConsommables = $machine->id_categorie;
        }

        $this->chargerSuggestionsConsommables($idCategorieConsommables);

        $this->calculerDateFin();
    }


    private function calculerDateFin(){
        $minutes = ($this->job['duree_heures'] ?: 0) * 60 + ($this->job['duree_minutes'] ?: 0);
        if ($minutes > 0 && ! empty($this->job['date_debut'])) {
            $this->job['date_fin'] = Carbon::parse($this->job['date_debut'])
                ->addMinutes($minutes)
                ->format('Y-m-d\TH:i');
        }
    }

    public function machineChoisie($id) {
        $machine = Machines::with('categorie:id,nom')->findOrFail($id);
        $this->job['machine_id'] = $machine->id;
        $this->job['categorie_id'] = null;

        $this->chargerSuggestionsConsommables($machine->id_categorie);

        return $machine->categorie ? ['id' => $machine->categorie->id, 'nom' => $machine->categorie->nom]  : null;
    }

    public function clientChoisi($id) {
        abort_unless($this->role === 'admin', 403);

        $client = Clients::findOrFail($id);
        $this->job['client_id'] = $client->id;
        $this->chargerSuggestionsProjets($client->id);

        $projetId = $this->job['projet_id'];
        if ($projetId !== null && ! Projets::whereKey($projetId)->where('id_client', $client->id)->exists()) {
            $this->job['projet_id'] = null;
        }

        return $this->job['projet_id'] !== null;
    }

    public function projetChoisi($id){
        $projet = Projets::with('client:id,nom')->findOrFail($id);

        if ($this->role === 'client' && $projet->id_client !== $this->idUser) {
            abort(403);
        }

        $client = $projet->client;
        $this->job['projet_id'] = $projet->id;
        $this->job['client_id'] = $client?->id;
        $this->chargerSuggestionsProjets($client?->id);

        return $client ? ['id' => $client->id, 'nom' => $client->nom] : null;
    }

    private function chargerSuggestionsProjets($idClient = null) {
        $this->suggestions['projets'] = Projets::query()
            ->when($idClient !== null, fn ($query) => $query->where('id_client', $idClient))
            ->whereNull('date_archive')
            ->pluck('nom', 'id')
            ->toArray();
    }

    private function chargerSuggestionsConsommables( $idCategorie = null){
        $this->suggestions['consommables'] = Consommables::query()
            ->with('uniteObjet')
            ->when($idCategorie !== null, fn ($query) => $query->where('id_categorie', $idCategorie))
            ->get()
            ->map(fn (Consommables $consommable) => [
                'id'    => $consommable->id,
                'nom'   => $consommable->nom,
                'unite' => $consommable->uniteObjet?->unite,
            ])
            ->toArray();
    }

    #[On('modifier-job')]
    public function modifierJob( $idJob) {
        abort_unless($this->role === 'admin', 403);
        $this->enModification = true;
        $job = Jobs::with('jobConsommables.consommable.uniteObjet')->findOrFail($idJob);
        $minutes = $job->duree;

        $this->idJobModif = $job->id;
        $this->titreModal = 'Modifier un job';
        $this->boutonModal = 'Lancer';

        $this->job = [
            'description'   => $job->description ?? '', 
            'machine_id'    => $job->id_machine,
            'projet_id'     => $job->id_projet,
            'client_id'     => $job->id_client,
            'operateur_id'  => $job->id_operateur ? $job->id_operateur : $this->idUser  ,
            'categorie_id'  => $job->id_machine ? null : $job->id_categorie,
            'date_debut'    => now()->format('Y-m-d\TH:i'),
            'duree_heures'  => intdiv($minutes, 60),
            'duree_minutes' => $minutes % 60,
            'date_fin'      => now()->addMinutes($minutes)->format('Y-m-d\TH:i'),
            'consommables'  => $job->jobConsommables->map(fn ($ligne) => [
                'id'       => $ligne->id_consommable,
                'nom'      => $ligne->consommable->nom,
                'quantite' => $ligne->quantite,
                'unite'    => $ligne->consommable->uniteObjet?->unite,
            ])->all(),
        ];

        $this->chargerSuggestionsProjets($job->id_client);
        $this->chargerSuggestionsConsommables($job->machine?->id_categorie);

        // dit au front de réafficher les noms dans les champs
        $this->dispatch('job-charge');
    }

    #[On('fermer-ajout')]
    public function resetModal(){
        $this->reset(['titreModal', 'boutonModal', 'idJobModif']);
        $this->resetErrorBag();
        $this->initialiser();
    }

    public function creer($mode = "en cours"){
        $estAdmin = $this->role === 'admin';
        abort_if($this->idJobModif && ! $estAdmin, 403);

        $this->validate([
            'job.description'             => ['nullable', 'string', 'max:500'],
            'job.machine_id'              => ['nullable', Rule::exists('machines', 'id')],
            'job.categorie_id'            => ['nullable', Rule::exists('categories', 'id')->where('type', TypeCategorie::Humain->value)],
            'job.projet_id'               => ['nullable', Rule::exists('projets', 'id')],
            'job.client_id'               => ['nullable', Rule::exists('clients', 'id')],
            'job.operateur_id'            => [$estAdmin ? 'required' : 'nullable', Rule::exists('collaborateurs', 'id')],
            'job.date_debut'              => ['required', 'date'],
            'job.duree_heures'            => ['nullable', 'integer', 'min:0'],
            'job.duree_minutes'           => ['nullable', 'integer', 'min:0', 'max:59'],
            'job.date_fin'                => ['nullable', 'date'],
            'job.consommables.*.id'       => ['required', Rule::exists('consommables', 'id')],
            'job.consommables.*.quantite' => ['required', 'numeric', 'gt:0'],
        ],[
            'job.machine_id.exists' => 'La machine sélectionnée n\'existe pas.',
            'job.categorie_id.exists' => 'La catégorie sélectionnée n\'existe pas.',
            'job.projet_id.exists' => 'Le projet sélectionné n\'existe pas.',
            'job.client_id.exists' => 'Le client sélectionné n\'existe pas.',
            'job.operateur_id.exists' => 'L\'opérateur sélectionné n\'existe pas.',
            'job.consommables.*.id.exists' => 'Le consommable sélectionné n\'existe pas.',
            'job.consommables.*.quantite.gt' => 'La quantité doit être supérieure à 0.',
        ]);

        // catégorie d'un job machine = celle de la machine 
        $machine = $this->job['machine_id'] ? Machines::findOrFail($this->job['machine_id']) : null;
        $idCategorie = $machine?->id_categorie ?? $this->job['categorie_id'];

        if (! $idCategorie) {
            $this->addError('job.categorie_id', 'Choisissez une machine ou une catégorie.');
            return false;
        }

        // un client ne peut agir que sur lui-même
        $clientId = $estAdmin ? $this->job['client_id'] : $this->idUser;
        $operateurId = $estAdmin ? $this->job['operateur_id'] : null;

        $debut = !$estAdmin || ($mode === 'en cours' && $machine)? now(): Carbon::parse($this->job['date_debut']);

        $projetId = $this->job['projet_id'];
        if ($projetId && ! $estAdmin) {
            abort_unless(Projets::whereKey($projetId)->where('id_client', $this->idUser)->exists(), 403);
        }

        $minutes = ((int) ($this->job['duree_heures'] ?: 0) * 60) + (int) ($this->job['duree_minutes'] ?: 0);
        if ($minutes > 0 && $machine) {
            $fin = $debut->copy()->addMinutes($minutes);
        } elseif ($estAdmin && $this->job['date_fin']) {
            $fin = Carbon::parse($this->job['date_fin']);
        } else {
            $this->addError('job.duree_heures', 'La durée est obligatoire.');
            return false;
        }

        if ($fin->lte($debut)) {
            $this->addError('job.date_fin', 'La fin doit être après le début.');
            return false;
        }

        $statut = match (true) {
            ! $estAdmin => 'en attente',
            $fin->isPast() => 'terminé',
            $debut->isPast() && $mode === "en cours" => 'en cours',
            $mode === "valide" => 'validé',
        }; 

        $donnees = [
            'id_categorie' => $idCategorie,
            'id_operateur' => $operateurId,
            'id_client'    => $clientId,
            'statut'       => $statut,
            'id_projet'    => $projetId,
            'description'  => $this->job['description'],
            'id_machine'   => $this->job['machine_id'],
            'debut'        => $estAdmin ? $debut : null,
            'duree'        => $minutes,
            'fin'          => $estAdmin ? $fin : null,
        ];

        $jobCree = DB::transaction(function () use ($donnees, $statut) {
            if ($this->idJobModif) {
                $nouveau = Jobs::findOrFail($this->idJobModif);
                $nouveau->update($donnees);
                $nouveau->jobConsommables()->delete();
            } else {
                $nouveau = Jobs::create($donnees);
            }

            foreach ($this->job['consommables'] as $ligne) {
                $prix = Consommables::findOrFail($ligne['id'])->prix_unite;
                Jobs_consommables::create([
                    'id_job'         => $nouveau->id,
                    'id_consommable' => $ligne['id'],
                    'quantite'       => $ligne['quantite'],
                    'cout_tot'       => $ligne['quantite'] * $prix,
                ]);
            }

            return $nouveau;
        });

        $this->resetModal();
        $this->dispatch('job-ajoute', jobId: $jobCree->id);
        $this->dispatch('fermer-ajout');

        return true;
    }

    public function render()
    {
        return view('livewire.commun.job-modal');
    }
}