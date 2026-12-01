# `2026-12-01` — Onglet à l'icône « s » après Recherche : réservations, favoris, offres, partenaires

- **Type** : décision
- **Modifie** : `2026-11-19-contrat-reservations-logements-profil.md` et
  `2026-11-24-partenaires-par-les-membres.md` (où vivent ces liens : plus dans le menu du profil).
- **Question posée** : demande de l'humain, le 2026-12-01 (après l'icône d'onglet « s » préparée sur demande de la
  session principale) : « ajoute cette icône après l'icône de recherche et déplace les menus item Mes réservations,
  mes favoris, mes offres et mes partenaires ».
- **Réponse** :
  - App mobile : un onglet de plus, entre Recherche et Notifications (`src/app/(tabs)/space.tsx`, `SpaceScreen`), à
    l'icône du s à toit du logo (`assets/images/tabIcons/stay-onglet.svg`, trait fin au repos ; `stay-onglet-actif.svg`,
    trait plus épais ouvert), teinté par `expo-image` (`tintColor`) aux couleurs actives et inactives des onglets.
    L'écran affiche, comme le menu du profil, les liens d'un menu servi.
  - Serveur : `GET /api/v1/auth/me/menu/space` (`ProfileMenuService::SPACE`) sert les liens des autres modules
    (`ProfileMenuLinks` : Mes réservations, Mes favoris, Mes offres, Mes partenaires), rangés par groupe comme avant ;
    `GET /api/v1/auth/me/menu` (le profil) ne sert plus que les liens d'Auth. Titre servi : `tabs.space`
    (« Mon espace », « My space », « Mein Bereich »), lu par les lecteurs d'écran (les onglets n'ont pas de libellé).
- **Motif** : la demande ; le contenu de l'onglet reste servi (`.ia/rules/serveur-d-abord.md`) : un module qui
  inscrit un lien dans `ProfileMenuLinks` le voit apparaître dans l'onglet sans nouvelle version de l'app ; l'onglet
  lui-même, demandé par l'humain, est fixé dans l'app comme les autres.
- **Portée** : la barre d'onglets et le menu du profil. Ne couvre pas les listes ouvertes par ces liens
  (inchangées, `/profile/lists/[list]`).
- **Corollaires** :
  - Cinq onglets : Accueil, Recherche, « s », Notifications, Profil.
  - Le nom « Mon espace » est un choix de la session, à changer dans `Modules/Auth/lang/*/mobile.php` sans nouvelle
    version de l'app.
  - Une version de l'app sans cet onglet ne montre plus ces liens nulle part (l'app n'est pas publiée).
- **Tranché par** : humain (la demande) ; le nom de l'onglet et le chemin `space`, par la session.
