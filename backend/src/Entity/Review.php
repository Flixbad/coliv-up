<?php

namespace App\Entity;

use App\Repository\ReviewRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;

#[ORM\Entity(repositoryClass: ReviewRepository::class)]
#[ORM\HasLifecycleCallbacks]
class Review
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['review:read'])]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['review:read', 'review:write'])]
    private Property $property;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['review:read', 'review:write'])]
    private User $tenant;

    #[ORM\Column(type: 'decimal', precision: 3, scale: 2)]
    #[Groups(['review:read', 'review:write'])]
    private string $rating = '0.00'; // Note globale (0-5)

    #[ORM\Column(type: 'decimal', precision: 3, scale: 2)]
    #[Groups(['review:read', 'review:write'])]
    private string $cleanlinessRating = '0.00'; // Propreté (0-5)

    #[ORM\Column(type: 'decimal', precision: 3, scale: 2)]
    #[Groups(['review:read', 'review:write'])]
    private string $locationRating = '0.00'; // Emplacement (0-5)

    #[ORM\Column(type: 'decimal', precision: 3, scale: 2)]
    #[Groups(['review:read', 'review:write'])]
    private string $valueRating = '0.00'; // Rapport qualité/prix (0-5)

    #[ORM\Column(type: 'text')]
    #[Groups(['review:read', 'review:write'])]
    private string $comment = '';

    #[ORM\Column(type: 'json', nullable: true)]
    #[Groups(['review:read', 'review:write'])]
    private ?array $photos = null;

    #[ORM\Column(type: 'text', nullable: true)]
    #[Groups(['review:read', 'review:write'])]
    private ?string $ownerResponse = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    #[Groups(['review:read'])]
    private ?\DateTimeImmutable $ownerResponseDate = null;

    #[ORM\Column]
    #[Groups(['review:read', 'review:write'])]
    private bool $approved = false;

    public function getId(): ?int
    {
        return $this->id;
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

    public function getTenant(): User
    {
        return $this->tenant;
    }

    public function setTenant(User $tenant): self
    {
        $this->tenant = $tenant;
        return $this;
    }

    public function getRating(): string
    {
        return $this->rating;
    }

    public function setRating(string $rating): self
    {
        $this->rating = $rating;
        return $this;
    }

    public function getCleanlinessRating(): string
    {
        return $this->cleanlinessRating;
    }

    public function setCleanlinessRating(string $cleanlinessRating): self
    {
        $this->cleanlinessRating = $cleanlinessRating;
        return $this;
    }

    public function getLocationRating(): string
    {
        return $this->locationRating;
    }

    public function setLocationRating(string $locationRating): self
    {
        $this->locationRating = $locationRating;
        return $this;
    }

    public function getValueRating(): string
    {
        return $this->valueRating;
    }

    public function setValueRating(string $valueRating): self
    {
        $this->valueRating = $valueRating;
        return $this;
    }

    public function getComment(): string
    {
        return $this->comment;
    }

    public function setComment(string $comment): self
    {
        $this->comment = $comment;
        return $this;
    }

    public function getPhotos(): ?array
    {
        return $this->photos;
    }

    public function setPhotos(?array $photos): self
    {
        $this->photos = $photos;
        return $this;
    }

    public function getOwnerResponse(): ?string
    {
        return $this->ownerResponse;
    }

    public function setOwnerResponse(?string $ownerResponse): self
    {
        $this->ownerResponse = $ownerResponse;
        if ($ownerResponse !== null && $this->ownerResponseDate === null) {
            $this->ownerResponseDate = new \DateTimeImmutable();
        }
        return $this;
    }

    public function getOwnerResponseDate(): ?\DateTimeImmutable
    {
        return $this->ownerResponseDate;
    }

    public function setOwnerResponseDate(?\DateTimeImmutable $ownerResponseDate): self
    {
        $this->ownerResponseDate = $ownerResponseDate;
        return $this;
    }

    public function isApproved(): bool
    {
        return $this->approved;
    }

    public function setApproved(bool $approved): self
    {
        $this->approved = $approved;
        return $this;
    }

    /**
     * Calcule la note moyenne globale
     */
    public function calculateAverageRating(): float
    {
        return (
            (float)$this->cleanlinessRating +
            (float)$this->locationRating +
            (float)$this->valueRating
        ) / 3;
    }
}
