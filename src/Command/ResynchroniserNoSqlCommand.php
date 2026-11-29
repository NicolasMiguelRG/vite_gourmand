<?php

namespace App\Command;


use App\Service\SynchronisationNoSql;
use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;


#[AsCommand(
    name: 'app:nosql:resynchroniser',
    description: 'Recopie toutes les commandes de la base relationnelle vers la base NoSQL',
)]
class ResynchroniserNoSqlCommand
{
    public function __construct(
        private readonly Connection $connexion,
        private readonly SynchronisationNoSql $synchronisation,
    ) {
    }

    public function __invoke(SymfonyStyle $io): int
    {
        $commandeIds = $this->connexion->fetchFirstColumn('SELECT commande_id FROM commande ORDER BY commande_id');
        $reussies = 0;
        foreach ($commandeIds as $commandeId) {
            if ($this->synchronisation->synchroniserCommande($commandeId)){
                $reussies++;
            }
        }
        if ($reussies < count($commandeIds)) {
            $io->error($reussies . ' sur ' . count($commandeIds) . ' commandes recopiées. Consultez le journal des erreurs.');
            return Command::FAILURE;
        }
        $io->success($reussies . ' commandes recopiées vers la base NoSQL.');
        return Command::SUCCESS;
    }
}