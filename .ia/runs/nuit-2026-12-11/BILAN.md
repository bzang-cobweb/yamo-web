# Nuit du 2026-12-11 — yamo (web)
Branche : nuit/2026-12-11 (depuis main@7635b624)
État : terminée avec réserves

## Ce qui attend votre attention

- **Branche `nuit/2026-12-11`, rien de poussé.** À relire, puis à fusionner dans `main` (ou à jeter) d'un seul geste.
  Les dix points demandés sont faits (contrat `specs/2026-12-11-mes-offres-ameliorations.md`), deux vérifications
  indépendantes **GO**.
- **Rien n'a été vu dans l'app** (simulateur non utilisé la nuit) : menu ⋮ (Partager, Exporter, Dupliquer), « Prix par
  période », nouveaux champs de « Prix et disponibilité », statistiques.

- **Partager (1)** : le lien partagé ouvre la fiche **dans l'app** (`stay://`) ; sans l'app, il n'arrive sur rien
  d'utile — il n'existe pas de fiche web publique. À trancher : une fiche web, ou un renvoi vers les stores. La feuille
  de partage native (tous les canaux) demanderait un changement de l'app.
- **Règle d'annulation (10)** : changer la règle d'une offre vaut aussi pour ses réservations déjà acceptées (le délai se
  lit à l'annulation). À confirmer.
- **Prix par période (7)** : **pas depuis le calendrier** (le panneau d'un jour n'a qu'un bouton servi ; il faudrait
  changer l'app) mais depuis la page de l'offre. La fiche et les cartes montrent toujours le prix de base.
- **Trois migrations additives appliquées en local** : `offer_prices`, `bookings.discount`, `offer_daily_stats`.
- **Statistiques (3)** : les 7 et 30 jours partent de zéro au déploiement.
- **Calendrier exporté (9)** : lien signé **sans échéance** (pour qu'un agenda le suive), non révocable.

## Fait

- Ouverture : contrat `specs/2026-12-11-mes-offres-ameliorations.md`.
- **8 Dupliquer** : « Dupliquer » dans le menu ⋮ de la page d'une offre ; une copie en brouillon (titre « (copie) »,
  prix, caractéristiques, adresse, informations, photos ; sans réservations ni compteurs). Décision
  `2026-12-11-dupliquer-une-offre` ; suite 1246 tests verts.
- **1 Partager** : « Partager sur WhatsApp » dans le menu ⋮ (offre que les autres peuvent ouvrir) : titre et lien
  `/open/offers/<id>`. Décision `2026-12-11-partager-une-offre`.
- **9 Exporter le calendrier** : « Exporter le calendrier » dans le menu ⋮ : `.ics` signé sans échéance (réservations
  acceptées, jours bloqués, sans donnée du client). La mise en forme iCalendar est désormais partagée (`Support\Ics`)
  avec le calendrier d'une réservation. Décision `2026-12-11-exporter-le-calendrier`. Suite 1248 tests verts.
- **2 Qualité** : sous « Informations », « Annonce complète à 60 % · <première chose à faire> » ; dans « Informations »,
  ce qui manque sous chaque étape (5 photos, 150 caractères de description, adresse, surface et équipements pour un
  bien bâti). Décision `2026-12-11-qualite-de-l-annonce`. Suite 1249 tests verts.
- **Vérification indépendante 1** (points 8, 1, 9, 2) : **GO**, 4 mineurs (`qa-1.md`) ; traités : titre de la copie
  raccourci à 50 caractères, commentaires remis à leur place, test de la copie (adresse, informations, jours bloqués) ;
  le lien `.ics` sans échéance est un risque accepté (décision).
- **4, 5 Durée minimum et délai de prévenance** d'un meublé : saisis dans « Prix et disponibilité », appliqués et
  rappelés dans « Réserver », montrés sur la fiche. Décision `2026-12-11-duree-minimum-et-prevenance`. Suite 1252 tests
  verts.
- **10 Règle d'annulation par offre** : souple (24 h), modérée (5 jours), stricte (14 jours) ; vide, le délai du
  back-office comme avant. Règle l'annulation, son refus et la note de « Réserver » ; sur la fiche. Décision
  `2026-12-11-regle-d-annulation-par-offre`. Suite 1253 tests verts.
- **6 Réductions** (semaine dès 7 jours, mois dès 28) et **7 Prix par période** : un même calcul du séjour
  (`StayPricing`) jour par jour, réduction déduite et figée (`bookings.discount`) ; « Prix par période » sur la page de
  l'offre (liste et formulaire servis). Décisions `2026-12-11-reductions-semaine-mois` et `2026-12-11-prix-par-periode`.
  Suite 1255 tests verts ; calcul vérifié sur la base MariaDB locale.
- **3 Statistiques** : vues et clics jour par jour (à partir de maintenant), 7 et 30 jours ; réservations sur 30 jours et
  taux des ouvertures de la fiche ; occupation et revenus du mois d'un meublé. Décision `2026-12-11-statistiques-offre`.
  Suite 1256 tests verts ; enregistrement par jour vérifié sur MariaDB.
- **Vérification indépendante 2** (points 4, 5, 10, 6, 7, 3) : **GO**, 3 mineurs (`qa-2.md`) ; traité : tests de la
  suppression d'une période par un autre membre et par une autre offre. Notés : voir « Défauts trouvés ».

## Reste à faire

- Rien des points demandés. En suspens, à décider de jour : voir « Ce qui reste en suspens » du contrat
  `specs/2026-12-11-mes-offres-ameliorations.md`.

## Décidé seul

- `storage/junit.xml` (rapport des tests, jamais commité) n'empêche pas d'ouvrir la nuit.
- Partager (point 1) sans changer l'app : un lien WhatsApp (`wa.me`) ouvert comme tout lien `https` ; une feuille de
  partage native demanderait de modifier l'app (règle serveur-d'abord) : laissée à l'humain.

## Défauts trouvés

- Les listes et statistiques de l'offre (périodes à venir, 7/30 jours, mois d'occupation et de revenus) prennent le jour
  du serveur, « Réserver » celui du pays de l'offre : sans effet tant que le serveur est à l'heure du pays. Noté.
- À la modification d'une réservation, le total suit les périodes et réductions **actuelles** de l'offre (seul le prix
  de base est figé) : conforme à la décision, à confirmer.
- Docblocks orphelins anciens dans `OfferController` (« Retirer une de ses offres ») : non touchés.
