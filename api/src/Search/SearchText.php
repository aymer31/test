<?php

namespace App\Search;

/**
 * Simplifie un texte pour que « yugioh », « Yu-Gi-Oh! » et « YU GI OH » se retrouvent.
 * Accents, majuscules et ponctuation disparaissent ; seuls les espaces séparent les mots.
 */
final class SearchText
{
    public static function normalize(string $text): string
    {
        $text = transliterator_transliterate('Any-Latin; Latin-ASCII; Lower', $text) ?: '';
        $text = preg_replace('/[^\p{L}\p{N}\s]+/u', '', $text) ?? '';

        return trim(preg_replace('/\s+/u', ' ', $text) ?? '');
    }

    /** @return list<string> */
    public static function terms(string $query): array
    {
        $normalized = self::normalize($query);

        return '' === $normalized ? [] : array_values(array_unique(explode(' ', $normalized)));
    }
}
