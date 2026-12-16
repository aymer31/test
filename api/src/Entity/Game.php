<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Game
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    /** @var Collection<int, Theme> */
    #[ORM\OneToMany(targetEntity: Theme::class, mappedBy: 'game', cascade: ['persist'])]
    #[ORM\OrderBy(['id' => 'ASC'])]
    private Collection $themes;

    /** @var Collection<int, Platform> */
    #[ORM\OneToMany(targetEntity: Platform::class, mappedBy: 'game', cascade: ['persist'])]
    #[ORM\OrderBy(['id' => 'ASC'])]
    private Collection $platforms;

    public function __construct(
        #[ORM\Column(length: 50, unique: true)]
        private string $slug,
        #[ORM\Column(length: 80)]
        public string $name,
    ) {
        $this->themes = new ArrayCollection();
        $this->platforms = new ArrayCollection();
    }

    public function getSlug(): string
    {
        return $this->slug;
    }

    /** @return Collection<int, Theme> */
    public function getThemes(): Collection
    {
        return $this->themes;
    }

    /** @return Collection<int, Platform> */
    public function getPlatforms(): Collection
    {
        return $this->platforms;
    }

    public function theme(string $slug): ?Theme
    {
        return $this->themes->findFirst(fn (int $i, Theme $t) => $t->getSlug() === $slug);
    }

    public function platform(string $slug): ?Platform
    {
        return $this->platforms->findFirst(fn (int $i, Platform $p) => $p->getSlug() === $slug);
    }
}
