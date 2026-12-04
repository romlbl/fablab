<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\Attributes\On;
use App\Models\Consommables;
use App\Models\Jobs;

class ConsoDetailModal extends Component
{

    public ?Consommables $conso = null;
    public string $onglet = 'jobs';
    public string $periodeHeures = 'mois';
    public bool $ouverte = false;
    public int $qtyTot = 0;
    public array $filtres = [
        'consommables'  => [],
        'dateDebut' => null,
        'dateFin'   => null,
    ];

    public array $periode = [
        'dateDebut' => null,
        'dateFin'   => null,
    ];

    public function mount(){
        $debut = now()->subDays(7)->toDateString();
        $fin = now()->toDateString();

        $this->periode = [
            'dateDebut' => $debut,
            'dateFin'   => $fin,
        ];

        if ($this->conso) {
            $this->calculerDonnees();
        }
    }

    #[On('details-conso')]
    public function detailsConso($idConso){
        $conso = Consommables::with('categorie')->find($idConso);

        if (! $conso) {
            return;
        }

        $this->conso = $conso;

        $this->filtres['consommables'] = [$this->conso->id];
        $this->filtres['dateDebut'] = now()->subDays(7)->toDateString();
        $this->filtres['dateFin'] = now()->toDateString();
        
        $this->periodeHeures = 'month';
        $this->ouverte = true;
    }

    public function updatedPeriode()  {
        $this->calculerDonnees();
    }

    public function calculerDonnees(){ 
        if (! $this->conso) { 
            $this->qtyTot = 0;
            return;
        }

        $this->qtyTot = $this->conso->QuantiteTotal(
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
        return view('livewire.admin.conso-detail-modal');
    }
}
 