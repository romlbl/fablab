<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use App\Models\Clients;
use Illuminate\Support\Facades\Crypt;

class DatabaseSeeder extends Seeder
{
    // tables id : nom => id
    private array $cat = [];
    private array $machineCat = [];
    private array $unite = [];
    private array $typeClient = [];
    private array $catProjet = [];
    private array $collab = [];
    private array $conso = [];
    private array $projet = [];
    private array $codes = [];

    private function ajouter(string $table, array $data): int
    {
        return DB::table($table)->insertGetId($data + [
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function run(): void
    {
        $this->bases();
        $this->collaborateurs();
        $this->machines();
        $this->consommables();
        $this->projetsOuverts();
        $this->projetsHorsPo();
        $this->jobs();

        // codes à noter (stockés hashés)
        $this->command->table(['Nom', 'Code / mot de passe'], $this->codes);
    }

    private function bases(): void
    {
        foreach (['g', 'm²', 'm'] as $u) {
            $this->unite[$u] = $this->ajouter('unites', ['unite' => $u]);
        }
        foreach (['PO', 'interne', 'externe'] as $t) {
            $this->typeClient[$t] = $this->ajouter('types_clients', ['nom' => $t]);
        }
        foreach (['projet ouvert', 'interne', 'externe'] as $c) {
            $this->catProjet[$c] = $this->ajouter('categories_projets', ['nom' => $c]);
        }
        foreach (['Impression 3D FDM', 'Découpe laser', 'Thermoformage', 'CNC routeur', 'Imprimante vinyle', 'Scanner', 'Impression 3D résine'] as $c) {
            $this->cat[$c] = $this->ajouter('categories', ['nom' => $c, 'type' => 'machine']);
        }
        foreach (['CAO', 'MO'] as $c) {
            $this->cat[$c] = $this->ajouter('categories', ['nom' => $c, 'type' => 'humain']);
        }
    }

    private function collaborateurs(): void
    {
        $liste = ['Romain' => 'contrat etudiant', 'Hadrien' => null, 'Jorge' => null, 'Sylvain' => null, 'Fabrice' => null];

        foreach ($liste as $nom => $type) {
            $mdp = $nom;
            $this->collab[$nom] = $this->ajouter('collaborateurs', [
                'nom' => $nom,
                'type' => $type,
                'mdp_hash' => Hash::make($mdp),
                'date_creation' => now(),
            ]);
            $this->codes[] = ['collab ' . $nom, $mdp];
        }
    }

    private function machines(): void
    {
        $liste = [
            'Impression 3D FDM' => [
                'ZORTRAX_M300', 'ZORTRAX_M200', 'Mark_2', 'Bambulab X2d', 'Bambulab H2C', 'Bambulab H2D pro',
                'Anycubic Kobra 2 max 1', 'Anycubic Kobra 2 max 2', 'Mark_1', 'MAKERBOT_Z18',
                'MAKERBOT_Replicator', 'MAKERBOT_2X', 'MAKERBOT', 'TOBECA', 'Dagoma',
            ],
            'Découpe laser' => ['TROTEC', 'EPILOG', 'ARKETYPE'],
            'Thermoformage' => ['Thermoformeuse'],
            'CNC routeur' => ['STRATOCONCEPTION', 'CHARLY'],
            'Imprimante vinyle' => ['BN20A', 'BN20'],
            'Scanner' => ['GOSCAN', 'Shinning scan', 'FARO'],
            'Impression 3D résine' => ['FORMLABS'],
        ];

        foreach ($liste as $categorie => $noms) {
            foreach ($noms as $nom) {
                $this->ajouter('machines', [
                    'nom' => $nom,
                    'id_categorie' => $this->cat[$categorie],
                    'date_creation' => now(),
                ]);
                $this->machineCat[$nom] = $this->cat[$categorie];
            }
        }
    }

    private function consommables(): void
    {
        // categorie => [unite, [[nom, prix ttc]]]
        $liste = [
            'Impression 3D FDM' => ['g', [
                ['PLA', 0.025], ['ABS', 0.025], ['HIPS', 0.025], ['TPU', 0.025], ['ASA', 0.030], ['PETG', 0.025],
            ]],
            'Découpe laser' => ['m²', [
                ['Peuplier 3', 23], ['Peuplier 4', 26], ['Peuplier 5', 28], ['Peuplier 8', 35],
                ['MDF 3', 17], ['MDF 4', 21], ['MDF 5', 24],
                ['PMMA 3-Braxes', 18], ['PMMA 4-Braxes', 24], ['PMMA 5-Braxes', 30], ['PMMA 6-Braxes', 36],
                ['PMMA 3', 98], ['PMMA 5', 150], ['PMMA 10', 270], ['PMMA 8', 240],
                ['Trolase 0,8', 34], ['Trolase 1,2', 36], ['Trolase 3,6', 54],
                ['Troglass 1,6', 37], ['Troglass 3', 52],
                ['Feuille Résine Polyimide', 56], ['Érable trotec', 15], ['Bouleau trotec', 60],
                ['Carton', 10], ['Cuir', 40], ['PU', 40],
            ]],
            'CNC routeur' => ['m²', [
                ['Médium 16', 9.95], ['Médium 18', 11], ['Médium 20', 12], ['Médium 22', 13.86],
                ['Okoumé 15', 13.87], ['Okoumé 18', 20.40], ['Bouleau 15', 58.80], ['Bouleau 18', 68.40],
            ]],
            'Imprimante vinyle' => ['m', [['Stickers', 10], ['Bâche', 5], ['Flocage', 10]]],
            'Impression 3D résine' => ['g', [
                ['Résine blanche', 0.20], ['Résine transparente', 0.20], ['Résine grise', 0.20], ['Résine noire', 0.20],
            ]],
        ];

        foreach ($liste as $categorie => [$unite, $items]) {
            foreach ($items as [$nom, $prix]) {
                $id = $this->ajouter('consommables', [
                    'nom' => $nom,
                    'id_categorie' => $this->cat[$categorie],
                    'id_unite' => $this->unite[$unite],
                    'prix_unite' => $prix,
                    'date_creation' => now(),
                ]);
                $this->conso[$nom] = ['id' => $id, 'prix' => $prix];
            }
        }
    }

    // création client + code de connexion hashé
    private function creerClient(string $nom, string $type, int $numero = 0): int
    {
        $code = (string) ($type === 'PO' ? $numero : $nom);
        $this->codes[] = ['client ' . $nom, $code];

        return $this->ajouter('clients', [
            'nom' => $nom,
            'id_type_client' => $this->typeClient[$type],
            'code_acces_hash' => Clients::hashCode($code),
            'code_acces_chiffre' => Crypt::encryptString($code),
            'date_creation' => now(),
        ]);
    }
    private function creerProjet(string $cle, string $nom, int $idClient, string $categorie, ?string $description = null): void
    {
        $id = $this->ajouter('projets', [
            'nom' => $nom,
            'description' => $description,
            'id_client' => $idClient,
            'id_categorie_projet' => $this->catProjet[$categorie],
            'date_creation' => now(),
        ]);
        $this->projet[$cle] = ['id' => $id, 'client' => $idClient];
    }

    private function projetsOuverts(): void
    {
        $po = [
            1 => 'PQPM',
            2 => 'Chercheurs au quotidien et explorateurs de demain',
            3 => '#JeSuisIngenieurE',
            4 => 'Speed Day Mine',
            5 => 'Maison autonome',
            6 => 'Animation Numérique',
            7 => "Histoire et évolution de l'aéronautique",
            8 => 'Potager Collectif Connecté POCOCO',
            9 => "Handvers: Réalité virtuelle pour l'entrainement d'un gardien de Handball",
            10 => 'Les objets techniques au cœur de la société',
            11 => 'Du Potager à la Science : Cultivons la Curiosité !',
            12 => 'Resin Less',
            13 => "Développement durable, d'ambition personnelle et professionnelle",
            15 => 'Tournoi féminin du sport et de la science',
            16 => 'Les grandes découvertes et inventions',
            17 => 'Femmes scientifiques : Sous leur regard',
            18 => 'Ambassadrices IMT',
            19 => "Réalisation d'un voilier radiocommandé",
            20 => "La biodiversité à l'école",
        ];

        // un po = un client (type PO) + un projet du même nom
        foreach ($po as $num => $nom) {
            $idClient = $this->creerClient($nom, 'PO', $num);
            $this->creerProjet($nom, $nom, $idClient, 'projet ouvert', 'Projet ouvert n°' . $num);
        }
    }

    private function projetsHorsPo(): void
    {
        $internes = ['CERI MP', 'CERI SN', 'CERI EE', 'DMG', 'COM', 'DP', 'Autres', 'Incubés'];
        foreach ($internes as $nom) {
            $this->creerClient($nom, 'interne');
        }

        // client externe => projets
        $externes = [
            'Ingersoll' => [],
            'CHU Lille' => ['POC séparateur cellules', 'Fractionneur', 'Poches'],
            'Musée de la Chartreuse' => ['Capteur plan relief', 'Animation plan relief', 'Aménagement scénographique'],
            'Bibliothèque Douai' => ['Animation numérique'],
            'Mairie' => ['Jeux échecs', 'Trophées gayant'],
        ];

        foreach ($externes as $client => $projets) {
            $idClient = $this->creerClient($client, 'externe');
            foreach ($projets as $p) {
                $this->creerProjet($client . '|' . $p, $p, $idClient, 'externe');
            }
        }
    }

    private function jobs(): void
    {
        $j = fn (int $jours, int $h) => now()->subDays($jours)->setTime($h, 0);

        // job machine : catégorie = celle de la machine
        $this->job(['statut' => 'terminé', 'operateur' => 'Hadrien', 'machine' => 'FORMLABS', 'projet' => 'Resin Less',
            'description' => 'Tirage des pièces de test', 'debut' => $j(10, 9), 'minutes' => 240], ['Résine grise' => 85]);

        $this->job(['statut' => 'terminé', 'operateur' => 'Jorge', 'categorie' => 'CAO', 'projet' => 'Resin Less',
            'description' => 'Modélisation du support', 'debut' => $j(11, 14), 'minutes' => 210]);

        $this->job(['statut' => 'terminé', 'operateur' => 'Sylvain', 'machine' => 'Anycubic Kobra 2 max 1', 'projet' => 'Resin Less',
            'description' => 'Impression du bâti', 'debut' => $j(8, 10), 'minutes' => 330], ['PLA' => 210]);

        $this->job(['statut' => 'terminé', 'operateur' => 'Sylvain', 'categorie' => 'MO', 'projet' => 'Handvers: Réalité virtuelle pour l\'entrainement d\'un gardien de Handball',
            'description' => 'Assemblage du prototype', 'debut' => $j(6, 13), 'minutes' => 120]);

        $this->job(['statut' => 'terminé', 'operateur' => 'Jorge', 'categorie' => 'CAO', 'projet' => 'Musée de la Chartreuse|Animation plan relief',
            'description' => 'Modélisation des maquettes', 'debut' => $j(5, 9), 'minutes' => 300]);

        $this->job(['statut' => 'terminé', 'operateur' => 'Romain', 'machine' => 'FARO', 'client' => 'Ingersoll',
            'description' => 'Scan pièce', 'debut' => $j(4, 15), 'minutes' => 45]);

        $this->job(['statut' => 'arrêté', 'operateur' => 'Hadrien', 'machine' => 'ZORTRAX_M300', 'projet' => 'CHU Lille|Poches',
            'description' => 'Impression interrompue', 'debut' => $j(3, 11), 'minutes' => 90], ['ABS' => 60]);

        // en cours : début il y a 1h, fin dans 1h
        $this->job(['statut' => 'en cours', 'operateur' => 'Fabrice', 'machine' => 'TROTEC', 'projet' => 'Maison autonome',
            'description' => 'Découpe des panneaux', 'debut' => now()->subHour(), 'minutes' => 120], ['MDF 3' => 0.5]);

        // futurs
        $this->job(['statut' => 'validé', 'operateur' => 'Hadrien', 'machine' => 'Bambulab X2d', 'projet' => 'CHU Lille|Fractionneur',
            'description' => 'Impression des boîtiers', 'debut' => now()->addDay()->setTime(9, 0), 'minutes' => 360], ['PETG' => 320]);

        $this->job(['statut' => 'en attente', 'operateur' => 'Fabrice', 'machine' => 'CHARLY', 'projet' => 'Mairie|Jeux échecs',
            'description' => 'Fraisage des plateaux', 'debut' => now()->addDays(2)->setTime(14, 0), 'minutes' => 180], ['Okoumé 15' => 0.4]);
    }

    private function job(array $j, array $consos = []): void
    {
        $machine = $j['machine'] ?? null;
        $projet = isset($j['projet']) ? $this->projet[$j['projet']] : null;
        $debut = $j['debut'];

        $idJob = $this->ajouter('jobs', [
            'id_categorie' => $machine ? $this->machineCat[$machine] : $this->cat[$j['categorie']],
            'statut' => $j['statut'],
            'id_operateur' => $this->collab[$j['operateur']],
            'id_client' => $projet ? $projet['client'] : DB::table('clients')->where('nom', $j['client'])->value('id'),
            'id_projet' => $projet['id'] ?? null,
            'id_machine' => $machine ? DB::table('machines')->where('nom', $machine)->value('id') : null,
            'description' => $j['description'],
            'debut' => $debut,
            'duree' => $j['minutes'],
            'fin' => $debut->copy()->addMinutes($j['minutes']),
        ]);

        foreach ($consos as $nom => $quantite) {
            $this->ajouter('jobs_consommables', [
                'id_job' => $idJob,
                'id_consommable' => $this->conso[$nom]['id'],
                'quantite' => $quantite,
                'cout_tot' => round($quantite * $this->conso[$nom]['prix'], 2),
            ]);
        }
    }
}