<?php

namespace App\Entity;

use App\Repository\DonationRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: DonationRepository::class)]
class Donation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'donations')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Donor $donor = null;

    #[ORM\Column(type: Types::DATE_MUTABLE)]
    private ?\DateTimeInterface $donation_date = null;

    #[ORM\Column(length: 200)]
    private ?string $donation_center = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 5, scale: 2)]
    private ?string $units_collected = null;

    #[ORM\Column(length: 50)]
    private ?string $donation_type = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $hemoglobin_level = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $blood_pressure = null;

    #[ORM\Column(nullable: true)]
    private ?int $pulse_rate = null;

    #[ORM\Column(nullable: true)]
    private ?bool $is_urgent = false;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $staff_name = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $notes = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    private ?\DateTimeInterface $created_at = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    private ?\DateTimeInterface $updated_at = null;

    public function __construct()
    {
        $this->created_at = new \DateTime();
        $this->updated_at = new \DateTime();
        $this->is_urgent = false;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDonor(): ?Donor
    {
        return $this->donor;
    }

    public function setDonor(?Donor $donor): static
    {
        $this->donor = $donor;
        return $this;
    }

    public function getDonationDate(): ?\DateTimeInterface
    {
        return $this->donation_date;
    }

    public function setDonationDate(\DateTimeInterface $donation_date): static
    {
        $this->donation_date = $donation_date;
        return $this;
    }

    public function getDonationCenter(): ?string
    {
        return $this->donation_center;
    }

    public function setDonationCenter(string $donation_center): static
    {
        $this->donation_center = $donation_center;
        return $this;
    }

    public function getUnitsCollected(): ?string
    {
        return $this->units_collected;
    }

    public function setUnitsCollected(string $units_collected): static
    {
        $this->units_collected = $units_collected;
        return $this;
    }

    public function getDonationType(): ?string
    {
        return $this->donation_type;
    }

    public function setDonationType(string $donation_type): static
    {
        $this->donation_type = $donation_type;
        return $this;
    }

    public function getHemoglobinLevel(): ?string
    {
        return $this->hemoglobin_level;
    }

    public function setHemoglobinLevel(?string $hemoglobin_level): static
    {
        $this->hemoglobin_level = $hemoglobin_level;
        return $this;
    }

    public function getBloodPressure(): ?string
    {
        return $this->blood_pressure;
    }

    public function setBloodPressure(?string $blood_pressure): static
    {
        $this->blood_pressure = $blood_pressure;
        return $this;
    }

    public function getPulseRate(): ?int
    {
        return $this->pulse_rate;
    }

    public function setPulseRate(?int $pulse_rate): static
    {
        $this->pulse_rate = $pulse_rate;
        return $this;
    }

    public function isUrgent(): ?bool
    {
        return $this->is_urgent;
    }

    public function setIsUrgent(?bool $is_urgent): static
    {
        $this->is_urgent = $is_urgent;
        return $this;
    }

    public function getStaffName(): ?string
    {
        return $this->staff_name;
    }

    public function setStaffName(?string $staff_name): static
    {
        $this->staff_name = $staff_name;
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

    public function getCreatedAt(): ?\DateTimeInterface
    {
        return $this->created_at;
    }

    public function setCreatedAt(\DateTimeInterface $created_at): static
    {
        $this->created_at = $created_at;
        return $this;
    }

    public function getUpdatedAt(): ?\DateTimeInterface
    {
        return $this->updated_at;
    }

    public function setUpdatedAt(\DateTimeInterface $updated_at): static
    {
        $this->updated_at = $updated_at;
        return $this;
    }
}