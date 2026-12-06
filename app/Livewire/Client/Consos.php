<?php

namespace App\Livewire\Client;

use App\Models\Categories;
use App\Models\Consommables;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Component;

class Consos extends Component
{

    public string $search = '';
    public array $filtreCategories = [];
    public array $choixCate = [];

    public function mount() {
        $this->choixCate = Categories::query()
            ->where('type', 'machine')
            ->pluck('nom', 'id')
            ->toArray();
    }
 
    #[Computed]
    public function resultats(){
        $categoriesIds = array_values(array_map('intval', array_filter($this->filtreCategories)));
        $this->consommables = Consommables::avecDetails()
            ->filtrer(['categories' => $categoriesIds])
            ->rechercher($this->search)
            ->orderBy('nom')
            ->get();

        return $this->consommables;
    }

    public function render()
    {
        return view('livewire.client.consos');
    }
}
 