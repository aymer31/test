<?php

namespace App\Repository;

use App\Entity\Tournament;
use App\Enum\TournamentStatus;
use App\Search\SearchText;
use App\Search\TournamentSearch;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Tournament> */
class TournamentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Tournament::class);
    }

    /** @return array{items: list<Tournament>, total: int} */
    public function search(TournamentSearch $search): array
    {
        $qb = $this->createQueryBuilder('t')->join('t.game', 'g');

        $statuses = $search->finished ? [TournamentStatus::Finished] : TournamentStatus::ACTIVE;
        $qb->andWhere('t.status IN (:statuses)')
            ->setParameter('statuses', $search->status ? [$search->status] : $statuses);

        // Les termes ne contiennent que des lettres et des chiffres : aucun joker LIKE à échapper.
        foreach (SearchText::terms($search->query) as $i => $term) {
            $qb->andWhere("t.searchText LIKE :term$i")->setParameter("term$i", "%$term%");
        }
        if (null !== $search->game) {
            $qb->andWhere('g.slug = :game')->setParameter('game', $search->game);
        }
        if (null !== $search->platform) {
            $qb->andWhere('t.platformSlug = :platform')->setParameter('platform', $search->platform);
        }
        if (null !== $search->access) {
            $qb->andWhere('t.access = :access')->setParameter('access', $search->access);
        }

        $total = (int) (clone $qb)->select('COUNT(t.id)')->getQuery()->getSingleScalarResult();

        $qb->addSelect('g');
        if ($search->finished) {
            $qb->orderBy('t.startsAt', 'DESC');
        } else {
            // Les tournois en cours d'abord, puis du plus proche au plus lointain.
            $qb->addSelect('CASE WHEN t.status = :running THEN 0 ELSE 1 END AS HIDDEN rank')
                ->setParameter('running', TournamentStatus::Running)
                ->orderBy('rank')
                ->addOrderBy('t.startsAt', 'ASC');
        }
        $items = $qb->addOrderBy('t.id')
            ->setFirstResult(($search->page - 1) * TournamentSearch::PAGE_SIZE)
            ->setMaxResults(TournamentSearch::PAGE_SIZE)
            ->getQuery()
            ->getResult();

        return ['items' => $items, 'total' => $total];
    }
}
