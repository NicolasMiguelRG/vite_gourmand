<?php

namespace App\Service;

use MongoDB\Database;
use Doctrine\DBAL\Connection;
use Psr\Log\LoggerInterface;
use MongoDB\BSON\Decimal128;


class SynchronisationNoSql
{
    public function __construct(
        private readonly Database $database,
        private readonly Connection $connexion,
        private readonly LoggerInterface $logErreur,
    ){      
    }

    public function synchroniserCommande(int $commandeId): bool
    {
        $commande = $this->connexion->fetchAssociative('SELECT commande.commande_id, commande.menu_id, menu.titre, commande.date_prestation, commande.prix_menu, commande.montant_reduction, commande.prix_livraison FROM commande JOIN menu ON menu.menu_id = commande.menu_id WHERE commande.commande_id = ?', [$commandeId]);
        if ($commande === false) {
            $this->logErreur->error('Synchronisation NoSQL : commande introuvable.', ['commande_id' => $commandeId]);
            return false;
        }
        $statut = $this->connexion->fetchOne('SELECT statut FROM changement_statut WHERE commande_id = ? ORDER BY date_heure DESC LIMIT 1', [$commandeId]);

        $document = [
            'commande_id' => $commande['commande_id'],
            'menu_id' => $commande['menu_id'],
            'menu_titre' => $commande['titre'],
            'date_prestation' => $commande['date_prestation'],
            'statut' => $statut,
            'prix_menu' => new Decimal128($commande['prix_menu']),
            'montant_reduction' => new Decimal128($commande['montant_reduction']),
            'prix_livraison' => new Decimal128($commande['prix_livraison']),
        ];

        try {
            $this->database->selectCollection('commandes')->replaceOne(
                ['commande_id' => $commandeId],
                $document,
                ['upsert' => true], 
            );
            return true;
        } catch (\Throwable $e) {
            $this->logErreur->error('Synchronisation NoSQL : échec de l\'écriture du document.', ['commande_id' => $commandeId, 'erreur' => $e->getMessage()]);
            return false;
        }
    }
}