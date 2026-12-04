<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Types_Client;
use App\Models\Projets;
use App\Models\Jobs;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Clients extends Model
{

    protected $table = 'clients';

    protected $fillable = [
        'nom',
        'id_type_client',
        'code_acces_hash',
        'code_acces_chiffre',
        'date_creation',
        'date_archive',
    ];

    protected $hidden = [
        'code_acces_hash',
        'code_acces_chiffre',
    ];

    //relations entre tables
    public function typeClient(): BelongsTo
    {
        return $this->belongsTo(Types_client::class, 'id_type_client');
    }

    public function projets(): HasMany
    {
        return $this->hasMany(Projets::class, 'id_client');
    }

    public function jobs(): HasMany
    {
        return $this->hasMany(Jobs::class, 'id_client');
    }

    protected function casts() {
        return [
            'date_creation' => 'datetime',
            'date_archive'  => 'datetime',
            'code_acces_chiffre' => 'encrypted',
        ];
    }

    public static function hashCode($code){
        return hash_hmac('sha256', $code, config('app.key'));
    }

    public function definirCode($code){
        $this->code_acces_hash = self::hashCode($code);
        $this->code_acces_chiffre = $code;
    }

    public function estArchive() {
        return ! is_null($this->date_archive);
    }
}
