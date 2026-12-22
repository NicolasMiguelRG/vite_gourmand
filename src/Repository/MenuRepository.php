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


    /**
     * Trouve les menus publiés qui correspondent aux filtres choisis par le visiteur.
     *
     * Un filtre à null n'est pas appliqué ; les filtres remplis se combinent.
     *
     * @param int|null $themeId       L'identifiant du thème
     * @param int|null $regimeId      L'identifiant du régime que le menu doit posséder
     * @param int|null $personnes     Le nombre de convives : le minimum du menu ne doit pas le dépasser
     * @param int|null $prixMaximum   Le budget maximum, en euros
     * @param int|null $fourchetteMin Le prix le plus bas de la fourchette, en euros
     * @param int|null $fourchetteMax Le prix le plus haut de la fourchette, en euros
     *
     * @return Menu[]
     */
    public function filtrerMenus(
        ?int $themeId = null,
        ?int $regimeId = null,
        ?int $personnes = null,
        ?int $prixMaximum = null,
        ?int $fourchetteMin = null,
        ?int $fourchetteMax = null
    ): array {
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

    /**
     * Trouve le prix le plus bas et le prix le plus haut parmi les menus publiés.
     * 
     * @return array{minimum: string|null, maximum: string|null}
     */
    public function trouverPrixExtremes(): array
    {
        $qb = $this->createQueryBuilder('m')
            ->select('MIN(m.prixMinimum) AS minimum, MAX(m.prixMinimum) AS maximum')
            ->where('m.statut = :statut')
            ->setParameter('statut', 'publié');

        return $qb->getQuery()->getSingleResult();
    }
}
