<?php

namespace App\Entity;

use App\Repository\BloodInventoryRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: BloodInventoryRepository::class)]
#[ORM\HasLifecycleCallbacks]
class BloodInventory
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 10)]
    private ?string $blood_type = null;

    #[ORM\Column]
    private ?int $units_available = 0;

    #[ORM\Column(type: Types::DATE_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $expiry_date = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $storage_location = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    private ?\DateTimeInterface $last_updated = null;

    #[ORM\Column(nullable: true)]
    private ?int $critical_level = 10;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $notes = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $status = null;

    public function __construct()
    {
        $this->last_updated = new \DateTime();
        $this->units_available = 0;
        $this->critical_level = 10;
    }

    #[ORM\PrePersist]
    #[ORM\PreUpdate]
    public function updateStatus(): void
    {
        $this->status = $this->calculateStatus();
    }

    private function calculateStatus(): string
    {
        if ($this->units_available <= 0) {
            return 'critical';
        }
        
        if ($this->units_available <= $this->critical_level) {
            return 'critical';
        }
        
        if ($this->units_available <= ($this->critical_level * 2)) {
            return 'low';
        }
        
        return 'good';
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getBloodType(): ?string
    {
        return $this->blood_type;
    }

    public function setBloodType(string $blood_type): static
    {
        $this->blood_type = $blood_type;
        return $this;
    }

    public function getUnitsAvailable(): ?int
    {
        return $this->units_available;
    }

    public function setUnitsAvailable(int $units_available): static
    {
        $this->units_available = $units_available;
        return $this;
    }

    public function getExpiryDate(): ?\DateTimeInterface
    {
        return $this->expiry_date;
    }

    public function setExpiryDate(?\DateTimeInterface $expiry_date): static
    {
        $this->expiry_date = $expiry_date;
        return $this;
    }

    public function getStorageLocation(): ?string
    {
        return $this->storage_location;
    }

    public function setStorageLocation(?string $storage_location): static
    {
        $this->storage_location = $storage_location;
        return $this;
    }

    public function getLastUpdated(): ?\DateTimeInterface
    {
        return $this->last_updated;
    }

    public function setLastUpdated(\DateTimeInterface $last_updated): static
    {
        $this->last_updated = $last_updated;
        return $this;
    }

    public function getCriticalLevel(): ?int
    {
        return $this->critical_level;
    }

    public function setCriticalLevel(?int $critical_level): static
    {
        $this->critical_level = $critical_level;
        return $this;
    }

    public function getNotes(): ?string
    {
        return $this->notes;
    }

    public function setNotes(?string $notes): static
    {
        $this->notes = $notes;
        return $this;
    }

    public function isCritical(): bool
    {
        return $this->units_available <= $this->critical_level;
    }

    public function isExpiringSoon(int $days = 7): bool
    {
        if (!$this->expiry_date) {
            return false;
        }

        $now = new \DateTime();
        $daysUntilExpiry = $now->diff($this->expiry_date)->days;

        return $daysUntilExpiry <= $days;
    }

    public function getDaysUntilExpiry(): ?int
    {
        if (!$this->expiry_date) {
            return null;
        }

        $now = new \DateTime();
        return $now->diff($this->expiry_date)->days;
    }

    public function addUnits(int $units): static
    {
        $this->units_available += $units;
        $this->last_updated = new \DateTime();
        return $this;
    }

    public function removeUnits(int $units): static
    {
        if ($units > $this->units_available) {
            throw new \InvalidArgumentException('Cannot remove more units than available');
        }
        
        $this->units_available -= $units;
        $this->last_updated = new \DateTime();
        return $this;
    }

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function setStatus(?string $status): static
    {
        $this->status = $status;
        return $this;
    }
}