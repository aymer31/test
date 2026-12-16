<?php

namespace App\Enum;

enum TournamentAccess: string
{
    case Free = 'free';
    case Whitelist = 'whitelist';
}
