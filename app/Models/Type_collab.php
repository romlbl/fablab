<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Type_collab extends Model
{

    protected $fillable = [
        'nom',
    ];

    //relations table
    public function collabs(): HasMany
    {
        return $this->hasMany(Collaborateurs::class, 'id_type');
    }
}
