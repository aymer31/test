<?php

namespace App\Catalog;

use App\Entity\Game;
use App\Entity\Platform;
use App\Entity\Theme;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Yaml\Yaml;

/** Copie data/games.yaml en base. Ajoute et renomme, ne supprime jamais. */
final readonly class CatalogImporter
{
    public function __construct(private EntityManagerInterface $em, private string $file)
    {
    }

    /** @return int nombre de jeux lus */
    public function import(): int
    {
        $catalog = Yaml::parseFile($this->file);

        foreach ($catalog as $slug => $data) {
            $game = $this->em->getRepository(Game::class)->findOneBy(['slug' => $slug])
                ?? new Game($slug, $data['name']);
            $game->name = $data['name'];

            foreach ($data['themes'] as $key => $name) {
                $theme = $game->theme($key) ?? new Theme($game, $key, $name);
                $theme->name = $name;
            }
            foreach ($data['platforms'] as $key => $name) {
                $platform = $game->platform($key) ?? new Platform($game, $key, $name);
                $platform->name = $name;
            }
            $this->em->persist($game);
        }
        $this->em->flush();

        return \count($catalog);
    }
}
