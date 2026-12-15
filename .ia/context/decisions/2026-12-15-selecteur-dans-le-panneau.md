# `2026-12-15` — « Ajouter des offres » : le sélecteur dans le panneau

- **Type** : décision
- **Question posée** : —
- **Réponse de l'humain** : « J'aimerais que le clic sur le bouton ajouter des offres ouvre directement le panel avec le
  sélecteur avec le champ de recherche ».
- **Ce qui est retenu** :
  - « Ajouter des offres » (en bas de la liste d'un pack et dans le menu ⋮) ouvre un panneau : son titre, « Pack 10
    offres · 8 places libres », la recherche, puis les offres à cocher (photo, titre, adresse dessous, coche à droite),
    et « Ajouter » en bas. Plus de champ qui ouvre une seconde fenêtre.
  - Capacités génériques : un choix multiple servi en liste (`Field::inList()`, `display: list`) s'affiche ouvert dans
    le formulaire avec sa recherche (`OptionsList` de l'app) ; le bouton du bas d'une liste peut ouvrir son formulaire
    dans un panneau (`opens_in: sheet` sur le pied de page), comme le menu ⋮.
  - Ensuite (« le panel du sélecteur avec hauteur max », « le nombre max d'items à sélectionner doit être passé comme
    paramètre et passer le nombre de places libres », « les offres qui sont déjà dans un pack quel qu'il soit sont
    exclues ») : le panneau à sa hauteur maximale ; au plus ses places libres cochées (`Field::maxSelected()`,
    `max_selected`, les autres grisées dans l'app ; le serveur refuse toujours au-delà) ; les offres déjà dans un pack,
    quel qu'il soit, ne sont pas proposées (règle déjà en place, vérifiée sur les données locales).
  - La croix sur la petite photo à gauche des offres d'un pack (une par ligne), au lieu de « Retirer du pack » en texte
    (`ListItemCard`).
- **Motif** : demande de l'humain ; l'essai précédent (le sélecteur dans une seconde fenêtre ouverte d'emblée) ne
  convenait pas (décision 2026-12-14-selecteur-offres-ouvert).
- **Portée** : les formulaires qui servent un choix multiple en liste ; aujourd'hui « Ajouter des offres ».
- **Corollaires** : nouvelle version de l'app nécessaire.
