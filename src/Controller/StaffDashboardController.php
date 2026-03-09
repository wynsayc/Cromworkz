<?php

namespace App\Controller;

use App\Repository\DonationRepository;
use App\Repository\BloodInventoryRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;


#[Route('/staff')]
#[IsGranted('ROLE_STAFF')]
final class StaffDashboardController extends AbstractController
{
    #[Route('/dashboard', name: 'app_staff_dashboard')]
    public function index(
        DonationRepository $donationRepo,
        BloodInventoryRepository $inventoryRepo
    ): Response {
        // Year range
        $startOfYear = new \DateTime(date('Y-01-01 00:00:00'));
        $endOfYear   = new \DateTime(date('Y-12-31 23:59:59'));

        // Donations by month
        $donationDates = $donationRepo->createQueryBuilder('d')
            ->select('d.donation_date')
            ->where('d.donation_date BETWEEN :start AND :end')
            ->setParameter('start', $startOfYear)
            ->setParameter('end', $endOfYear)
            ->getQuery()
            ->getScalarResult();

        $donationsByMonth = [];
        for ($m = 1; $m <= 12; $m++) {
            $donationsByMonth[$m] = 0;
        }
        foreach ($donationDates as $row) {
            $month = (int) $row['donation_date']->format('n');
            $donationsByMonth[$month]++;
        }
        $donationsByMonth = array_map(
            fn($month, $total) => ['month' => $month, 'total' => $total],
            array_keys($donationsByMonth),
            $donationsByMonth
        );

        // Blood inventory
        $bloodTypeDistribution = $inventoryRepo->createQueryBuilder('i')
            ->select('i.blood_type AS bloodType, i.units_available AS total')
            ->getQuery()
            ->getArrayResult();

        $maxBloodUnits = 0;
        foreach ($bloodTypeDistribution as $bloodType) {
            if ($bloodType['total'] > $maxBloodUnits) {
                $maxBloodUnits = $bloodType['total'];
            }
        }

        $criticalStock      = $inventoryRepo->findCriticalInventory();
        $totalUnitsAvailable = $inventoryRepo->getTotalUnitsAvailable();

        return $this->render('staff/dashboard/index.html.twig', [
            'stats' => [
                'donations_by_month'      => $donationsByMonth,
                'blood_type_distribution' => $bloodTypeDistribution,
                'max_blood_units'         => $maxBloodUnits,
                'critical_inventory'      => $criticalStock,
                'total_units_available'   => $totalUnitsAvailable,
            ],
        ]);
    }
}