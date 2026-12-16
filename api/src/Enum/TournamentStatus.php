<?php

namespace App\Enum;

enum TournamentStatus: string
{
    case Draft = 'draft';
    case Open = 'open';
    case Ready = 'ready';
    case Running = 'running';
    case Finished = 'finished';
    case Cancelled = 'cancelled';

    /** États visibles sur l'accueil : tout ce qui est publié et non terminé. */
    public const ACTIVE = [self::Open, self::Ready, self::Running];
}
