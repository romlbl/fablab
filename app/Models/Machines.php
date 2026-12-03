<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Categories;
use App\Models\Jobs;

class Machines extends Model
{

    public const STATUTS = [ 
        'archive' => 'Archivé', 
        'visible'    => 'Visible',
    ];

    protected $fillable = [
        'nom',
        'description',
        'id_categorie',
        'date_creation',
        'date_archive',
        'chemin_image'
    ];

    //relation tables
    public function categorie(): BelongsTo
    {
        return $this->belongsTo(Categories::class, 'id_categorie');
    }

    public function jobs(): HasMany
    {
        return $this->hasMany(Jobs::class, 'id_machine');
    }

    //fonctions utiles
    public function consommablesPeriode($deb, $fin) {
        $jobs = $this->jobs()
            ->when($deb && $fin, function ($query) use ($deb, $fin) {
                $query->where('debut', '<=', $fin)
                    ->where('fin', '>=', $deb);
            })
            ->with([
                'jobConsommables.consommable.categorie',
                'jobConsommables.consommable.uniteObjet',
            ])
            ->get();

        return $jobs
            ->flatMap(fn ($job) => $job->jobConsommables)
            ->filter(fn ($ligne) => filled($ligne->id_consommable) && $ligne->consommable !== null)
            ->groupBy('id_consommable')
            ->map(function ($lignes) {
                $conso = $lignes->first()->consommable;

                return [
                    'nom'       => $conso->nom,
                    'catégorie' => $conso->categorie?->nom ?? '',
                    'quantité'  => $lignes->sum('quantite'),
                    'unité'     => $conso->uniteObjet?->unite ?? '',
                    'cout_tot'  => $conso->prix_unite * $lignes->sum('quantite'),
                ];
            })
            ->values()
            ->all();
    }

    public function heuresPeriode($deb, $fin) {
        $query = $this->jobs()->whereNotNull('debut');

        if ($deb) {
            $query->where('debut', '>=', Carbon::parse($deb)->startOfDay());
        }

        if ($fin) {
            $query->where('debut', '<=', Carbon::parse($fin)->endOfDay());
        }

        $secondesTotales = $query->get(['debut', 'fin'])->sum(function ($job) {
            $debut = Carbon::parse($job->debut);
            $finJob = $job->fin ? Carbon::parse($job->fin) : now();

            if ($finJob->lessThanOrEqualTo($debut)) {
                return 0;
            }

            return $debut->diffInSeconds($finJob);
        });

        return round($secondesTotales / 3600, 2);
    }
    //scopes
    public function scopeAvecDetails($query){
        return $query->with(['categorie']);
    }

    public function scopeFiltrer($query, $filtres){
        $categories = $filtres['categories'] ?? [];
        $visible = $filtres['visible'] ?? [];
        $dateDebut = $filtres['dateDebut'] ?? null;
        $dateFin = $filtres['dateFin'] ?? null;

        $inclutVisible = in_array('visible', $visible, true);
        $inclutArchive = in_array('archive', $visible, true);

        return $query
            ->when($categories !== [], fn (Builder $q) => $q->whereIn('id_categorie', $categories))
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


}
