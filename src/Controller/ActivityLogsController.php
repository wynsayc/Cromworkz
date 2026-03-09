<?php

namespace App\Controller;

use App\Repository\ActivityLogRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/activity-logs')]
class ActivityLogsController extends AbstractController
{
    #[Route('/', name: 'app_activity_logs')]
    public function index(Request $request, ActivityLogRepository $activityLogRepository): Response
    {
        // Get filter parameters
        $actionType = $request->query->get('action_type');
        $entityType = $request->query->get('entity_type');
        $username = $request->query->get('username');
        $dateFrom = $request->query->get('date_from');
        $dateTo = $request->query->get('date_to');

        // Build query based on filters
        $qb = $activityLogRepository->createQueryBuilder('a')
            ->orderBy('a.createdAt', 'DESC');

        if ($actionType) {
            $qb->andWhere('a.actionType = :actionType')
               ->setParameter('actionType', $actionType);
        }

        if ($entityType) {
            $qb->andWhere('a.entityType = :entityType')
               ->setParameter('entityType', $entityType);
        }

        if ($username) {
            $qb->andWhere('a.username LIKE :username')
               ->setParameter('username', '%' . $username . '%');
        }

        if ($dateFrom) {
            $qb->andWhere('a.createdAt >= :dateFrom')
               ->setParameter('dateFrom', new \DateTime($dateFrom . ' 00:00:00'));
        }

        if ($dateTo) {
            $qb->andWhere('a.createdAt <= :dateTo')
               ->setParameter('dateTo', new \DateTime($dateTo . ' 23:59:59'));
        }

        $logs = $qb->setMaxResults(100)->getQuery()->getResult();

        // Get statistics
        $todayCount = $activityLogRepository->getTodayActivityCount();
        
        $startOfWeek = new \DateTime('monday this week');
        $endOfWeek = new \DateTime('sunday this week');
        $weekStats = $activityLogRepository->getActivityStats($startOfWeek, $endOfWeek);

        return $this->render('activity_logs/index.html.twig', [
            'logs' => $logs,
            'today_count' => $todayCount,
            'week_stats' => $weekStats,
            'filters' => [
                'action_type' => $actionType,
                'entity_type' => $entityType,
                'username' => $username,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
        ]);
    }

    #[Route('/user/{username}', name: 'app_activity_logs_user')]
    public function userLogs(string $username, ActivityLogRepository $activityLogRepository): Response
    {
        $logs = $activityLogRepository->createQueryBuilder('a')
            ->andWhere('a.username = :username')
            ->setParameter('username', $username)
            ->orderBy('a.createdAt', 'DESC')
            ->setMaxResults(100)
            ->getQuery()
            ->getResult();

        return $this->render('activity_logs/user.html.twig', [
            'logs' => $logs,
            'username' => $username,
        ]);
    }

    #[Route('/entity/{entityType}/{entityId}', name: 'app_activity_logs_entity')]
    public function entityLogs(
        string $entityType,
        int $entityId,
        ActivityLogRepository $activityLogRepository
    ): Response {
        $logs = $activityLogRepository->findByEntity($entityType, $entityId);

        return $this->render('activity_logs/entity.html.twig', [
            'logs' => $logs,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
        ]);
    }

    #[Route('/stats', name: 'app_activity_logs_stats')]
    public function stats(ActivityLogRepository $activityLogRepository): Response
    {
        // Get date ranges
        $today = new \DateTime('today');
        $thisWeekStart = new \DateTime('monday this week');
        $thisMonthStart = new \DateTime('first day of this month');
        $tomorrow = new \DateTime('tomorrow');
        $thisWeekEnd = new \DateTime('sunday this week 23:59:59');
        $thisMonthEnd = new \DateTime('last day of this month 23:59:59');

        // Get statistics
        $dailyStats = $activityLogRepository->getActivityStats($today, $tomorrow);
        $weeklyStats = $activityLogRepository->getActivityStats($thisWeekStart, $thisWeekEnd);
        $monthlyStats = $activityLogRepository->getActivityStats($thisMonthStart, $thisMonthEnd);

        // Get entity statistics
        $weeklyEntityStats = $activityLogRepository->getEntityStats($thisWeekStart, $thisWeekEnd);
        $monthlyEntityStats = $activityLogRepository->getEntityStats($thisMonthStart, $thisMonthEnd);

        // Get most active users
        $mostActiveUsers = $activityLogRepository->getMostActiveUsers(10);

        return $this->render('activity_logs/stats.html.twig', [
            'daily_stats' => $dailyStats,
            'weekly_stats' => $weeklyStats,
            'monthly_stats' => $monthlyStats,
            'weekly_entity_stats' => $weeklyEntityStats,
            'monthly_entity_stats' => $monthlyEntityStats,
            'most_active_users' => $mostActiveUsers,
        ]);
    }

    #[Route('/authentication', name: 'app_activity_logs_authentication')]
    public function authenticationLogs(ActivityLogRepository $activityLogRepository): Response
    {
        $logs = $activityLogRepository->findAuthenticationLogs(100);

        return $this->render('activity_logs/authentication.html.twig', [
            'logs' => $logs,
        ]);
    }

    #[Route('/export', name: 'app_activity_logs_export')]
    public function export(Request $request, ActivityLogRepository $activityLogRepository): Response
    {
        $dateFrom = $request->query->get('date_from', (new \DateTime('-30 days'))->format('Y-m-d'));
        $dateTo = $request->query->get('date_to', (new \DateTime())->format('Y-m-d'));

        $logs = $activityLogRepository->findByDateRange(
            new \DateTime($dateFrom),
            new \DateTime($dateTo)
        );

        // Create CSV
        $csv = [];
        $csv[] = ['ID', 'Date', 'Time', 'Username', 'Role', 'Action', 'Entity Type', 'Entity ID', 'IP Address'];

        foreach ($logs as $log) {
            $csv[] = [
                $log->getId(),
                $log->getCreatedAt()->format('Y-m-d'),
                $log->getCreatedAt()->format('H:i:s'),
                $log->getUsername() ?? 'N/A',
                $log->getRole() ?? 'N/A',
                $log->getAction(),
                $log->getEntityType() ?? 'N/A',
                $log->getEntityId() ?? 'N/A',
                $log->getIpAddress() ?? 'N/A',
            ];
        }

        // Generate CSV content
        $output = fopen('php://temp', 'r+');
        foreach ($csv as $row) {
            fputcsv($output, $row);
        }
        rewind($output);
        $csvContent = stream_get_contents($output);
        fclose($output);

        // Create response
        $response = new Response($csvContent);
        $response->headers->set('Content-Type', 'text/csv');
        $response->headers->set('Content-Disposition', 'attachment; filename="activity_logs_' . date('Y-m-d') . '.csv"');

        return $response;
    }
}