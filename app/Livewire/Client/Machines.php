<?php

namespace App\Livewire\Client;

use App\Models\Categories;
use App\Models\Machines as MachinesModel;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Component;

class Machines extends Component
{
    public string $search = '';
    public array $filtreCategories = [];
    public array $choixCate = [];

    public function mount(){
        $this->choixCate = Categories::query()
            ->where('type', 'machine')
            ->pluck('nom', 'id')
            ->toArray();
    }

    #[Computed]
    public function resultats()
    {
        $categoriesIds = array_values(array_map('intval', array_filter($this->filtreCategories)));
        $this->machines = MachinesModel::avecDetails()
            ->filtrer(['categories' => $categoriesIds])
            ->rechercher($this->search)
            ->whereNull('date_archive')
            ->orderBy('nom')
            ->get();

        return $this->machines;
    }


    public function render()
    {
        return view('livewire.client.machines');
    }
}