<?php

namespace App\Entity;

use App\Repository\SearchHistoryRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;

#[ORM\Entity(repositoryClass: SearchHistoryRepository::class)]
#[ORM\HasLifecycleCallbacks]
class SearchHistory
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['search_history:read'])]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $user = null;

    #[ORM\Column(length: 80, nullable: true)]
    #[Groups(['search_history:read'])]
    private ?string $city = null;

    #[ORM\Column(length: 80, nullable: true)]
    #[Groups(['search_history:read'])]
    private ?string $country = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['search_history:read'])]
    private ?float $minPrice = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['search_history:read'])]
    private ?float $maxPrice = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['search_history:read'])]
    private ?int $minBedrooms = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['search_history:read'])]
    private ?float $minFloorArea = null;

    #[ORM\Column(type: 'json', nullable: true)]
    #[Groups(['search_history:read'])]
    private ?array $amenities = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): self
    {
        $this->user = $user;
        return $this;
    }

    public function getCity(): ?string
    {
        return $this->city;
    }

    public function setCity(?string $city): self
    {
        $this->city = $city;
        return $this;
    }

    public function getCountry(): ?string
    {
        return $this->country;
    }

    public function setCountry(?string $country): self
    {
        $this->country = $country;
        return $this;
    }

    public function getMinPrice(): ?float
    {
        return $this->minPrice;
    }

    public function setMinPrice(?float $minPrice): self
    {
        $this->minPrice = $minPrice;
        return $this;
    }

    public function getMaxPrice(): ?float
    {
        return $this->maxPrice;
    }

    public function setMaxPrice(?float $maxPrice): self
    {
        $this->maxPrice = $maxPrice;
        return $this;
    }

    public function getMinBedrooms(): ?int
    {
        return $this->minBedrooms;
    }

    public function setMinBedrooms(?int $minBedrooms): self
    {
        $this->minBedrooms = $minBedrooms;
        return $this;
    }

    public function getMinFloorArea(): ?float
    {
        return $this->minFloorArea;
    }

    public function setMinFloorArea(?float $minFloorArea): self
    {
        $this->minFloorArea = $minFloorArea;
        return $this;
    }

    /**
     * @return array<string>|null
     */
    public function getAmenities(): ?array
    {
        return $this->amenities;
    }

    /**
     * @param array<string>|null $amenities
     */
    public function setAmenities(?array $amenities): self
    {
        $this->amenities = $amenities;
        return $this;
    }
}

