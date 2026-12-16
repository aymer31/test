import { Link } from 'react-router-dom';

export function CreateScreen() {
  return (
    <main className="page notice">
      <h1>Créer un tournoi</h1>
      <p>La création n’est pas encore disponible. Elle se fera en trois onglets : informations, règles, tableau.</p>
      <Link className="button" to="/">Chercher un tournoi</Link>
    </main>
  );
}
