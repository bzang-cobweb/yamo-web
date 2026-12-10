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

(complété au fil de la nuit)

## Ce qui a été fait

(complété au fil de la nuit)

## Ce que je n'ai pas vérifié

(complété au fil de la nuit)

## Ce qui reste en suspens

(complété au fil de la nuit)
