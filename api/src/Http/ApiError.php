<?php

namespace App\Http;

use Symfony\Component\HttpKernel\Exception\HttpException;

/** Erreur prévue, renvoyée au client avec un code stable et les champs concernés. */
final class ApiError extends HttpException
{
    /** @param array<string, string> $fields */
    public function __construct(
        int $status,
        public readonly string $errorCode,
        string $message,
        public readonly array $fields = [],
    ) {
        parent::__construct($status, $message);
    }
}
