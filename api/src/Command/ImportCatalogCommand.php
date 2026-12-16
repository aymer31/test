<?php

namespace App\Command;

use App\Catalog\CatalogImporter;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand('app:catalog:import', 'Importe les jeux, thèmes et plateformes de data/games.yaml')]
final readonly class ImportCatalogCommand
{
    public function __construct(private CatalogImporter $importer)
    {
    }

    public function __invoke(SymfonyStyle $io): int
    {
        $io->success(\sprintf('%d jeux importés.', $this->importer->import()));

        return Command::SUCCESS;
    }
}
