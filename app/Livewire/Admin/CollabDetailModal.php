<?php

namespace App\Livewire\Admin;

use App\Models\Collaborateurs;
use App\Models\Jobs;
use Carbon\Carbon;
use Livewire\Attributes\On;
use Livewire\Component;

class CollabDetailModal extends Component
{
    public bool $ouverte = false;
    public ?Collaborateurs $collab = null;
    public string $selecteurConception = 'semaine';
    public string $onglet = 'jobs';
    public array $filtres = [
        'operateurs' => [],
        'dateDebut'  => null,
        'dateFin'    => null,
    ];

    protected array $couleursDispo = [
        '#E1AE17', '#132340', '#5BADCB', '#F2C94C', '#F2994A', '#6FCF97', '#27AE60',
        '#219653', '#56CCF2', '#2D9CDB', '#BB6BD9', '#9B51E0', '#EB5757', '#FF0000',
    ];

    #[On('details-collab')]
    public function ouvrir($idCollab): void
    {
        $collab = Collaborateurs::with(['typeContrat', 'projets'])->find($idCollab);

        if (! $collab) {
            return;
        }

        $this->collab = $collab;
        $this->selecteurConception = 'semaine';
        $this->onglet = 'jobs';
        $this->synchroniserFiltresPeriode();
        $this->ouverte = true;
    }

    public function updatedSelecteurConception(): void
    {
        $this->synchroniserFiltresPeriode();
    }

    #[On('fermer-details')]
    public function fermer(): void
    {
        $this->ouverte = false;
        $this->collab = null;
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private function bornesPeriode(?string $periode = null): array
    {
        $cle = $periode ?? $this->selecteurConception;

        $debut = match ($cle) {
            'semaine' => now()->startOfWeek(),
            'mois'    => now()->startOfMonth(),
            'annee'   => now()->startOfYear(),
            default   => now()->startOfWeek(),
        };

        return [$debut, now()];
    }

    private function synchroniserFiltresPeriode(): void
    {
        [$debut, $fin] = $this->bornesPeriode($this->selecteurConception);

        $this->filtres['operateurs'] = $this->collab ? [$this->collab->id] : [];
        $this->filtres['dateDebut'] = $debut->toDateString();
        $this->filtres['dateFin'] = $fin->toDateString();
    }

    private function statsConception(): array
    {
        if (! $this->collab) {
            return [
                'segments' => [],
                'total'    => 0,
            ];
        }

        $jobs = Jobs::query()
            ->whereNull('id_machine')
            ->where('id_operateur', $this->collab->id)
            ->get();

        return $this->segments($jobs, $this->selecteurConception);
    }

    private function statsProjets(): array
    {
        if (! $this->collab) {
            return [];
        }

        return $this->collab->projets
            ->map(fn ($projet) => [
                'nom'    => $projet->nom,
                'valeur' => $this->collab->heuresProjet((int) $projet->id),
            ])
            ->sortByDesc('valeur')
            ->take(5)
            ->values()
            ->all();
    }

    private function segments($jobs, $periode): array
    {
        $segments = [];
        [$debut, $fin] = $this->bornesPeriode($periode);

        $jobsFiltres = $jobs->filter(fn ($job) =>
            $job->debut !== null &&
            $job->fin !== null &&
            $job->debut > $debut &&
            $job->fin < $fin &&
            $job->id_machine === null
        );

        $groupes = $jobsFiltres->groupBy(fn ($job) => $job->categorie?->nom ?? 'Sans catégorie');

        foreach ($groupes as $categorie => $groupe) {
            $minutes = $groupe->sum(fn ($job) => $job->dureeMinutes());

            if ($minutes > 0) {
                $label = (string) $categorie;

                $segments[] = [
                    'label' => $label,
                    'value' => $minutes,
                    'color' => $this->couleurPourSegment($segments, $label),
                ];
            }
        }

        return [
            'segments' => $segments,
            'total'    => array_sum(array_column($segments, 'value')),
        ];
    }

    private function couleurPourSegment($segments, $label): string
    {
        $utilisees = array_column($segments, 'color');
        $prefere = $this->couleursDispo[abs(crc32($label)) % count($this->couleursDispo)];

        if (! in_array($prefere, $utilisees, true)) {
            return $prefere;
        }

        foreach ($this->couleursDispo as $couleur) {
            if (! in_array($couleur, $utilisees, true)) {
                return $couleur;
            }
        }

        return $this->couleursDispo[0];
    }

    public function render()
    {
        return view('livewire.admin.collab-detail-modal', [
            'statsConception' => $this->statsConception(),
            'statsProjets'    => $this->statsProjets(),
        ]);
    }
}