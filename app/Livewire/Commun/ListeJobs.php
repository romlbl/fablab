<?php

namespace App\Livewire\Commun;

use App\Models\Jobs;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Reactive;
use Livewire\Component;

class ListeJobs extends Component
{
    #[Reactive]
    public array $filtres = [];

    #[Reactive]
    public ?string $recherche = '';

    #[Locked]
    public string $ChampTri = 'debut';

    #[Locked]
    public string $valeurTri = 'desc';

    private function colonnesVisibles(): array
    {
        return match (session('auth_role')) {
            'client' => ['description', 'projet', 'machine', 'debut', 'fin', 'consommables', 'catégorie', 'statut'],
            'admin'  => ['description', 'projet', 'machine', 'debut', 'fin', 'consommables', 'catégorie', 'statut', 'client', 'prix', 'operateur', 'action'],
            default  => [],
        };
    }

    #[On('job-ajoute')]
    public function rafraichir()
    {
    }

    public function tri(string $champ): void
    {
        if (! in_array($champ, ['debut', 'fin'], true)) {
            return;
        }

        $this->valeurTri = ($this->ChampTri === $champ && $this->valeurTri === 'desc') ? 'asc' : 'desc';
        $this->ChampTri = $champ;
    }

    // admin seulement
    public function stopJob(int $idJob): void
    {
        abort_unless(session('auth_role') === 'admin', 403);

        Jobs::where('id', $idJob)
            ->where('statut', 'en cours')
            ->update(['statut' => 'arrêté', 'fin' => now()]);
    }

    public function marquerJobTermine(int $jobId): void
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