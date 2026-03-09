<?php

namespace App\Controller;

use App\Repository\DonorRepository;
use App\Repository\DonationRepository;
use App\Repository\BloodInventoryRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
final class DashboardController extends AbstractController
{
    #[Route('/dashboard', name: 'app_dashboard')]
    public function index(
        DonorRepository $donorRepo,
        DonationRepository $donationRepo,
        BloodInventoryRepository $inventoryRepo
    ): Response {

        // ---------------------------------------------------------
        // DONOR STATS
        // ---------------------------------------------------------
        $totalDonors = $donorRepo->count([]);
        $activeDonors = $donorRepo->count(['is_active' => true]);
        $eligibleDonors = $donorRepo->countEligibleDonors();
        $donorPercentage = $totalDonors > 0 ? round(($activeDonors / $totalDonors) * 100, 1) : 0;

        // ---------------------------------------------------------
        // DONATION STATS
        // ---------------------------------------------------------
        $totalDonations = $donationRepo->count([]);

        $startOfYear = new \DateTime(date('Y-01-01 00:00:00'));
        $endOfYear = new \DateTime(date('Y-12-31 23:59:59'));

        $donationsCurrentYear = $donationRepo->createQueryBuilder('d')
            ->select('COUNT(d.id)')
            ->where('d.donation_date BETWEEN :start AND :end')
            ->setParameter('start', $startOfYear)
            ->setParameter('end', $endOfYear)
            ->getQuery()
            ->getSingleScalarResult();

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
            $month = (int)$row['donation_date']->format('n');
            $donationsByMonth[$month]++;
        }

        $donationsByMonth = array_map(
            fn($month, $total) => ['month' => $month, 'total' => $total],
            array_keys($donationsByMonth),
            $donationsByMonth
        );

        $topDonationCenters = $donationRepo->createQueryBuilder('d')
            ->select('d.donation_center AS name, COUNT(d.id) AS total')
            ->groupBy('d.donation_center')
            ->orderBy('total', 'DESC')
            ->setMaxResults(5)
            ->getQuery()
            ->getArrayResult();

        // ---------------------------------------------------------
        // BLOOD INVENTORY STATS
        // ---------------------------------------------------------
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

        $criticalStock = $inventoryRepo->findCriticalInventory();
        $totalUnitsAvailable = $inventoryRepo->getTotalUnitsAvailable();

        // ---------------------------------------------------------
        // DONOR DEMOGRAPHICS
        // ---------------------------------------------------------
        $donorBloodTypes = $donorRepo->createQueryBuilder('d')
            ->select('d.blood_type AS bloodType, COUNT(d.id) AS total')
            ->groupBy('d.blood_type')
            ->getQuery()
            ->getArrayResult();

        $genderDistribution = $donorRepo->createQueryBuilder('d')
            ->select('d.gender AS gender, COUNT(d.id) AS total')
            ->groupBy('d.gender')
            ->getQuery()
            ->getArrayResult();

        $avgDonationsPerDonor = 0;
        if ($totalDonors > 0) {
            $avgDonationsPerDonor = round($totalDonations / $totalDonors, 1);
        }

        $urgentRequests = $donationRepo->createQueryBuilder('d')
            ->select('COUNT(d.id)')
            ->where('d.is_urgent = :urgent')
            ->andWhere('d.donation_date >= :lastWeek')
            ->setParameter('urgent', true)
            ->setParameter('lastWeek', new \DateTime('-7 days'))
            ->getQuery()
            ->getSingleScalarResult();

        $topDonors = $donorRepo->getTopDonors(5);

        // ---------------------------------------------------------
        // RENDER VIEW
        // ---------------------------------------------------------
        return $this->render('dashboard/index.html.twig', [
            'stats' => [
                // Donors
                'total_donors'             => $totalDonors,
                'active_donors'            => $activeDonors,
                'eligible_donors'          => $eligibleDonors,
                'active_donor_percentage'  => $donorPercentage,

                // Donations
                'total_donations'          => $totalDonations,
                'donations_current_year'   => $donationsCurrentYear,
                'donations_by_month'       => $donationsByMonth,
                'top_donation_centers'     => $topDonationCenters,
                'urgent_requests'          => $urgentRequests,

                // Blood Inventory
                'blood_type_distribution'  => $bloodTypeDistribution,
                'max_blood_units'          => $maxBloodUnits,
                'critical_inventory'       => $criticalStock,
                'total_units_available'    => $totalUnitsAvailable,

                // Donor Demographics
                'donor_blood_type_distribution' => $donorBloodTypes,
                'donor_gender_distribution'     => $genderDistribution,
                'avg_donations_per_donor'       => $avgDonationsPerDonor,

                // Top Donors
                'top_donors'               => $topDonors,
            ]
        ]);
    }
}