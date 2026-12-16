import { useCallback, useEffect, useState } from 'react';
import { ApiError } from '../api/client';

interface State<T> {
  data?: T;
  error?: ApiError;
  loading: boolean;
}

/**
 * Charge des données et annule la requête précédente quand `load` change.
 * Les anciennes données restent affichées pendant le chargement suivant.
 * `load` doit être stable (useCallback ou fonction de module).
 */
export function useLoad<T>(load: (signal: AbortSignal) => Promise<T>) {
  const [state, setState] = useState<State<T>>({ loading: true });
  const [attempt, setAttempt] = useState(0);

  useEffect(() => {
    const controller = new AbortController();
    setState((previous) => ({ data: previous.data, loading: true }));
    load(controller.signal).then(
      (data) => {
        if (!controller.signal.aborted) setState({ data, loading: false });
      },
      (error: unknown) => {
        if (controller.signal.aborted) return;
        setState({
          loading: false,
          error: error instanceof ApiError ? error : new ApiError(0, 'unknown', 'Un problème est survenu. Réessayez.'),
        });
      },
    );
    return () => controller.abort();
  }, [load, attempt]);

  const retry = useCallback(() => setAttempt((n) => n + 1), []);
  return { ...state, retry };
}
