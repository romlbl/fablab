<?php

namespace Database\Seeders;

use App\Models\Clients;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    // tables id : nom => id
    private array $cat = [];
    private array $machineCat = [];
    private array $unite = [];
    private array $format = [];
    private array $typeCollab = [];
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
        foreach (['Bobine', 'Plaque', 'Rouleau', 'Flacon'] as $f) {
            $this->format[$f] = $this->ajouter('formats', ['nom' => $f]);
        }
        foreach (['contrat etudiant', 'responsable'] as $tc) {
            $this->typeCollab[$tc] = $this->ajouter('type_collabs', ['nom' => $tc]);
        }
        foreach (['PO', 'interne', 'externe'] as $t) {
            $this->typeClient[$t] = $this->ajouter('types_clients', ['nom' => $t]);
        }
        foreach (['projet ouvert', 'interne', 'externe'] as $c) {
            $this->catProjet[$c] = $this->ajouter('categories_projets', ['nom' => $c]);
        }
        foreach (['Impression 3D FDM', 'Découpe laser', 'CNC', 'Imprimante vinyle', 'Scanner', 'Impression 3D SLA'] as $c) {
            $this->cat[$c] = $this->ajouter('categories', ['nom' => $c, 'type' => 'machine']);
        }
        foreach (['CAO', 'MO'] as $c) {
            $this->cat[$c] = $this->ajouter('categories', ['nom' => $c, 'type' => 'humain']);
        }
    }

    private function collaborateurs(): void
    {
        $liste = [
            'Romain' => 'contrat etudiant',
            'Hadrien' => 'responsable',
            'Jorge' => null,
            'Sylvain' => null,
            'Fabrice' => null,
        ];

        foreach ($liste as $nom => $type) {
            $mdp = $nom;
            $this->collab[$nom] = $this->ajouter('collaborateurs', [
                'nom' => $nom,
                'id_type' => $type ? $this->typeCollab[$type] : null,
                'mdp_hash' => Hash::make($mdp),
                'date_creation' => now(),
            ]);
            $this->codes[] = ['collab ' . $nom, $mdp];
        }
    }

    private function machines(): void
    {
        $liste = [
            'Impression 3D FDM' => ['ZORTRAX_M300', 'Bambulab X2d', 'Anycubic Kobra 2 max 1'],
            'Découpe laser' => ['TROTEC', 'EPILOG'],
            'CNC routeur' => ['CHARLY'],
            'Imprimante vinyle' => ['BN20A'],
            'Scanner' => ['FARO'],
            'Impression 3D SLA' => ['FORMLABS'],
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
        // categorie => [unite, format, [[nom, prix]]]
        $liste = [
            'Impression 3D FDM' => ['g', 'Bobine', [
                ['PLA', 0.025],
                ['ABS', 0.025],
                ['PETG', 0.025],
            ]],
            'Découpe laser' => ['m²', 'Plaque', [
                ['MDF 3', 17],
                ['PMMA 3', 98],
            ]],
            'CNC routeur' => ['m²', 'Plaque', [
                ['Okoumé 15', 13.87],
            ]],
            'Imprimante vinyle' => ['m', 'Rouleau', [
                ['Stickers', 10],
            ]],
            'Impression 3D SLA' => ['g', 'Flacon', [
                ['Résine grise', 0.20],
            ]],
        ];

        foreach ($liste as $categorie => [$unite, $format, $items]) {
            foreach ($items as [$nom, $prix]) {
                $id = $this->ajouter('consommables', [
                    'nom' => $nom,
                    'id_categorie' => $this->cat[$categorie],
                    'id_unite' => $this->unite[$unite],
                    'id_format' => $this->format[$format],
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
            1 => 'Maison autonome',
            2 => 'Resin Less',
            12 => "Handvers: Réalité virtuelle pour l'entrainement d'un gardien de Handball",
            20 => 'La biodiversité à l\'école',
        ];

        // un po = un client (type PO) + un projet du même nom
        foreach ($po as $num => $nom) {
            $idClient = $this->creerClient($nom, 'PO', $num);
            $this->creerProjet($nom, $nom, $idClient, 'projet ouvert', 'Projet ouvert n°' . $num);
        }
    }

    private function projetsHorsPo(): void
    {
        $internes = ['CERI MP', 'CERI SN', 'Autres'];
        foreach ($internes as $nom) {
            $this->creerClient($nom, 'interne');
        }

        // client externe => projets
        $externes = [
            'Ingersoll' => [],
            'CHU Lille' => ['Fractionneur', 'Poches'],
            'Musée de la Chartreuse' => ['Animation plan relief'],
            'Mairie' => ['Jeux échecs'],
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

        $this->job(['statut' => 'terminé', 'operateur' => 'Hadrien', 'machine' => 'FORMLABS', 'projet' => 'Resin Less',
            'description' => 'impression pièces test', 'debut' => $j(10, 9), 'minutes' => 240], ['Résine grise' => 85]);

        $this->job(['statut' => 'terminé', 'operateur' => 'Jorge', 'categorie' => 'CAO', 'projet' => 'Resin Less',
            'description' => 'modélisation support', 'debut' => $j(11, 14), 'minutes' => 210]);

        $this->job(['statut' => 'terminé', 'operateur' => 'Sylvain', 'machine' => 'Anycubic Kobra 2 max 1', 'projet' => 'Resin Less',
            'description' => 'impression 3D', 'debut' => $j(8, 10), 'minutes' => 330], ['PLA' => 210]);

        $this->job(['statut' => 'terminé', 'operateur' => 'Sylvain', 'categorie' => 'MO', 'projet' => 'Handvers: Réalité virtuelle pour l\'entrainement d\'un gardien de Handball',
            'description' => 'assemblage', 'debut' => $j(6, 13), 'minutes' => 120]);

        $this->job(['statut' => 'terminé', 'operateur' => 'Sylvain', 'machine' => 'Anycubic Kobra 2 max 1', 'projet' => 'Resin Less',
            'description' => 'impression test', 'debut' => $j(8, 10), 'minutes' => 330], ['PLA' => 210]);

        $this->job(['statut' => 'terminé', 'operateur' => 'Sylvain', 'categorie' => 'MO', 'projet' => 'Handvers: Réalité virtuelle pour l\'entrainement d\'un gardien de Handball',
            'description' => 'assemblage autre', 'debut' => $j(6, 13), 'minutes' => 120]);

        $this->job(['statut' => 'terminé', 'operateur' => 'Jorge', 'categorie' => 'CAO', 'projet' => 'Musée de la Chartreuse|Animation plan relief',
            'description' => 'modélisation maquettes', 'debut' => $j(5, 9), 'minutes' => 300]);

        $this->job(['statut' => 'terminé', 'operateur' => 'Romain', 'machine' => 'FARO', 'client' => 'Ingersoll',
            'description' => 'scan pièce', 'debut' => $j(4, 15), 'minutes' => 45]);

        $this->job(['statut' => 'arrêté', 'operateur' => 'Hadrien', 'machine' => 'ZORTRAX_M300', 'projet' => 'CHU Lille|Poches',
            'description' => 'impression stop', 'debut' => $j(3, 11), 'minutes' => 90], ['ABS' => 60]);

        // en cours : début il y a 1h, fin dans 1h
        $this->job(['statut' => 'en cours', 'operateur' => 'Fabrice', 'machine' => 'TROTEC', 'projet' => 'Maison autonome',
            'description' => 'découpe panneaux', 'debut' => now()->subHour(), 'minutes' => 120], ['MDF 3' => 0.5]);

        // futurs
        $this->job(['statut' => 'validé', 'operateur' => 'Hadrien', 'machine' => 'Bambulab X2d', 'projet' => 'CHU Lille|Fractionneur',
            'description' => 'impression boites', 'debut' => now()->addDay()->setTime(9, 0), 'minutes' => 360], ['PETG' => 320]);

        $this->job(['statut' => 'en attente', 'operateur' => 'Fabrice', 'machine' => 'CHARLY', 'projet' => 'Mairie|Jeux échecs',
            'description' => 'fraisage', 'debut' => now()->addDays(2)->setTime(14, 0), 'minutes' => 180], ['Okoumé 15' => 0.4]);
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