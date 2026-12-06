<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model; 
use Illuminate\Database\Eloquent\Relations\HasMany;

class Format extends Model
{
    protected $fillable = [
        'nom'
        ];

    public function consommables(): HasMany
    {
        return $this->hasMany(Consommables::class, 'id_format');
    }
}
