<?php

namespace App\Entity;

use App\Repository\ConversationRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ConversationRepository::class)]
#[ORM\HasLifecycleCallbacks]
class Conversation
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private User $participant1;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private User $participant2;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true)]
    private ?Property $property = null;

    #[ORM\OneToMany(mappedBy: 'conversation', targetEntity: Message::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['createdAt' => 'ASC'])]
    private Collection $messages;

    #[ORM\Column]
    private bool $archived = false;

    public function __construct()
    {
        $this->messages = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getParticipant1(): User
    {
        return $this->participant1;
    }

    public function setParticipant1(User $participant1): self
    {
        $this->participant1 = $participant1;
        return $this;
    }

    public function getParticipant2(): User
    {
        return $this->participant2;
    }

    public function setParticipant2(User $participant2): self
    {
        $this->participant2 = $participant2;
        return $this;
    }

    public function getProperty(): ?Property
    {
        return $this->property;
    }

    public function setProperty(?Property $property): self
    {
        $this->property = $property;
        return $this;
    }

    /**
     * @return Collection<int, Message>
     */
    public function getMessages(): Collection
    {
        return $this->messages;
    }

    public function addMessage(Message $message): self
    {
        if (!$this->messages->contains($message)) {
            $this->messages->add($message);
            $message->setConversation($this);
        }

        return $this;
    }

    public function removeMessage(Message $message): self
    {
        if ($this->messages->removeElement($message)) {
            if ($message->getConversation() === $this) {
                $message->setConversation(null);
            }
        }

        return $this;
    }

    public function getOtherParticipant(User $currentUser): ?User
    {
        if (!$this->participant1 || !$this->participant2) {
            return null;
        }
        
        return $this->participant1->getId() === $currentUser->getId() 
            ? $this->participant2 
            : $this->participant1;
    }

    public function isArchived(): bool
    {
        return $this->archived;
    }

    public function setArchived(bool $archived): self
    {
        $this->archived = $archived;
        return $this;
    }

    public function getUnreadCount(User $user): int
    {
        $count = 0;
        foreach ($this->messages as $message) {
            if (!$message->isRead() && $message->getSender()->getId() !== $user->getId()) {
                $count++;
            }
        }
        return $count;
    }

    public function getLastMessage(): ?Message
    {
        return $this->messages->last() ?: null;
    }
}

