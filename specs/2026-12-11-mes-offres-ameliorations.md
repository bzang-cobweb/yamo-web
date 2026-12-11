# 2026-12-11 — Améliorations de « Mes offres »

Validation : non — exécuté en mode nuit le 2026-12-11 (la liste des points a été choisie par l'humain dans le chat :
« tous les points en mode nuit excepté le 11 »).

## Ce que j'ai compris

Dix améliorations de l'espace d'une offre (« Mes offres »), servies par le serveur (règle serveur-d'abord) :

| # | Amélioration | Lecture retenue |
|---|---|---|
| 8 | Dupliquer une offre | Une action sur la page de l'offre : une copie en brouillon (textes, caractéristiques, prix, règles, adresse, photos), sans réservations, avis, abonnement ni statistiques. |
| 1 | Partager l'annonce | Une entrée « Partager sur WhatsApp » sur la page de l'offre publiée : un lien `wa.me` avec le titre et le lien de l'annonce. Sans changer l'app. |
| 9 | Exporter le calendrier | Un lien signé vers un `.ics` des réservations acceptées et des jours bloqués de l'offre, à ajouter à un agenda. |
| 2 | Qualité de l'annonce | Un pourcentage de complétude et la liste de ce qui manque, en tête de la page de l'offre. |
| 4 | Durée minimum | Un attribut des meublés : « Séjour minimum (jours) » ; refusé à la réservation en deçà. |
| 5 | Délai de prévenance | Un attribut des meublés : « Réserver au moins N jours à l'avance » ; la grille et la validation le respectent. |
| 10 | Règle d'annulation par offre | Souple / modérée / stricte par offre, à la place du délai unique du back-office (qui reste la valeur par défaut). |
| 6 | Réductions | « Réduction à la semaine » (7 jours et plus) et « au mois » (28 jours et plus), en %, appliquées au total d'un séjour. |
| 7 | Prix par période | Des périodes à prix différent (du … au … : prix par jour), posées par le propriétaire ; le total d'un séjour additionne le prix de chaque jour. |
| 3 | Statistiques | Vues sur 7 et 30 jours (historique jour par jour à partir de maintenant), conversion vues → demandes sur 30 jours, occupation du mois, revenus du mois (réservations acceptées). |

Hors périmètre : 11 (taux et temps de réponse).

## Critères de succès (état observable)

- Chaque point est servi par l'API et vérifié par un test de fonctionnalité ; la suite web complète passe.
- Aucune dépendance ajoutée ; migrations additives et réversibles seulement ; l'app n'est pas modifiée.
- Chaque point a sa décision au registre ; un commit par point sur `nuit/2026-12-11`, rien de poussé.
- Le bilan dit ce qui est fini, ce qui ne l'est pas et ce qui attend l'humain.

## Ce que j'ai décidé seul

- **8** : la copie est un brouillon, titre suivi de « (copie) » (raccourci pour tenir dans 50 caractères) ; proposée même
  avec des réservations en cours (la copie n'en a pas).
- **1** : WhatsApp seulement (le canal du pays) ; le lien ouvre la fiche **dans l'app** (`/open/offers/<id>`) ; proposé
  quand les autres peuvent ouvrir la fiche (publiée, auteur identifié).
- **9** : lien signé **sans échéance** (un agenda le relit), sans aucune donnée du client ; depuis 30 jours.
- **2** : critères du domaine — 5 photos, 150 caractères de description, adresse, et pour un bien bâti surface et
  équipements ; en deuxième ligne de « Informations » plutôt qu'un bloc nouveau.
- **4, 5** : meublés seulement (les seuls réservés par séjour) ; « Modifier » une réservation suit les mêmes règles.
- **10** : trois paliers ramenés au délai existant (24 h, 5 j, 14 j) ; aussi pour les visites d'une vente.
- **6** : au mois dès 28 jours, à défaut la semaine ; réduction figée dans la réservation (`bookings.discount`).
- **7** : **depuis la page de l'offre, pas depuis le calendrier** (le panneau d'un jour n'a qu'un bouton servi) ; pas de
  chevauchement de périodes.
- **3** : conversion rapportée aux ouvertures de la fiche (pas aux vues en liste) ; revenus = séjours acceptés ou
  terminés qui commencent dans le mois.

## Ce qui a été fait

| # | Commit | Décision |
|---|---|---|
| 8 | `94a7301e`, `f73ef769` | `2026-12-11-dupliquer-une-offre` |
| 1, 9 | `67e649ad` | `2026-12-11-partager-une-offre`, `2026-12-11-exporter-le-calendrier` |
| 2 | `987fc7d5` | `2026-12-11-qualite-de-l-annonce` |
| 4, 5 | `d31899cc` | `2026-12-11-duree-minimum-et-prevenance` |
| 10 | `d90d8718` | `2026-12-11-regle-d-annulation-par-offre` |
| 6, 7 | `f3f0243e` | `2026-12-11-reductions-semaine-mois`, `2026-12-11-prix-par-periode` |
| 3 | `5c4660f3` | `2026-12-11-statistiques-offre` |

Suite web : 1256 tests verts. Vérifications indépendantes (`bza-dev:qa-check`) : `.ia/runs/nuit-2026-12-11/qa-*.md`.
Trois migrations additives : `offer_prices`, `bookings.discount`, `offer_daily_stats`.

## Ce que je n'ai pas vérifié

- Le rendu dans l'app (simulateur non utilisé la nuit) : les nouvelles entrées du menu ⋮, « Prix par période » (liste,
  formulaire, pied de page), les champs de « Prix et disponibilité », les lignes des statistiques.
- L'ouverture de WhatsApp et du `.ics` depuis l'app ; le suivi du `.ics` par un agenda réel.
- Le back-office Filament (les nouveaux attributs dans l'onglet de l'offre).
- La conversion des photos copiées (media conversions de la copie).

## Ce qui reste en suspens

- Un lien partagé utile **sans l'app** : une fiche web publique, ou un renvoi vers les stores.
- Révoquer un lien `.ics` (un jeton à renouveler).
- Prix par période **depuis le calendrier** et prix « dès … » sur la fiche et les cartes : demandent un changement de
  l'app.
- Changer la règle d'annulation d'une offre vaut-il pour ses réservations déjà acceptées ? (oui aujourd'hui)
- Le point 11 (taux et temps de réponse), hors périmètre.
