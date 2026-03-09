<?php

namespace App\Repository;

use App\Entity\Donation;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Donation>
 */
class DonationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Donation::class);
    }

    /**
     * Find donations within a date range
     */
    public function findByDateRange(\DateTime $startDate, \DateTime $endDate): array
    {
        return $this->createQueryBuilder('d')
            ->andWhere('d.donation_date BETWEEN :start AND :end')
            ->setParameter('start', $startDate)
            ->setParameter('end', $endDate)
            ->orderBy('d.donation_date', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find recent donations (last N days)
     */
    public function findRecentDonations(int $days = 30): array
    {
        $date = new \DateTime();
        $date->modify("-{$days} days");

        return $this->createQueryBuilder('d')
            ->andWhere('d.donation_date >= :date')
            ->setParameter('date', $date)
            ->orderBy('d.donation_date', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find donations by center
     */
    public function findByCenter(string $center): array
    {
        return $this->createQueryBuilder('d')
            ->andWhere('d.donation_center = :center')
            ->setParameter('center', $center)
            ->orderBy('d.donation_date', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Get donation statistics for a specific period
     */
    public function getDonationStats(\DateTime $startDate, \DateTime $endDate): array
    {
        $qb = $this->createQueryBuilder('d')
            ->select('COUNT(d.id) as total')
            ->addSelect('SUM(d.units_collected) as total_units')
            ->addSelect('AVG(d.units_collected) as avg_units')
            ->andWhere('d.donation_date BETWEEN :start AND :end')
            ->setParameter('start', $startDate)
            ->setParameter('end', $endDate);

        return $qb->getQuery()->getSingleResult();
    }

    /**
     * Get donations grouped by month for a year
     */
    public function getDonationsByMonth(int $year): array
    {
        $startDate = new \DateTime("{$year}-01-01");
        $endDate = new \DateTime("{$year}-12-31");

        return $this->createQueryBuilder('d')
            ->select('MONTH(d.donation_date) as month')
            ->addSelect('COUNT(d.id) as total')
            ->andWhere('d.donation_date BETWEEN :start AND :end')
            ->setParameter('start', $startDate)
            ->setParameter('end', $endDate)
            ->groupBy('month')
            ->orderBy('month', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Get top donation centers
     */
    public function getTopCenters(int $limit = 5): array
    {
        return $this->createQueryBuilder('d')
            ->select('d.donation_center as name')
            ->addSelect('COUNT(d.id) as total')
            ->groupBy('d.donation_center')
            ->orderBy('total', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Find urgent donations
     */
    public function findUrgentDonations(): array
    {
        return $this->createQueryBuilder('d')
            ->andWhere('d.is_urgent = :urgent')
            ->setParameter('urgent', true)
            ->orderBy('d.donation_date', 'DESC')
            ->getQuery()
            ->getResult();
    }
}