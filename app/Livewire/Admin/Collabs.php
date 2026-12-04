<?php

namespace App\Livewire\Admin;

use Livewire\Component;

use Livewire\Attributes\Computed; 
use Livewire\Attributes\On;
use App\Models\Collaborateurs;


class Collabs extends Component
{

    public ?Collaborateurs $admin = null;
    public string $search = '';
    public $collaborateurs;
    public array $filtres = [
        'type'   => []
    ];

    public function render()
    {
        return view('livewire.admin.collabs');
    }
}
 