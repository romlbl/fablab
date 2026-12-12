<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use App\Models\Categories;
use App\Models\Format;
use App\Models\Unites;
use App\Models\Job_consommables;
use App\Models\Jobs;
use App\Models\Fournisseurs;



class Consommables extends Model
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
        'id_unite',
        'fournisseur',
        'prix_unite',
        'id_format',
        'chemin_image'
    ];

    //relations tables 
    public function categorie(): BelongsTo
    {
        return $this->belongsTo(Categories::class, 'id_categorie');
    }

    public function format(): BelongsTo
    {
        return $this->belongsTo(Format::class, 'id_format');
    }

    public function fournisseur(): BelongsTo
    {
        return $this->belongsTo(Fournisseurs::class, 'id_fournisseur')->withDefault();
    }

    public function uniteObjet(): BelongsTo
    {
        return $this->belongsTo(Unites::class, 'id_unite');
    }

    public function jobConsommables(): HasMany
    {
        return $this->hasMany(Jobs_consommables::class, 'id_consommable');
    }

    public function jobs(): BelongsToMany
    {
        return $this->belongsToMany(
            Jobs::class,
            'jobs_consommables',
            'id_consommable',
            'id_job'
        )->withPivot(['id', 'quantite', 'cout_tot']);
    }

    public function QuantiteTotal($deb = null, $fin = null) {
        $query = $this->jobs()->whereNotNull('jobs.debut');

        if ($deb) {
            $query->where('jobs.debut', '>=', Carbon::parse($deb)->startOfDay());
        }

        if ($fin) {
            $query->where('jobs.debut', '<=', Carbon::parse($fin)->endOfDay());
        }

        return $query->sum('jobs_consommables.quantite');
    }

    //scopes
    public function scopeAvecDetails($query){
        return $query->with(['categorie']);
    }

    public function scopeFiltrer($query, $filtres){
        $categories = $filtres['categories'] ?? [];
        $fournisseurs = $filtres['fournisseurs'] ?? [];
        $visible = $filtres['visible'] ?? [];
        $dateDebut = $filtres['dateDebut'] ?? null;
        $dateFin = $filtres['dateFin'] ?? null;

        $inclutVisible = in_array('visible', $visible, true);
        $inclutArchive = in_array('archive', $visible, true);

        return $query
            ->when($categories !== [], fn (Builder $q) => $q->whereIn('id_categorie', $categories))
            ->when($fournisseurs !== [], fn (Builder $q) => $q->whereIn('fournisseur', $fournisseurs))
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
                ->orWhere('description', 'like', "%{$terme}%")
                ->orWhere('fournisseur', 'like', "%{$terme}%");
        });
    }

}
