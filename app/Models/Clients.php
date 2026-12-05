<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use App\Models\Types_Client;
use App\Models\Projets;
use App\Models\Jobs;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Clients extends Model
{

    public const STATUTS = [
        'archive' => 'Archivé', 
        'visible'    => 'Visible',
    ];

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

    //fonctions utilent

    public function definirCode($code){
        $this->code_acces_hash = self::hashCode($code);
        $this->code_acces_chiffre = $code;
    }

    public function estArchive() {
        return ! is_null($this->date_archive);
    }

    public function depensesTotal() {
        $tot = 0;
        foreach($this->projets as $projet){
            $tot += $projet->valorisation();
        }

        return $tot;
    }

    //scopes
    public function scopeAvecDetails($query){
        return $query->with(['jobs']);
    }

    public function scopeFiltrer($query, $filtres){
        $types = $filtres['type'] ?? [];
        $visible = $filtres['visible'] ?? [];
        $dateDebut = $filtres['dateDebut'] ?? null;
        $dateFin = $filtres['dateFin'] ?? null;

        $inclutVisible = in_array('visible', $visible, true);
        $inclutArchive = in_array('archive', $visible, true);

        return $query
            ->when($types !== [], fn (Builder $q) => $q->whereIn('id_type_client', $types))
            ->when($inclutVisible && !$inclutArchive, fn (Builder $q) => $q->whereNull('date_archive'))
            ->when($inclutArchive && !$inclutVisible, fn (Builder $q) => $q->whereNotNull('date_archive'))
            ->when($dateDebut, fn (Builder $q) => $q->whereDate('date_creation', '>=', $dateDebut))
            ->when($dateFin, fn (Builder $q) => $q->whereDate('date_creation', '<=', $dateFin));
    }

    public function scopeRechercher( $query,$recherche) {
        $terme = trim((string) $recherche);

        if ($terme === '') {
            return $query;
        }

        return $query->where(function (Builder $q) use ($terme) {
            $q->where('nom', 'like', "%{$terme}%");
        });
    }
}
