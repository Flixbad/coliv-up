<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiFilter;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use App\Repository\UnitRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use ApiPlatform\Doctrine\Orm\Filter\SearchFilter;

#[ORM\Entity(repositoryClass: UnitRepository::class)]
#[ORM\HasLifecycleCallbacks]
#[ApiResource(
    operations: [
        new Get(normalizationContext: ['groups' => ['unit:read']]),
        new GetCollection(normalizationContext: ['groups' => ['unit:read']]),
    ],
    normalizationContext: ['groups' => ['unit:read']],
    denormalizationContext: ['groups' => ['unit:write']],
)]
#[ApiFilter(SearchFilter::class, properties: ['property' => 'exact', 'status' => 'exact'])]
class Unit
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['unit:read', 'property:read', 'booking:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 80)]
    #[Groups(['unit:read', 'unit:write', 'property:read', 'booking:read'])]
    private string $label = '';

    #[ORM\Column]
    #[Groups(['unit:read', 'unit:write'])]
    private float $floorArea = 0.0;

    #[ORM\Column]
    #[Groups(['unit:read', 'unit:write'])]
    private int $bedrooms = 1;

    #[ORM\Column]
    #[Groups(['unit:read', 'unit:write'])]
    private int $bathrooms = 1;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    #[Groups(['unit:read', 'unit:write', 'booking:read'])]
    private string $monthlyRent = '0.00';

    #[ORM\Column(length: 30)]
    #[Groups(['unit:read', 'unit:write'])]
    private string $status = 'available';

    #[ORM\Column(type: 'json')]
    #[Groups(['unit:read', 'unit:write'])]
    private array $photos = [];

    #[ORM\ManyToOne(inversedBy: 'units')]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['unit:read', 'unit:write', 'booking:read'])]
    private Property $property;

    /**
     * @var Collection<int, Booking>
     */
    #[ORM\OneToMany(mappedBy: 'unit', targetEntity: Booking::class)]
    private Collection $bookings;

    public function __construct()
    {
        $this->bookings = new ArrayCollection();
    }

    // getters/setters...

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    public function setLabel(string $label): self
    {
        $this->label = $label;

        return $this;
    }

    public function getFloorArea(): float
    {
        return $this->floorArea;
    }

    public function setFloorArea(float $floorArea): self
    {
        $this->floorArea = $floorArea;

        return $this;
    }

    public function getBedrooms(): int
    {
        return $this->bedrooms;
    }

    public function setBedrooms(int $bedrooms): self
    {
        $this->bedrooms = $bedrooms;

        return $this;
    }

    public function getBathrooms(): int
    {
        return $this->bathrooms;
    }

    public function setBathrooms(int $bathrooms): self
    {
        $this->bathrooms = $bathrooms;

        return $this;
    }

    public function getMonthlyRent(): string
    {
        return $this->monthlyRent;
    }

    public function setMonthlyRent(string $monthlyRent): self
    {
        $this->monthlyRent = $monthlyRent;

        return $this;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): self
    {
        $this->status = $status;

        return $this;
    }

    public function getPhotos(): array
    {
        return $this->photos;
    }

    public function setPhotos(array $photos): self
    {
        $this->photos = $photos;

        return $this;
    }

    public function getProperty(): Property
    {
        return $this->property;
    }

    public function setProperty(Property $property): self
    {
        $this->property = $property;

        return $this;
    }

    /**
     * @return Collection<int, Booking>
     */
    public function getBookings(): Collection
    {
        return $this->bookings;
    }
}

