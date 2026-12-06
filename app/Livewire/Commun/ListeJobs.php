<?php

namespace App\Livewire\Commun;

use App\Models\Jobs;
use Livewire\Attributes\On;
use Livewire\Attributes\Reactive;
use Livewire\Component;

class ListeJobs extends Component
{
    #[Reactive]
    public array $filtres = [];
    #[Reactive]
    public ?string $recherche = '';
    public string $ChampTri = 'id';
    public string $valeurTri = 'desc';
    public int $dernierJobId = 0;

    public function mount() {
        $this->dernierJobId = (int) Jobs::max('id');
    }

    private function colonnesVisibles()
    {
        return match (session('auth_role')) {
            'client' => ['description', 'projet', 'machine', 'debut', 'fin', 'consommables', 'catégorie', 'statut'],
            'admin'  => ['description', 'projet', 'machine', 'debut', 'fin', 'consommables', 'catégorie', 'statut', 'client', 'prix', 'operateur', 'action'],
            default  => [],
        };
    }

    #[On('job-ajoute')]
    public function rafraichir()  {
        $this->dernierJobId = Jobs::max('id');
    }

    public function verifierNouveauxJobs() {
        $idMaxActuel = Jobs::max('id');

        if ($idMaxActuel > $this->dernierJobId) {
            $this->dernierJobId = $idMaxActuel;
        }
    }

    public function tri($champ)
    {
        if (! in_array($champ, ['id', 'debut', 'fin'], true)) {
            return;
        }

        $this->valeurTri = ($this->ChampTri === $champ && $this->valeurTri === 'desc') ? 'asc' : 'desc';
        $this->ChampTri = $champ;
    }

    // admin seulement
    public function stopJob($idJob)
    {
        abort_unless(session('auth_role') === 'admin', 403);

        Jobs::where('id', $idJob)
            ->where('statut', 'en cours')
            ->update(['statut' => 'arrêté', 'fin' => now()]);
    }

    public function marquerJobTermine($jobId)
    {
        Jobs::where('id', $jobId)
            ->visiblePar(session('auth_role'), session('auth_user_id'))
            ->where('statut', 'en cours')
            ->where('fin', '<=', now())
            ->update(['statut' => 'terminé']);
    }

    public function render()
    {
        $jobs = Jobs::avecDetails()
            ->visiblePar(session('auth_role'), session('auth_user_id'))
            ->filtrer($this->filtres)
            ->rechercher($this->recherche ?? '', session('auth_role') === 'admin')
            ->orderBy($this->ChampTri, $this->valeurTri)
            ->get();

        return view('livewire.commun.liste-jobs', [
            'jobs'    => $jobs,
            'visible' => $this->colonnesVisibles(),
        ]);
    }
}