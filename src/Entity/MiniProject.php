<?php

namespace App\Entity;

use App\Enum\MiniProjectStatus;
use App\Repository\MiniProjectRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: MiniProjectRepository::class)]
#[ORM\HasLifecycleCallbacks]
class MiniProject
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 120)]
    #[Assert\NotBlank(message: 'Le titre est obligatoire.')]
    #[Assert\Length(max: 120)]
    private ?string $title = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank(message: 'Décris l\'objectif final : à quoi ressemble « terminé » ?')]
    private ?string $goal = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'Indique la prochaine action concrète.')]
    #[Assert\Length(max: 255)]
    private ?string $nextAction = null;

    #[ORM\Column(enumType: MiniProjectStatus::class)]
    #[Assert\NotNull]
    private ?MiniProjectStatus $status = MiniProjectStatus::Active;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $updatedAt = null;

    #[ORM\ManyToOne(inversedBy: 'miniProjects')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $owner = null;

    #[ORM\ManyToOne(inversedBy: 'miniProjects')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: 'Choisis un thème.')]
    private ?Theme $theme = null;

    /**
     * @var Collection<int, Step>
     */
    #[ORM\OneToMany(targetEntity: Step::class, mappedBy: 'miniProject', cascade: ['persist'], orphanRemoval: true)]
    #[ORM\OrderBy(['position' => 'ASC'])]
    private Collection $steps;

    /**
     * @var Collection<int, Blocker>
     */
    #[ORM\OneToMany(targetEntity: Blocker::class, mappedBy: 'miniProject', cascade: ['persist'], orphanRemoval: true)]
    #[ORM\OrderBy(['resolved' => 'ASC', 'createdAt' => 'DESC'])]
    private Collection $blockers;

    public function __construct()
    {
        $this->steps = new ArrayCollection();
        $this->blockers = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = $this->createdAt;
    }

    public function __toString(): string
    {
        return (string) $this->title;
    }

    #[ORM\PreUpdate]
    public function touch(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function setTitle(string $title): static
    {
        $this->title = $title;

        return $this;
    }

    public function getGoal(): ?string
    {
        return $this->goal;
    }

    public function setGoal(string $goal): static
    {
        $this->goal = $goal;

        return $this;
    }

    public function getNextAction(): ?string
    {
        return $this->nextAction;
    }

    public function setNextAction(string $nextAction): static
    {
        $this->nextAction = $nextAction;

        return $this;
    }

    public function getStatus(): ?MiniProjectStatus
    {
        return $this->status;
    }

    public function setStatus(MiniProjectStatus $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(\DateTimeImmutable $updatedAt): static
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }

    public function getOwner(): ?User
    {
        return $this->owner;
    }

    public function setOwner(?User $owner): static
    {
        $this->owner = $owner;

        return $this;
    }

    public function getTheme(): ?Theme
    {
        return $this->theme;
    }

    public function setTheme(?Theme $theme): static
    {
        $this->theme = $theme;

        return $this;
    }

    /**
     * @return Collection<int, Step>
     */
    public function getSteps(): Collection
    {
        return $this->steps;
    }

    public function addStep(Step $step): static
    {
        if (!$this->steps->contains($step)) {
            $this->steps->add($step);
            $step->setMiniProject($this);
        }

        return $this;
    }

    public function removeStep(Step $step): static
    {
        if ($this->steps->removeElement($step)) {
            // set the owning side to null (unless already changed)
            if ($step->getMiniProject() === $this) {
                $step->setMiniProject(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Blocker>
     */
    public function getBlockers(): Collection
    {
        return $this->blockers;
    }

    public function addBlocker(Blocker $blocker): static
    {
        if (!$this->blockers->contains($blocker)) {
            $this->blockers->add($blocker);
            $blocker->setMiniProject($this);
        }

        return $this;
    }

    public function removeBlocker(Blocker $blocker): static
    {
        if ($this->blockers->removeElement($blocker)) {
            // set the owning side to null (unless already changed)
            if ($blocker->getMiniProject() === $this) {
                $blocker->setMiniProject(null);
            }
        }

        return $this;
    }
}
