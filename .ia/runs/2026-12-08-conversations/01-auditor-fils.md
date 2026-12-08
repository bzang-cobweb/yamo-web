RAPPORT — 2026-12-08-conversations, tâche 01 : audit des fils construits sur `notifications`

STATUT : TERMINÉ (rien n'est commité : la mémoire projet exige l'accord de l'utilisateur avant chaque commit)

Livrable      : .ia/memory/spec_conversations.json (JSON valide, vérifié par `python3 -m json.tool`).
                Il liste, pour chacun des 4 types de fil, chaque écriture et chaque lecture avec fichier:ligne ;
                il donne aussi le socle commun (canal, visibilité, non lues, page, événement, filtres, nettoyages),
                ce que l'app lit, le volume local, la déductibilité des étapes et les risques de la reprise.
Preuve        : rejouer la recherche décrite dans `sources.methode_de_recherche` ; volume local par
                `ddev artisan tinker --execute` (lecture seule : comptages par préfixe et par type, abonnements
                par fil, copies de messages, cohérence entre `thread` et `data.booking_id`).
Périmètre     : écrits seulement .ia/memory/spec_conversations.json et ce rapport. Aucun code modifié, aucune
                écriture en base.
Déplacements  : aucun. Le HEAD audité (98174f08) est plus récent que l'instantané de départ (e8c58fa9). Les
                fichiers Offer modifiés et non commités (BookingService, BookingThreadDetailsService, les listes,
                BookingSpaceMenu) ont été lus tels qu'ils étaient sur le disque.
Non couvert   : les 34 fichiers de tests qui citent notifications ou thread (comptés, pas lus) ; les décisions
                .ia/context/decisions citées dans le code (pas relues) ; les migrations historiques de
                réécriture (repérées, pas lues en entier) ; les accès SQL bruts sans les mots cherchés ; le
                volume en production ; l'app mobile, lue seulement pour les types et les appels de notification.
Effets de bord: aucun.
Règle générale: « un fil = des lignes de `notifications` partageant `thread` » est écrit dans
                NotificationThreads, mais le même concept est relu en direct à 20+ endroits par `thread` ou
                `data->*_id` (listes, menus, politiques, back-office). Il n'a donc pas une seule source de
                vérité. Le chantier lui en donne une (`conversations`).
Reste ouvert  : les écarts entre le contrat et le code ci-dessous, à trancher avant les tâches 1 et 6.

## Les écarts entre le contrat et le code

1. **Abonnements** : le fil est par CIBLE (`subscription:offer:3`, `subscription:partner:5`) et non par
   abonnement. En local, 2 fils contiennent chacun 2 abonnements. Il n'y a donc pas de reprise directe
   `subscription:3` → (subscription, 3, 0). Deux choix possibles :
   - le sujet est la cible ;
   - le fil est éclaté par `data.subscription_id`. L'utilisateur verrait alors une carte par abonnement.
2. **Partenaire** : la clé est `partner:group:{id}`, pas `partner:{id}`. Ce fil contient aussi l'invitation, une
   alerte réservée au seul invité.
3. **« Écrire »** : il est masqué aujourd'hui seulement quand la demande est terminée. La politique
   `BookingPolicy::message` accepte tous les statuts. La question tranchée n° 1 change donc ce comportement.
4. **Push** : il n'y a aucun canal push (seulement mail et SMS). `MessageReceived` ne pourra pas alerter par push
   sans un nouveau canal.
5. **« Terminée »** : ce n'est pas une étape du fil aujourd'hui, seulement une pastille.

## Ce qui ne se déduit pas du modèle et devra être stocké

- **« Modifiée » d'une demande.** Aucun champ ne la date : `updated_at` change à chaque écriture. Le drapeau
  `edited` n'existe que dans `data`. L'étape est réécrite sur place (BookingService.php:136-163) et remplace
  « reçue ». Il n'y en a donc jamais plus d'une, et le message d'origine est perdu.
- **L'historique d'un partenaire** : statuts, ajouts et modifications avec leurs auteurs et leurs dates. Seuls
  restent `status` et la dernière modification (`last_changes`).
- **`PartnerNotifierService::author()`** (:199-208) : il choisit le destinataire à partir de l'historique des
  notifications.

## Risques de la reprise (détail dans `contradictions_et_risques`)

- **Identifiant de page.** `/notifications/{uuid}` est servi à 7 endroits et la route exige un UUID. Une
  conversation à identifiant entier casse l'app tant que ce n'est pas traité.
- **Non lues de groupe.** Aujourd'hui seul le destinataire a des non lues. Si tous les participants ont
  `unread_count`, de nouvelles non lues apparaissent chez tous les membres d'un partenaire et tous les admins
  d'un abonnement.
- **Coches « lu ».** La lecture n'est connue que chez le destinataire. Il faut fixer le `last_read_at` de
  l'auteur et des autres membres.
- **Règles métier qui lisent les notifications** : OfferPolicy::message, MemberVisibility::wrote, et dans
  PartnerNotifierService `author()` et `startThread()`.
- **Back-office des abonnements** (SubscriptionMessages, UserSubscriptionTable) : il n'est pas prévu dans le
  découpage du contrat.
- **Purges.** `notification:prune` efface les fils non-booking après 90 jours sans tenir compte de la lecture, et
  `booking:prune-threads` efface aussi des fils. Rien n'a été perdu en local : `thread_pruned_at` vaut 0 et la
  ligne la plus ancienne a 63 jours.
- **Données à reprendre.** Il n'y a aucune copie de message entre destinataires (0 en local). En revanche :
  - le message de la demande vit dans `bookings.message` ;
  - PartnerMemberJoined porte un `message` généré : est-ce un message ou une étape ?
- **Commandes de reset.** `booking:reset` laisse les BookingMessageReceived orphelines, et `partner:reset` rouvre
  des fils. Les deux devront vider les nouvelles tables.

## Volume local (2026-12-08)

93 notifications réparties en 58 fils, plus 8 notifications sans fil :

| Fil | Lignes | Fils | Détail |
|---|---|---|---|
| booking | 49 | 33 | dont 3 messages et 0 « Updated » |
| offer_message | 3 | 3 | |
| partner:group | 11 | 11 | uniquement des statuts |
| subscription | 22 | 8 | dont 5 messages |

## Fichiers lus

La liste complète est dans `sources.fichiers_lus_en_entier` (62 fichiers) et dans `sources.fichiers_lus_en_partie`
(41 entrées, avec les plages de lignes lues) de la spec.
