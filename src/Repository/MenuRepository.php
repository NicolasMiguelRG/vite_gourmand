<?php

namespace App\Repository;

use App\Entity\Menu;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Menu>
 */
class MenuRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Menu::class);
    }


    //Filtres regime, personnesMin, prixMax, fourchetteMin, et fourchetteMax
    /**
     * @return Menu[]
     */
    public function filtrerMenus(?int $themeId = null, 
    ?int $regimeId = null, 
    ?int $personnes = null, 
    ?int $prixMaximum = null,
    ?int $fourchetteMin = null,
    ?int $fourchetteMax = null
    ): array
    {
        $qb = $this->createQueryBuilder('m')
            ->where('m.statut = :statut')
            ->setParameter('statut', 'publié')
            ->orderBy('m.id', 'ASC');
        
        if ($themeId !== null) {
            $qb->andWhere('m.theme = :theme')
                ->setParameter('theme', $themeId);
        }

        if ($regimeId !== null) {
            $qb->join('m.regimes', 'regime')
                ->andWhere('regime.id = :regime')
                ->setParameter('regime', $regimeId);
        }

        if ($personnes !== null) {
            $qb->andWhere('m.nombrePersonneMinimum <= :nombrePersonnes')
                ->setParameter('nombrePersonnes', $personnes);
        }

        if ($prixMaximum !== null) {
            $qb->andWhere('m.prixMinimum <= :prixMaximum')
                ->setParameter('prixMaximum', $prixMaximum);
        }

        if ($fourchetteMin !== null) {
            $qb->andWhere('m.prixMinimum >= :fourchetteMin')
                ->setParameter('fourchetteMin', $fourchetteMin);
        }

        if ($fourchetteMax !== null) {
            $qb->andWhere('m.prixMinimum <= :fourchetteMax')
                ->setParameter('fourchetteMax', $fourchetteMax);
        }
        return $qb->getQuery()->getResult();
    }

    //Méthode pour la fourchette des prix
    public function trouverPrixExtremes(): array
    {
        $qb = $this->createQueryBuilder('m')
                    ->select('MIN(m.prixMinimum) AS minimum, MAX(m.prixMinimum) AS maximum')
                    ->where('m.statut = :statut')
                    ->setParameter('statut', 'publié');
                    
        return $qb->getQuery()->getSingleResult();
    }
}
