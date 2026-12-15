# `2026-12-15` — « Supprimer » : un lien rouge en bas, qui ouvre un formulaire

- **Type** : décision
- **Question posée** : « lien supprimer simple lien en rouge dans page pack. est-ce une bonne idée ? » — recommandé : oui,
  en gardant la confirmation.
- **Réponse de l'humain** : « Oui, lien rouge » ; puis « lien supprimer en rouge en bas faire la même chose pour
  supprimer une offre avec un formulaire », « supprimer l'offre formulaire mettre une description qui explique les
  conséquences », « titre du formulaire le titre de l'offre », « mettre l'adresse comme sous-titre du formulaire »,
  « mettre le titre composé avant l'adresse », et pour un pack « reprendre le titre et le sous-titre de la page pack ».
- **Ce qui est retenu** :
  - Un lien de page servi avec `destructive: true` s'affiche en simple lien rouge, centré, sans fond, sans icône ni
    chevron (`ProfileMenuLink`), sous les autres liens.
  - « Supprimer » d'un pack (pas en cours) et d'une offre (sans demande en cours) : ce lien, plus dans le menu ⋮ ; il
    ouvre un formulaire en panneau à la hauteur de son contenu, bouton « Supprimer » rouge, puis retour.
  - `PackDeleteForm` : barre « Supprimer le pack » ; titre et sous-titre de la page du pack ; le texte de confirmation
    existant.
  - `OfferDeleteForm` : barre « Supprimer l'offre » ; titre de l'offre ; sous-titre : son titre composé puis son adresse ;
    description : elle disparaît de « Mes offres », des recherches et des favoris, sa place de pack se libère, elle ne se
    récupère pas (vérifié : suppression logique, favoris et places de pack excluent les offres supprimées).
- **Motif** : demande de l'humain ; une action irréversible et rare, discrète mais explicite.
- **Portée** : tout lien de sous-menu marqué `destructive` ; les suppressions de pack et d'offre.
- **Corollaires** : changement de l'app (lien rouge), demandé par l'humain. Les réservations et messages d'une offre
  supprimée ne sont pas décrits : pas vérifiés.
