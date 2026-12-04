<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\Attributes\On;
use App\Models\Machines;
use App\Models\Jobs;

class MachineDetailModal extends Component
{
    public ?Machines $machine = null;
    public string $onglet = 'jobs';
    public string $periodeHeures = 'mois';
    public bool $ouverte = false;
    public int $heuresCalcul = 0;
    public array $dataConsommables = [];
    public array $filtres = [
        'machines'  => [],
        'dateDebut' => null,
        'dateFin'   => null,
    ];

    public array $periode = [
        'dateDebut' => null,
        'dateFin'   => null,
    ];

    public function mount(): void
    {
        $debut = now()->subDays(7)->toDateString();
        $fin = now()->toDateString();

        $this->periode = [
            'dateDebut' => $debut,
            'dateFin'   => $fin,
        ];

        if ($this->machine) {
            $this->calculerHeures();
        }
    }
    #[On('details-machine')]
    public function detailsMachine($idMachine){
        $machine = Machines::with('categorie')->find($idMachine);

        if (! $machine) {
            return;
        }

        $this->machine = $machine;

        $this->filtres['machines'] = [$this->machine->id];
        $this->filtres['dateDebut'] = now()->subDays(7)->toDateString();
        $this->filtres['dateFin'] = now()->toDateString();
        
        $this->onglet = 'jobs';
        $this->periodeHeures = 'month';
        $this->ouverte = true;
    }

    public function choisirOnglet($onglet) {
        if (in_array($onglet, ['jobs', 'consommables'], true)) {
            $this->onglet = $onglet;
        }
    }

    public function updatedPeriode()  {
        $this->calculerHeures();
    }

    public function calculerHeures(){ 
        if (! $this->machine) {
            $this->heuresCalcul = 0;
            return;
        }

        $this->heuresCalcul = $this->machine->heuresPeriode(
            $this->periode['dateDebut'] ?? null,
            $this->periode['dateFin'] ?? null
        );

        $this->dataConsommables = $this->machine->consommablesPeriode(
            $this->periode['dateDebut'] ?? null,
            $this->periode['dateFin'] ?? null
        );

        $this->filtres['dateDebut'] = $this->periode['dateDebut'];
        $this->filtres['dateFin'] = $this->periode['dateFin'];
    }


    public function fermer() {
        $this->ouverte = false;
    }

    public function render()
    {
        return view('livewire.admin.machine-detail-modal');
    }
}