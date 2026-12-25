---
name: une-seule-fois
description: Éviter de dupliquer le code ; une même action faite depuis l'app, le back-office ou une commande passe par un seul service. À utiliser avant d'écrire une méthode, un évènement, un listener, un message, un composant, un texte ou une requête qui ressemble à ce qui existe (annuler, refuser, prévenir, supprimer, compter, afficher), et avant de copier un bloc pour en changer un détail.
---

# Une seule fois

Une même action s'écrit à un seul endroit, quel que soit celui qui la fait : le client, l'annonceur, l'équipe ou une tâche de nuit.
Ce qui change d'un cas à l'autre se passe en paramètre. La loi générale est `bza:lois`, `coherence.md` ; cette skill dit comment
l'appliquer ici.

## La règle : frontend ou backend, une même action ne se duplique pas

Une action faite depuis l'app (l'API) et depuis le back-office (Filament) appelle **la même méthode de service**, si elle fait la même
chose. Une commande planifiée aussi.

| À sa place | Où |
|---|---|
| La règle, l'enregistrement, l'évènement | le service du domaine, une fois |
| Qui a le droit | la policy |
| Recevoir la demande, afficher le résultat | le contrôleur de l'API, l'action Filament, la commande : ils appellent le service, rien de plus |
| La même règle dans l'app mobile | nulle part : l'app affiche ce que le serveur décrit (skill `serveur-d-abord`) |

- Un contrôleur ou une action Filament qui change un statut, écrit une date ou envoie un message lui-même est un défaut : cela va
  dans le service.
- « La même chose » se juge à l'effet, pas au bouton : « Annuler » dans l'app et « Annuler ses réservations » au back-office annulent
  tous deux une réservation. Seule la raison change.
- Si les deux côtés ne font pas tout à fait la même chose, demander si l'écart est voulu ; voulu, il devient un paramètre.

## Avant d'écrire

1. **Nommer l'action, sans son auteur** : « annuler une réservation », pas « annuler quand l'équipe désactive ».
2. **Chercher où elle est déjà écrite**, par son effet et non par son nom : la valeur enregistrée
   (`BookingStatusEnum::CANCELLED`), la colonne (`cancelled_at`), l'évènement, la clé de texte.
   `grep -rn "BookingStatusEnum::CANCELLED" --include='*.php' Modules app packages`
3. **Décider** :

| Ce qu'on trouve | Ce qu'on fait |
|---|---|
| rien | l'écrire dans le service du domaine |
| un endroit | l'appeler ; s'il manque un cas, lui ajouter une raison ou un paramètre |
| plusieurs copies identiques, dans le périmètre de la tâche | les réunir d'abord, puis ajouter le cas |
| plusieurs copies qui ne font pas la même chose | s'arrêter et demander laquelle est la bonne |
| des copies hors du périmètre de la tâche | ne pas y toucher, les signaler |

## Séparer ce qui est commun de ce qui change

- **Commun, écrit une fois** : le verrou, le contrôle du statut, l'enregistrement, l'étape dans le fil, l'évènement.
- **Ce qui change, dans une énumération** : la raison, et avec elle le texte et le sujet. Un nouveau cas est une ligne de plus, pas
  une méthode recopiée.
- **Un seul évènement par fait** : « réservation annulée », avec sa raison ; pas un évènement par auteur. Prévenir est le travail du
  listener, jamais une notification envoyée à côté.

## L'exemple à suivre : annuler une réservation

Quatre méthodes refaisaient la même annulation, et l'évènement ne partait que pour le client. Maintenant :

- `BookingService::markCancelled()` est le seul endroit qui annule ; `cancel()`, `cancelForSuspension()`, `cancelForDeletion()` et
  `cancelForOffer()` n'y ajoutent que leur raison ;
- `BookingCancellationEnum` porte les raisons et leurs textes ;
- `BookingCancelled` part toujours, et `NotifyOfBookingCancellation` prévient qui doit l'être.

## Quand la répétition est permise

- Deux codes qui se ressemblent mais changeraient pour des raisons différentes : les laisser séparés. Annuler et refuser sont deux
  actions.
- Une ligne ou deux sans règle dedans : la répéter est plus clair qu'une fonction de plus.
- Un paramètre qui ne sert qu'à sauter la moitié de la fonction : c'étaient deux actions, les séparer.

## Avant de dire que c'est fini

1. Relancer la recherche de l'étape 2 : l'effet n'est écrit qu'à un endroit.
2. Relire le diff : aucun bloc de trois lignes ou plus n'y est deux fois, tests compris.
3. Verrouiller par un test une règle importante réunie, comme `BookingCancellationSinglePlaceTest` : il échoue si elle réapparaît
   ailleurs, et dit ce qu'il ne voit pas.
