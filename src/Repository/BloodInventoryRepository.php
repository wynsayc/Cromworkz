<?php

namespace App\Repository;

use App\Entity\BloodInventory;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<BloodInventory>
 */
class BloodInventoryRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, BloodInventory::class);
    }

    /**
     * Find blood inventory by blood type
     */
    public function findByBloodType(string $bloodType): ?BloodInventory
    {
        return $this->createQueryBuilder('b')
            ->andWhere('b.blood_type = :bloodType')
            ->setParameter('bloodType', $bloodType)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Find critical blood inventory (below threshold)
     */
    public function findCriticalInventory(): array
    {
        $allInventory = $this->findAll();
        
        return array_filter($allInventory, function($inventory) {
            return $inventory->isCritical();
        });
    }

    /**
     * Find blood inventory expiring within X days
     */
    public function findExpiringInventory(int $days = 7): array
    {
        $allInventory = $this->findAll();
        
        return array_filter($allInventory, function($inventory) use ($days) {
            return $inventory->isExpiringSoon($days);
        });
    }

    /**
     * Get total units available across all blood types
     */
    public function getTotalUnitsAvailable(): int
    {
        $result = $this->createQueryBuilder('b')
            ->select('SUM(b.units_available)')
            ->getQuery()
            ->getSingleScalarResult();

        return $result ?? 0;
    }

    /**
     * Get blood type distribution
     */
    public function getBloodTypeDistribution(): array
    {
        return $this->createQueryBuilder('b')
            ->select('b.blood_type as bloodType')
            ->addSelect('b.units_available as units')
            ->orderBy('b.blood_type', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Get inventory summary with status
     */
    public function getInventorySummary(): array
    {
        $inventory = $this->findAll();
        
        $summary = [];
        foreach ($inventory as $item) {
            $summary[] = [
                'bloodType' => $item->getBloodType(),
                'units' => $item->getUnitsAvailable(),
                'isCritical' => $item->isCritical(),
                'isExpiring' => $item->isExpiringSoon(7),
                'daysUntilExpiry' => $item->getDaysUntilExpiry(),
            ];
        }
        
        return $summary;
    }

    /**
     * Update inventory after donation
     */
    public function updateAfterDonation(string $bloodType, float $units): void
    {
        $inventory = $this->findByBloodType($bloodType);
        
        if (!$inventory) {
            // Create new inventory if doesn't exist
            $inventory = new BloodInventory();
            $inventory->setBloodType($bloodType);
            $inventory->setUnitsAvailable(0);
        }
        
        $inventory->addUnits((int) ceil($units));
        
        $em = $this->getEntityManager();
        $em->persist($inventory);
        $em->flush();
    }
}