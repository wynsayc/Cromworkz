<?php

namespace App\Repository;

use App\Entity\Donor;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Donor>
 */
class DonorRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Donor::class);
    }

    /**
     * Count donors eligible to donate
     */
    public function countEligibleDonors(): int
    {
        $allActiveDonors = $this->findBy(['is_active' => true]);
        
        $eligibleCount = 0;
        foreach ($allActiveDonors as $donor) {
            if ($donor->isEligibleToDonate()) {
                $eligibleCount++;
            }
        }
        
        return $eligibleCount;
    }

    /**
     * Find donors by blood type
     */
    public function findByBloodType(string $bloodType): array
    {
        return $this->createQueryBuilder('d')
            ->andWhere('d.blood_type = :bloodType')
            ->setParameter('bloodType', $bloodType)
            ->orderBy('d.last_name', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find active donors by blood type
     */
    public function findActiveByBloodType(string $bloodType): array
    {
        return $this->createQueryBuilder('d')
            ->andWhere('d.blood_type = :bloodType')
            ->andWhere('d.is_active = :active')
            ->setParameter('bloodType', $bloodType)
            ->setParameter('active', true)
            ->orderBy('d.last_name', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find donors who haven't donated in X days
     */
    public function findInactiveDonors(int $days = 120): array
    {
        $date = new \DateTime();
        $date->modify("-{$days} days");

        return $this->createQueryBuilder('d')
            ->andWhere('d.is_active = :active')
            ->andWhere('d.last_donation_date < :date OR d.last_donation_date IS NULL')
            ->setParameter('active', true)
            ->setParameter('date', $date)
            ->orderBy('d.last_donation_date', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Search donors by name, email, or phone
     */
    public function searchDonors(string $query): array
    {
        return $this->createQueryBuilder('d')
            ->andWhere('d.first_name LIKE :query OR d.last_name LIKE :query OR d.email LIKE :query OR d.phone LIKE :query')
            ->setParameter('query', '%' . $query . '%')
            ->orderBy('d.last_name', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Get top donors by total donations
     */
    public function getTopDonors(int $limit = 10): array
    {
        return $this->createQueryBuilder('d')
            ->orderBy('d.total_donations', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}