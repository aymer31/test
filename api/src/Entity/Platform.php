<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\UniqueConstraint(name: 'platform_game_slug', columns: ['game_id', 'slug'])]
class Platform
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    public function __construct(
        #[ORM\ManyToOne(inversedBy: 'platforms')]
        #[ORM\JoinColumn(nullable: false)]
        private Game $game,
        #[ORM\Column(length: 50)]
        private string $slug,
        #[ORM\Column(length: 80)]
        public string $name,
    ) {
        $game->getPlatforms()->add($this);
    }

    public function getSlug(): string
    {
        return $this->slug;
    }
}
