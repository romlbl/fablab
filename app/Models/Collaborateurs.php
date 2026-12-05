<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Jobs;
use App\Models\Projets;
use App\Models\Type_collab;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Builder;

class Collaborateurs extends Model
{

    public const STATUTS = [
        'archive' => 'Archivé', 
        'visible'    => 'Visible',
    ];

    protected $table = 'collaborateurs';

    protected $fillable = [
        'nom',
        'id_type',
        'mdp_hash',
        'date_creation',
        'date_archive',
    ];

    protected $hidden = [
        'mdp_hash',
    ];

    //relations table
    public function jobs(): HasMany
    {
        return $this->hasMany(Jobs::class, 'id_operateur');
    }

    public function typeContrat(): BelongsTo
    {
        return $this->belongsTo(Type_collab::class, 'id_type');
    }

    public function projets(): BelongsToMany
    {
        return $this->belongsToMany(
            Projets::class,
            'jobs',
            'id_operateur',
            'id_projet'
        )
            ->wherePivotNotNull('id_projet')
            ->withCount([
                'jobs as nb_jobs_operateur' => function ($query) {
                    $query->where('jobs.id_operateur', $this->id);
                },
            ])
            ->groupBy('projets.id')
            ->orderByDesc('nb_jobs_operateur');
    }

    protected function casts(): array
    {
        return [
            'date_creation' => 'datetime', 
            'date_archive'  => 'datetime',
        ];
    }
    //fonction utile

    public function heuresProjet(int $projetId): float
    {
        $jobs = $this->jobs()
            ->where('id_projet', $projetId)
            ->whereNull('id_machine')
            ->get(['id', 'duree', 'debut', 'fin']);

        $totalMinutes = $jobs->sum(function ($job) {
            if (! is_null($job->duree)) {
                return (float) $job->duree;
            }

            if ($job->debut && $job->fin) {
                return max(0, \Carbon\Carbon::parse($job->debut)->diffInMinutes(\Carbon\Carbon::parse($job->fin)));
            }

            return 0;
        });

        return round($totalMinutes / 60, 2);
    }

    public function estArchive(): bool
    {
        return ! is_null($this->date_archive);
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
            ->when($types !== [], fn (Builder $q) => $q->whereIn('id_type', $types))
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