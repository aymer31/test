<?php

namespace App\Command;

use App\Entity\Game;
use App\Entity\Tournament;
use App\Enum\TournamentAccess;
use App\Enum\TournamentStatus;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\When;

#[When('dev')]
#[When('test')]
#[AsCommand('app:demo:load', 'Remplit une base vide avec des tournois fictifs (développement seulement)')]
final readonly class LoadDemoCommand
{
    /** nom, jeu, thème, plateforme, jours, heure, joueurs, accès, état */
    private const ROWS = [
        ['Coupe du Dragon Blanc', 'yu-gi-oh', 'standard', 'master-duel', 0, 14, 32, 'free', 'running'],
        ['Nocturne Pikachu', 'pokemon', 'standard', 'tcg-live', 0, 15, 16, 'whitelist', 'running'],
        ['Duel du midi', 'yu-gi-oh', 'illimite', 'duel-links', 1, 12, 8, 'free', 'ready'],
        ['Coupe d\'hiver', 'pokemon', 'toutes-extensions', 'presentiel', 1, 14, 64, 'free', 'open'],
        ['Pauper du mercredi', 'magic', 'pauper', 'mtgo', 1, 20, 16, 'free', 'open'],
        ['Arène des débutants', 'magic', 'standard', 'arena', 2, 18, 32, 'free', 'open'],
        ['Ligue des Duellistes, étape 3', 'yu-gi-oh', 'standard', 'master-duel', 2, 21, 16, 'whitelist', 'ready'],
        ['Pocket express', 'pokemon', 'standard', 'tcg-pocket', 3, 19, 8, 'free', 'open'],
        ['Modern entre amis', 'magic', 'modern', 'presentiel', 4, 10, 16, 'whitelist', 'open'],
        ['Tournoi des champions de quartier', 'pokemon', 'etendu', 'presentiel', 4, 13, 32, 'free', 'open'],
        ['Samedi Duel Links', 'yu-gi-oh', 'standard', 'duel-links', 4, 16, 64, 'free', 'open'],
        ['Commander à quatre', 'magic', 'commander', 'presentiel', 5, 14, 24, 'free', 'open'],
        ['Défi sans limites', 'yu-gi-oh', 'illimite', 'presentiel', 5, 15, 16, 'free', 'open'],
        ['Open Master Duel', 'yu-gi-oh', 'standard', 'master-duel', 7, 20, 128, 'free', 'open'],
        ['Réveillon des dresseurs', 'pokemon', 'toutes-extensions', 'tcg-live', 9, 18, 32, 'whitelist', 'open'],
        ['Arena du dimanche', 'magic', 'standard', 'arena', 12, 17, 64, 'free', 'open'],
        ['Coupe du Nouvel An', 'yu-gi-oh', 'standard', 'presentiel', 18, 14, 64, 'free', 'open'],
        ['Galar contre Kanto', 'pokemon', 'etendu', 'tcg-live', 20, 20, 16, 'free', 'open'],
        ['Modern, manche d\'hiver', 'magic', 'modern', 'mtgo', 22, 19, 32, 'whitelist', 'open'],
        ['Duel Links, spécial vitesse', 'yu-gi-oh', 'illimite', 'duel-links', 25, 21, 16, 'free', 'open'],
        ['Finale régionale amateur', 'pokemon', 'standard', 'presentiel', 32, 10, 128, 'whitelist', 'open'],
        ['Pauper, grande soirée', 'magic', 'pauper', 'presentiel', 39, 19, 32, 'free', 'open'],
        ['Coupe de novembre', 'yu-gi-oh', 'standard', 'master-duel', -24, 20, 32, 'free', 'finished'],
        ['Premier tournoi Pocket', 'pokemon', 'standard', 'tcg-pocket', -31, 18, 16, 'free', 'finished'],
        ['Rentrée Commander', 'magic', 'commander', 'presentiel', -75, 14, 24, 'whitelist', 'finished'],
        ['Brouillon invisible', 'magic', 'modern', 'arena', 6, 18, 16, 'free', 'draft'],
        ['Tournoi annulé', 'pokemon', 'standard', 'presentiel', 8, 14, 16, 'free', 'cancelled'],
    ];

    public function __construct(private EntityManagerInterface $em)
    {
    }

    public function __invoke(SymfonyStyle $io): int
    {
        if ($this->em->getRepository(Tournament::class)->count() > 0) {
            $io->note('La base contient déjà des tournois : rien n\'a été ajouté.');

            return Command::SUCCESS;
        }

        $games = [];
        foreach ($this->em->getRepository(Game::class)->findAll() as $game) {
            $games[$game->getSlug()] = $game;
        }
        if (!$games) {
            $io->error('Importez d\'abord les jeux : php bin/console app:catalog:import');

            return Command::FAILURE;
        }

        $today = new \DateTimeImmutable('today', new \DateTimeZone('Europe/Paris'));
        foreach (self::ROWS as [$name, $slug, $theme, $platform, $days, $hour, $players, $access, $status]) {
            $game = $games[$slug];
            $tournament = new Tournament(
                $name,
                $game,
                $game->theme($theme)->name,
                $game->platform($platform)->name,
                $platform,
                $today->modify("$days days")->setTime($hour, 0),
                $players,
                TournamentAccess::from($access),
            );
            $tournament->status = TournamentStatus::from($status);
            $tournament->presentation = 'Tournoi fictif, créé pour essayer l\'application.';
            $tournament->rules = "Les matchs se jouent en deux manches gagnantes.\nUn joueur absent après 10 minutes perd par forfait.\nL'organisateur tranche les litiges.";
            $tournament->deckListRequired = 'whitelist' === $access;
            $this->em->persist($tournament);
        }
        $this->em->flush();
        $io->success(\sprintf('%d tournois fictifs ajoutés.', \count(self::ROWS)));

        return Command::SUCCESS;
    }
}
