import type { TournamentSummary } from '../api/client';

export const statusLabels: Record<TournamentSummary['status'], string> = {
  open: 'Inscriptions ouvertes',
  ready: 'Inscriptions closes',
  running: 'En cours',
  finished: 'Terminé',
  cancelled: 'Annulé',
};

export const accessLabels: Record<TournamentSummary['access'], string> = {
  free: 'Entrée libre',
  whitelist: 'Liste blanche',
};
