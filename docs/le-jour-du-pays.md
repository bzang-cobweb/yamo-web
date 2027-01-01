# Le jour du pays

Quand Stay se demande « quel jour sommes-nous ? », il répond avec le **jour du pays** de ce dont on parle : celui de l'annonce, de la
réservation, du partenaire ou du pack. Ni celui du serveur, ni celui du téléphone : un client en Suisse qui réserve à Douala suit le jour de
Douala.

## Un exemple

Le 1er janvier à 23 h 30 UTC (l'heure du serveur), il est 0 h 30 le 2 à Douala et 18 h 30 le 1er à New York.

| | À Douala | À New York |
|---|---|---|
| Une réservation qui commence le 2 | commencée, on ne l'annule plus | commence demain |
| Une demande sans réponse pour le 1er | expirée | en attente |
| Un pack qui finit le 1er | terminé | en cours jusqu'à minuit |
| Une vue de l'annonce | comptée le 2 | comptée le 1er |

## Où il s'applique

- Les réservations : annuler, « tardive », expirée, terminée, l'échéance sur la carte, les listes « Aujourd'hui / À venir / Passées ».
- Le calendrier de l'annonceur, et la date limite des avis.
- Les packs et les mises en avant, et les statistiques jour par jour.
- Les rappels : ils partent à **10 h dans le pays**.

## Ce qui ne dépend pas du pays

- Les heures enregistrées, en UTC, et les délais comptés depuis un instant : le rappel après 72 heures, un code de vérification.
- L'âge minimum, et les filtres par date du back-office.

## Régler le fuseau d'un pays

Au back-office, sur la fiche du pays, champ « Fuseau horaire ». Il est déjà rempli pour presque tous les pays. Vide, le pays suit l'heure du
serveur. Un pays à plusieurs fuseaux suit celui de sa capitale.
