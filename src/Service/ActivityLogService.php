<?php

namespace App\Service;

use App\Entity\ActivityLog;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RequestStack;

class ActivityLogService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private Security $security,
        private RequestStack $requestStack
    ) {
    }

    /**
     * Log an activity
     */
    public function log(
        string $action,
        ?string $targetData = null,
        ?string $entityType = null,
        ?int $entityId = null,
        ?string $actionType = null
    ): void {
        $log = new ActivityLog();
        
        // Get current user
        $user = $this->security->getUser();
        if ($user instanceof User) {
            $log->setUserId($user);
            $log->setUsername($user->getUsername());
            $log->setRole(implode(', ', $user->getRoles()));
        }

        // Set action details
        $log->setAction($action);
        $log->setTargetData($targetData);
        $log->setEntityType($entityType);
        $log->setEntityId($entityId);
        $log->setActionType($actionType);

        // Get request details
        $request = $this->requestStack->getCurrentRequest();
        if ($request) {
            $log->setIpAddress($request->getClientIp());
            $log->setUserAgent($request->headers->get('User-Agent'));
        }

        $this->entityManager->persist($log);
        $this->entityManager->flush();
    }

    /**
     * Log donor activity
     */
    public function logDonorActivity(string $action, int $donorId, array $data = []): void
    {
        $actionType = $this->extractActionType($action);
        
        $this->log(
            $action,
            json_encode($data),
            'Donor',
            $donorId,
            $actionType
        );
    }

    /**
     * Log donation activity
     */
    public function logDonationActivity(string $action, int $donationId, array $data = []): void
    {
        $actionType = $this->extractActionType($action);
        
        $this->log(
            $action,
            json_encode($data),
            'Donation',
            $donationId,
            $actionType
        );
    }

    /**
     * Log blood inventory activity
     */
    public function logInventoryActivity(string $action, int $inventoryId, array $data = []): void
    {
        $actionType = $this->extractActionType($action);
        
        $this->log(
            $action,
            json_encode($data),
            'BloodInventory',
            $inventoryId,
            $actionType
        );
    }

    /**
     * Log user activity
     */
    public function logUserActivity(string $action, ?int $userId = null, array $data = []): void
    {
        $actionType = $this->extractActionType($action);
        
        $this->log(
            $action,
            json_encode($data),
            'User',
            $userId,
            $actionType
        );
    }

    /**
     * Log authentication events
     */
    public function logLogin(User $user): void
    {
        $this->log(
            sprintf('User %s logged in', $user->getUsername()),
            json_encode(['username' => $user->getUsername()]),
            'User',
            $user->getId(),
            'login'
        );
    }

    /**
     * Log logout events
     */
    public function logLogout(?User $user = null): void
    {
        if (!$user) {
            $user = $this->security->getUser();
        }

        if ($user instanceof User) {
            $this->log(
                sprintf('User %s logged out', $user->getUsername()),
                json_encode(['username' => $user->getUsername()]),
                'User',
                $user->getId(),
                'logout'
            );
        }
    }

    /**
     * Extract action type from action string
     */
    private function extractActionType(string $action): string
    {
        $action = strtolower($action);
        
        if (str_contains($action, 'added') || str_contains($action, 'created')) {
            return 'create';
        }
        
        if (str_contains($action, 'updated') || str_contains($action, 'edited')) {
            return 'update';
        }
        
        if (str_contains($action, 'deleted') || str_contains($action, 'removed')) {
            return 'delete';
        }
        
        if (str_contains($action, 'viewed') || str_contains($action, 'accessed')) {
            return 'view';
        }
        
        if (str_contains($action, 'login')) {
            return 'login';
        }
        
        if (str_contains($action, 'logout')) {
            return 'logout';
        }
        
        return 'other';
    }

    /**
     * Get recent activities
     */
    public function getRecentActivities(int $limit = 20): array
    {
        return $this->entityManager
            ->getRepository(ActivityLog::class)
            ->findRecent($limit);
    }

    /**
     * Get user activities
     */
    public function getUserActivities(User $user, int $limit = 50): array
    {
        return $this->entityManager
            ->getRepository(ActivityLog::class)
            ->findByUser($user, $limit);
    }
}