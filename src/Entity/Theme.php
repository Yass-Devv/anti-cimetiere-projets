<?php

namespace App\Entity;

use App\Repository\ThemeRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ThemeRepository::class)]
#[UniqueEntity(fields: ['name'], message: 'Ce thème existe déjà.')]
class Theme
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 50, unique: true)]
    #[Assert\NotBlank(message: 'Le nom du thème est obligatoire.')]
    #[Assert\Length(max: 50)]
    private ?string $name = null;

    #[ORM\Column(length: 7)]
    #[Assert\NotBlank(message: 'La couleur est obligatoire.')]
    #[Assert\CssColor(formats: Assert\CssColor::HEX_LONG, message: 'La couleur doit être au format #RRGGBB.')]
    private ?string $color = '#6C757D';

    /**
     * @var Collection<int, MiniProject>
     */
    #[ORM\OneToMany(targetEntity: MiniProject::class, mappedBy: 'theme')]
    private Collection $miniProjects;

    public function __construct()
    {
        $this->miniProjects = new ArrayCollection();
    }

    public function __toString(): string
    {
        return (string) $this->name;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getColor(): ?string
    {
        return $this->color;
    }

    public function setColor(string $color): static
    {
        $this->color = $color;

        return $this;
    }

    /**
     * @return Collection<int, MiniProject>
     */
    public function getMiniProjects(): Collection
    {
        return $this->miniProjects;
    }

    public function addMiniProject(MiniProject $miniProject): static
    {
        if (!$this->miniProjects->contains($miniProject)) {
            $this->miniProjects->add($miniProject);
            $miniProject->setTheme($this);
        }

        return $this;
    }

    public function removeMiniProject(MiniProject $miniProject): static
    {
        if ($this->miniProjects->removeElement($miniProject)) {
            // set the owning side to null (unless already changed)
            if ($miniProject->getTheme() === $this) {
                $miniProject->setTheme(null);
            }
        }

        return $this;
    }
}
