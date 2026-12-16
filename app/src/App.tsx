import { Link, NavLink, Route, Routes } from 'react-router-dom';
import { CreateScreen } from './screens/CreateScreen';
import { HomeScreen } from './screens/HomeScreen';
import { TournamentScreen } from './screens/TournamentScreen';

export function App() {
  return (
    <>
      <nav className="tabs" aria-label="Navigation principale">
        <NavLink to="/" end>Accueil</NavLink>
        <NavLink to="/creation">Création</NavLink>
      </nav>
      <Routes>
        <Route path="/" element={<HomeScreen />} />
        <Route path="/creation" element={<CreateScreen />} />
        <Route path="/tournois/:id" element={<TournamentScreen />} />
        <Route
          path="*"
          element={
            <main className="page notice">
              <h1>Page introuvable</h1>
              <p>Cette adresse ne correspond à aucune page.</p>
              <Link className="button" to="/">Chercher un tournoi</Link>
            </main>
          }
        />
      </Routes>
    </>
  );
}
