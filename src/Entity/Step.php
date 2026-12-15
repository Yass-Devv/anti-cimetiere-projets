<?php

namespace App\Entity;

use App\Enum\StepStatus;
use App\Repository\StepRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: StepRepository::class)]
class Step
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 150)]
    #[Assert\NotBlank(message: 'Le titre de l\'étape est obligatoire.')]
    #[Assert\Length(max: 150)]
    private ?string $title = null;

    #[ORM\Column]
    #[Assert\NotNull]
    #[Assert\PositiveOrZero(message: 'L\'ordre doit être un nombre positif.')]
    private ?int $position = 0;

    #[ORM\Column(enumType: StepStatus::class)]
    #[Assert\NotNull]
    private ?StepStatus $status = StepStatus::Todo;

    #[ORM\ManyToOne(inversedBy: 'steps')]
    #[ORM\JoinColumn(nullable: false)]
    private ?MiniProject $miniProject = null;

    public function __toString(): string
    {
        return (string) $this->title;
    }

    public function isDone(): bool
    {
        return StepStatus::Done === $this->status;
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

    public function getPosition(): ?int
    {
        return $this->position;
    }

    public function setPosition(int $position): static
    {
        $this->position = $position;

        return $this;
    }

    public function getStatus(): ?StepStatus
    {
        return $this->status;
    }

    public function setStatus(StepStatus $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function getMiniProject(): ?MiniProject
    {
        return $this->miniProject;
    }

    public function setMiniProject(?MiniProject $miniProject): static
    {
        $this->miniProject = $miniProject;

        return $this;
    }
}
