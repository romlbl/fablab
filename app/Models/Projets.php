<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use App\Models\Clients;
use App\Models\Categories_projets;
use App\Models\Jobs;
use App\Models\Collaborateurs;
use App\Models\Machines;
use App\Models\Consommables; 

class Projets extends Model
{

    public const STATUTS = [
        'archive' => 'Archivé', 
        'visible'    => 'Visible',
    ];

    protected $fillable = [
        'nom',
        'description',
        'id_client',
        'id_categorie_projet',
        'date_creation',
        'date_archive',
        'chemin_image'
    ];

    //relations tables
    public function client(): BelongsTo
    {
        return $this->belongsTo(Clients::class, 'id_client');
    }

    public function categorieProjet(): BelongsTo
    {
        return $this->belongsTo(
            Categories_projets::class,
            'id_categorie_projet'
        );
    }

    public function jobs(): HasMany
    {
        return $this->hasMany(Jobs::class, 'id_projet');
    }

    public function machines(): BelongsToMany
    {
        return $this->belongsToMany(
            Machines::class,
            'jobs',
            'id_projet',
            'id_machine'
        )->distinct();
    }

    public function consommables(): BelongsToMany
    {
        return $this->belongsToMany(
            Consommables::class,
            'job_consommables',
            'id_projet',
            'id_consommable'
        )->distinct();
    }

    public function collaborateurs(): BelongsToMany
    {
        return $this->belongsToMany(
            Collaborateurs::class,
            'jobs',
            'id_projet',
            'id_operateur'
        )->distinct();
    }

    public function valorisation() {   
        $tot = 0;
        foreach ($this->jobs as $job) {
            $consommablesJob = $job->jobConsommables;
            foreach ($consommablesJob as $consommable) {
                $tot += $consommable->cout_tot;
            }
        }
        return $tot;
    }

    //scopes 

    public function scopeAvecDetails($query){
        return $query->with(['jobs.jobConsommables']);
    }

    public function scopeFiltrer($query, $filtres){
        $clients = $filtres['clients'] ?? [];
        $categories = $filtres['categories'] ?? [];
        $visible = $filtres['visible'] ?? [];
        $dateDebut = $filtres['dateDebut'] ?? null;
        $dateFin = $filtres['dateFin'] ?? null;

        $inclutVisible = in_array('visible', $visible, true);
        $inclutArchive = in_array('archive', $visible, true);

        return $query
            ->when($clients !== [], fn (Builder $q) => $q->whereIn('id_client', $clients))
            ->when($categories !== [], fn (Builder $q) => $q->whereIn('id_categorie_projet', $categories))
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
            $q->where('nom', 'like', "%{$terme}%")
                ->orWhere('description', 'like', "%{$terme}%");
        });
    }

    public static function filtrerValorisation($projets, $min = 0, $max = 0) {
        return $projets->filter(function ($projet) use ($min, $max) {
            $val = (float) $projet->valorisation();

            return $val >= $min && ($max <= 0 || $val <= $max);
        });
    }

}
