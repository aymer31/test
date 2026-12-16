<?php

namespace App\Tests\Search;

use App\Search\SearchText;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SearchTextTest extends TestCase
{
    #[DataProvider('texts')]
    public function testNormalize(string $text, string $expected): void
    {
        self::assertSame($expected, SearchText::normalize($text));
    }

    public static function texts(): iterable
    {
        yield 'ponctuation' => ['Yu-Gi-Oh!', 'yugioh'];
        yield 'accents' => ['Pokémon Étendu', 'pokemon etendu'];
        yield 'espaces' => ["  Coupe \t d'hiver ", 'coupe dhiver'];
        yield 'jokers SQL' => ['100%_', '100'];
        yield 'vide' => ['!!!', ''];
    }

    public function testTermsAreUnique(): void
    {
        self::assertSame(['duel', 'links'], SearchText::terms('Duel links DUEL'));
        self::assertSame([], SearchText::terms(' - '));
    }
}
