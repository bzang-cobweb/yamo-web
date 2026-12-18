# Nuit du 2026-12-18 — Stay (web)
Branche : nuit/2026-12-18 (depuis main@2baf984b)
État : terminée ; réserves d'app levées le 2026-12-18 avec votre accord

Demande : `~/Downloads/v1.rtf`, recopiée dans `demande-v1.txt` (26 points). Serveur seul : l'app n'a pas été touchée.

## Ce qui attend votre attention
- **4 points demandent l'app** (règle serveur-d'abord : votre accord avant tout changement d'app) :
  1. Espace entre « Espace client », « Espace annonceur » et « Espace partenaire » : fixé dans l'app
     (`ProfileMenuLinks`, `groupTitle: { marginTop: Spacing.two }`). Proposition : `Spacing.four`.
  2. Images en galerie sur la page d'une annonce et d'une réservation : l'en-tête d'une page n'a qu'une image
     (`header.image`). Proposition : servir `header.photos` et réutiliser `PhotoCarousel` / `PhotoGallery` de la fiche.
  3. « Avis » de la page d'une réservation : fait, mais la liste s'ouvre **en page**. Une ligne de page ne sait pas
     ouvrir une liste en panneau (seul le lien du haut d'une liste le sait). Proposition : accepter `list` +
     `opens_in: sheet` dans `ProfileMenuLinks`.
  4. Sous-titre du panneau des filtres (« Mes réservations ») : servi en `filters_subtitle`, mais `FilterSheet` a un titre
     fixe. Proposition : lui passer `filters_subtitle`.
- **Description d'une annonce limitée à 200** : une annonce locale dépasse déjà ; elle devra être raccourcie à sa
  prochaine modification (pas de coupe automatique).
- Rien de vu sur l'émulateur : vérifié par les tests et, pour l'agrégat des avis, sur la base locale MariaDB.
- Branche `nuit/2026-12-18` ni poussée ni fusionnée.

## Fait
1. **Packs et paiements** — `35435be7`
   - cartes « Mes packs » sans référence ;
   - « Prolonger ce pack » : nom sous la barre, sans note, à gauche ;
   - « Supprimer le pack » : nom sous la barre ;
   - « Paiement » (pack et partenaire) : nom sous la barre, « Demandé le » et, validé, « Valable jusqu'au » ;
   - fil d'abonnement : « Paiement » ouvre le même panneau que la page ;
   - fils d'un partenaire : « Voir le partenaire » (remplace « Info » dans le fil de validation).
2. **Avis** — `f89e4d99`
   - tous les panneaux d'avis (donner, modifier, votre avis, avis du client, du propriétaire, laisser, inviter) :
     titre de l'annonce sous la barre ;
   - « Vos avis » de l'hôte : lui en tête, le voyageur noté en gras, l'annonce et le séjour dessous ;
   - accepter / refuser : « Note client 4,5 (12) » ;
   - page d'une réservation : « Avis », la note en deuxième ligne, vers la liste des avis de l'annonce (recherche, sans
     filtres, titre de l'annonce en sous-titre).
3. **Partenaires** — `1b620450`
   - inviter un membre, quitter, supprimer : nom sous la barre ;
   - « Historique » et « Statistiques » : nom sous le titre, panneau à la hauteur du contenu ;
   - panneau d'un membre : « Attribuer / Retirer rôle administrateur » en bouton.
4. **Annonces, description, cuisines, filtres, favoris** — `4f55c626`
   - « offre(s) » → « annonce(s) » dans tous les textes français ;
   - description d'une annonce : 200 caractères au plus ;
   - « Cuisines » comme « Salles de bain » (pas pour un terrain) ;
   - `filters_subtitle` pour les listes privées ; « Mes réservations » ne propose que les annonces réservées (déjà le
     cas, désormais testé) ;
   - favoris : « Supprimer la liste » en panneau, son nom sous la barre.

Preuves : suite complète verte (1295 tests) après le dernier changement ; `ddev artisan queue:restart` lancé (nouvelles
traductions).

## Reste à faire
- Rien. Les 4 changements d'app sont faits (dépôt mobile, non commités à l'heure de ce bilan) et vus sur l'émulateur :
  espace entre les groupes, carrousel de la page d'une réservation, « Avis » en panneau (recherche, titre de l'annonce
  en sous-titre), sous-titre du panneau des filtres.

## Décidé seul
- « La date » du panneau « Paiement » : la date de la demande (« Demandé le »), plus « Valable jusqu'au » une fois validé.
- « Supprimer le pack » : sa taille (« Pack 10 offres ») reste dans le contenu s'il a un nom.
- Bouton administrateur : normal, plus rouge (le rouge reste pour « Retirer membre »).
- Cartes de l'hôte dans « Vos avis » : l'annonce et le séjour gardés sur la ligne grise.
- Description à 200 : celle de l'annonce, pas celle des blocs d'informations (2000).
- Cuisines : pas de filtre de recherche.
- « Annonce » : français seulement ; ni le code, ni les messages artisan, ni le dossier « Offres/Photos » de la
  médiathèque.
- « Voir le partenaire » : sa page de gestion pour ses comptes, sa page publique sinon.

## Défauts trouvés
- Aucun nouveau. Trois clés de traduction devenues inutiles retirées (`pack.reference`, `wishlists.delete_confirm`,
  `review.mine.given_about`).
