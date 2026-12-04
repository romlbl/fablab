<?php

use App\Models\Categories;
use App\Models\Categories_projets;
use App\Models\Fournisseurs;
use App\Models\Unites;
use App\Models\Format;

return [
    'categorie_projet' => [
        'model' => Categories_projets::class,
        'table' => 'categories_projets',
        'champ' => 'categorie',
        'cle_suggestions' => 'categories',
        'colonne_nom' => 'nom',
        'colonne_ordre' => 'nom',
        'titre' => 'Nouvelle catégorie de projet',
        'label' => 'Nom de la catégorie',
        'requis_message' => 'Veuillez saisir un nom de catégorie.',
        'min_message' => 'Le nom doit contenir au moins 2 caractères.',
        'afficher_type_machine' => false,
    ],

    'categorie_machine' => [
        'model' => Categories::class,
        'table' => 'categories',
        'champ' => 'categorie',
        'cle_suggestions' => 'categories',
        'colonne_nom' => 'nom',
        'colonne_ordre' => 'nom',
        'titre' => 'Nouvelle catégorie',
        'label' => 'Nom de la catégorie',
        'requis_message' => 'Veuillez saisir un nom de catégorie.',
        'min_message' => 'Le nom doit contenir au moins 2 caractères.',
        'afficher_type_machine' => true,
    ],

    'categorie_conso' => [
        'model' => Categories::class,
        'table' => 'categories',
        'champ' => 'categorie',
        'cle_suggestions' => 'categories',
        'colonne_nom' => 'nom',
        'colonne_ordre' => 'nom',
        'titre' => 'Nouvelle catégorie',
        'label' => 'Nom de la catégorie',
        'requis_message' => 'Veuillez saisir un nom de catégorie.',
        'min_message' => 'Le nom doit contenir au moins 2 caractères.',
        'afficher_type_machine' => true,
    ],

    'unite' => [
        'model' => Unites::class,
        'table' => 'unites',
        'champ' => 'unite',
        'cle_suggestions' => 'unites',
        'colonne_nom' => 'unite',
        'colonne_ordre' => 'unite',
        'titre' => 'Nouvelle unité',
        'label' => 'Libellé de l’unité',
        'requis_message' => 'Veuillez saisir une unité.',
        'min_message' => 'L’unité doit contenir au moins 1 caractère.',
        'min_longueur' => 1,
        'afficher_type_machine' => false,
    ],

    'fournisseur' => [
        'model' => Fournisseurs::class,
        'table' => 'fournisseurs',
        'champ' => 'fournisseur',
        'cle_suggestions' => 'fournisseurs',
        'colonne_nom' => 'nom',
        'colonne_ordre' => 'nom',
        'titre' => 'Nouveau fournisseur',
        'label' => 'Nom du fournisseur',
        'requis_message' => 'Veuillez saisir un nom de fournisseur.',
        'min_message' => 'Le nom doit contenir au moins 2 caractères.',
        'afficher_type_machine' => false,
    ],
    
    'format' => [
        'model' => Format::class,
        'table' => 'formats', 
        'champ' => 'format',
        'cle_suggestions' => 'formats',
        'colonne_nom' => 'nom',
        'colonne_ordre' => 'nom',
        'titre' => 'Nouveau format',
        'label' => 'Nom du format',
        'requis_message' => 'Veuillez saisir un nom de format.',
        'min_message' => 'Le format doit contenir au moins 1 caractère.',
        'min_longueur' => 1,
        'afficher_type_machine' => false,
    ],

];