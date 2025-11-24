<?php

namespace App\Entity;

use App\Enum\BookingStatus;
use App\Repository\BookingRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;

#[ORM\Entity(repositoryClass: BookingRepository::class)]
#[ORM\HasLifecycleCallbacks]
class Booking
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['booking:read', 'payment:read'])]
    private ?int $id = null;

    #[ORM\Column(type: 'datetime_immutable')]
    #[Groups(['booking:read', 'booking:write'])]
    private \DateTimeImmutable $startDate;

    #[ORM\Column(type: 'datetime_immutable')]
    #[Groups(['booking:read', 'booking:write'])]
    private \DateTimeImmutable $endDate;

    #[ORM\Column]
    #[Groups(['booking:read', 'booking:write'])]
    private int $occupants = 1;

    #[ORM\Column(type: 'text', nullable: true)]
    #[Groups(['booking:read', 'booking:write'])]
    private ?string $notes = null;

    #[ORM\Column(enumType: BookingStatus::class)]
    #[Groups(['booking:read'])]
    private BookingStatus $status = BookingStatus::Pending;

    #[ORM\ManyToOne(inversedBy: 'bookings')]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['booking:read'])]
    private User $tenant;

    #[ORM\ManyToOne(inversedBy: 'bookings')]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['booking:read', 'booking:write'])]
    private Unit $unit;

    #[ORM\OneToOne(mappedBy: 'booking', cascade: ['persist', 'remove'])]
    #[Groups(['booking:read'])]
    private ?Payment $payment = null;

    public static function create(
        User $tenant,
        Unit $unit,
        \DateTimeImmutable $start,
        \DateTimeImmutable $end,
        int $occupants,
        ?string $notes
    ): self {
        $booking = new self();
        $booking->tenant = $tenant;
        $booking->unit = $unit;
        $booking->startDate = $start;
        $booking->endDate = $end;
        $booking->occupants = $occupants;
        $booking->notes = $notes;

        return $booking;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getStartDate(): \DateTimeImmutable
    {
        return $this->startDate;
    }

    public function setStartDate(\DateTimeImmutable $startDate): self
    {
        $this->startDate = $startDate;

        return $this;
    }

    public function getEndDate(): \DateTimeImmutable
    {
        return $this->endDate;
    }

    public function setEndDate(\DateTimeImmutable $endDate): self
    {
        $this->endDate = $endDate;

        return $this;
    }

    public function getOccupants(): int
    {
        return $this->occupants;
    }

    public function setOccupants(int $occupants): self
    {
        $this->occupants = $occupants;

        return $this;
    }

    public function getNotes(): ?string
    {
        return $this->notes;
    }

    public function setNotes(?string $notes): self
    {
        $this->notes = $notes;

        return $this;
    }

    public function getStatus(): BookingStatus
    {
        return $this->status;
    }

    public function setStatus(BookingStatus $status): self
    {
        $this->status = $status;

        return $this;
    }

    public function getTenant(): User
    {
        return $this->tenant;
    }

    public function setTenant(User $tenant): self
    {
        $this->tenant = $tenant;

        return $this;
    }

    public function getUnit(): Unit
    {
        return $this->unit;
    }

    public function setUnit(Unit $unit): self
    {
        $this->unit = $unit;

        return $this;
    }

    public function getPayment(): ?Payment
    {
        return $this->payment;
    }

    public function setPayment(?Payment $payment): self
    {
        $this->payment = $payment;

        return $this;
    }
}

