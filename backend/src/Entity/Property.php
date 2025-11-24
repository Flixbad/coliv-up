<?php

namespace App\Entity;

use App\Repository\PropertyRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;

#[ORM\Entity(repositoryClass: PropertyRepository::class)]
#[ORM\HasLifecycleCallbacks]
class Property
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['property:read', 'unit:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 140)]
    #[Groups(['property:read', 'property:write', 'booking:read'])]
    private string $name = '';

    #[ORM\Column(length: 160, unique: true)]
    #[Groups(['property:read'])]
    private string $slug = '';

    #[ORM\Column(type: 'text')]
    #[Groups(['property:read', 'property:write'])]
    private string $description = '';

    #[ORM\Column(length: 255)]
    #[Groups(['property:read', 'property:write'])]
    private string $address = '';

    #[ORM\Column(length: 80)]
    #[Groups(['property:read', 'property:write'])]
    private string $city = '';

    #[ORM\Column(length: 80)]
    #[Groups(['property:read', 'property:write'])]
    private string $country = '';

    #[ORM\Column(nullable: true)]
    #[Groups(['property:read', 'property:write'])]
    private ?float $latitude = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['property:read', 'property:write'])]
    private ?float $longitude = null;

    #[ORM\Column]
    #[Groups(['property:read', 'property:write'])]
    private int $maxOccupancy = 1;

    #[ORM\Column(type: 'json')]
    #[Groups(['property:read', 'property:write'])]
    private array $amenities = [];

    #[ORM\Column(type: 'json')]
    #[Groups(['property:read', 'property:write'])]
    private array $photos = [];

    /**
     * @var Collection<int, Unit>
     */
    #[ORM\OneToMany(mappedBy: 'property', targetEntity: Unit::class, cascade: ['persist'], orphanRemoval: true)]
    #[Groups(['property:read'])]
    private Collection $units;

    #[ORM\OneToMany(mappedBy: 'property', targetEntity: Review::class, cascade: ['persist'], orphanRemoval: true)]
    private Collection $reviews;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: true)]
    #[Groups(['property:read', 'property:write'])]
    private ?User $owner = null;

    public function __construct()
    {
        $this->units = new ArrayCollection();
        $this->reviews = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): self
    {
        $this->name = $name;

        return $this;
    }

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function setSlug(string $slug): self
    {
        $this->slug = $slug;

        return $this;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function setDescription(string $description): self
    {
        $this->description = $description;

        return $this;
    }

    public function getAddress(): string
    {
        return $this->address;
    }

    public function setAddress(string $address): self
    {
        $this->address = $address;

        return $this;
    }

    public function getCity(): string
    {
        return $this->city;
    }

    public function setCity(string $city): self
    {
        $this->city = $city;

        return $this;
    }

    public function getCountry(): string
    {
        return $this->country;
    }

    public function setCountry(string $country): self
    {
        $this->country = $country;

        return $this;
    }

    public function getLatitude(): ?float
    {
        return $this->latitude;
    }

    public function setLatitude(?float $latitude): self
    {
        $this->latitude = $latitude;

        return $this;
    }

    public function getLongitude(): ?float
    {
        return $this->longitude;
    }

    public function setLongitude(?float $longitude): self
    {
        $this->longitude = $longitude;

        return $this;
    }

    public function getMaxOccupancy(): int
    {
        return $this->maxOccupancy;
    }

    public function setMaxOccupancy(int $maxOccupancy): self
    {
        $this->maxOccupancy = $maxOccupancy;

        return $this;
    }

    public function getAmenities(): array
    {
        return $this->amenities;
    }

    public function setAmenities(array $amenities): self
    {
        $this->amenities = $amenities;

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

    /**
     * @return Collection<int, Unit>
     */
    public function getUnits(): Collection
    {
        return $this->units;
    }

    public function getOwner(): ?User
    {
        return $this->owner;
    }

    public function setOwner(?User $owner): self
    {
        $this->owner = $owner;

        return $this;
    }

    public function getAvailableUnitsCount(): int
    {
        $count = 0;
        foreach ($this->units as $unit) {
            if ($unit->getStatus() === 'available') {
                $count++;
            }
        }
        return $count;
    }

    public function getTotalCapacity(): int
    {
        $capacity = 0;
        foreach ($this->units as $unit) {
            if ($unit->getStatus() === 'available') {
                $capacity += $unit->getBedrooms();
            }
        }
        return $capacity;
    }

    public function isAvailable(): bool
    {
        return $this->getAvailableUnitsCount() > 0;
    }

    /**
     * @return Collection<int, Review>
     */
    public function getReviews(): Collection
    {
        return $this->reviews;
    }

    /**
     * Récupère uniquement les avis approuvés
     */
    public function getApprovedReviews(): Collection
    {
        return $this->reviews->filter(fn(Review $review) => $review->isApproved());
    }

    /**
     * Calcule la note moyenne des avis approuvés
     */
    public function getAverageRating(): float
    {
        $approvedReviews = $this->getApprovedReviews();
        if ($approvedReviews->isEmpty()) {
            return 0.0;
        }

        $total = 0;
        foreach ($approvedReviews as $review) {
            $total += (float)$review->getRating();
        }

        return round($total / $approvedReviews->count(), 2);
    }

    /**
     * Compte le nombre d'avis approuvés
     */
    public function getReviewsCount(): int
    {
        return $this->getApprovedReviews()->count();
    }
}

