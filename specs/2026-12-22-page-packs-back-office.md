# Contrat — La page « Packs » du back-office

- **Demande** : « en backoffice j'ai l'annonce id 47 qui a toujours 1 message », « donc on n'a pas de packs en
  backoffice ? », puis « créer la page Packs au back-office » (humain, chat du 2026-12-22).
- **Validation** : validé par l'humain le 2026-12-22 (« Valider le contrat »).

## Ce que j'ai compris

Le back-office montre les formules et les abonnements souscrits, jamais le pack lui-même. Un pack renouvelé deux fois y
fait trois lignes, chacune avec son bouton « Messages », alors que le membre n'a qu'une conversation, celle du pack.
L'équipe doit voir un pack en entier, à un seul endroit : qui le détient, son état, ce qu'il contient, ses abonnements
successifs, et sa conversation.

Le compteur « Messages (1) » reste aujourd'hui affiché tant que l'équipe n'a pas répondu, même à un simple « merci ». Il
doit compter les messages que l'équipe **n'a pas lus**.

### La liste « Packs »

Dans le menu, avec les formules et les abonnements. Tous les packs : d'annonces, de partenaires, et les mises en avant
(« À la une », « En vedette dans la région »).

| Colonne | Exemple |
|---|---|
| Nom | « Mes maisons », sinon « Pack 5 offres » |
| Type | Pack, Partenaire, Pack À la une… |
| Membre | celui qui le détient |
| Places | 3/5 offres |
| État | les mêmes pastilles que dans l'app : expire le…, paiement en attente, refusé, expiré le… ; et « en pause » si son compte est suspendu |
| Abonnements | combien en tout, le premier et ses renouvellements |

- Recherche par nom de pack et par membre ; le plus récent en tête.
- Filtres : état, type, membre, et « message sans réponse ».
- « Messages » sur la ligne ; la ligne ouvre la fiche.
- Le menu porte le nombre de packs qui ont des messages non lus.

### La fiche d'un pack

- **En tête** : « Messages », avec ses non lus.
- **Ses informations** : nom, type, membre (lien vers sa fiche), pays, formule actuelle, période, état.
- **Ses annonces** : dans un onglet (« mettre la relation manager pour les annonces », humain, 2026-12-22), la table des
  annonces ; une ligne ouvre l'annonce. Pour un partenaire, un lien vers sa fiche.
- **Ses abonnements** : référence, montant, durée, statut, période, date ; une ligne ouvre la fiche de l'abonnement, où
  « Valider le paiement » et « Refuser » restent.

La fiche se consulte : ni création, ni modification, ni suppression d'un pack depuis le back-office.

### Les messages

- **Un seul panneau, celui du pack** : toute sa conversation, chaque message avec la référence de l'abonnement dont il
  parle. La réponse va à son abonnement le plus récent.
- **Sur un abonnement**, « Messages » disparaît, de sa ligne et de sa fiche ; sa fiche a un lien **« Voir le pack »** en
  tête, et le nom du pack y est aussi un lien (« retirer messages sur les abonnements et mettre un lien vers pack sur la
  fiche abonnement »). Le mot facultatif de « Valider le paiement » reste.
- **Le compteur** : les messages arrivés après la dernière intervention **et** la dernière lecture de l'équipe. Ouvrir le
  panneau le remet à zéro, pour toute l'équipe ; un nouveau message le fait repartir. Même règle pour tous les boutons
  « Messages » : signalements, comptes, annonces, partenaires, packs.
- **Le menu « Abonnements »** ne compte plus que les paiements en attente ; les messages se comptent sur « Packs ».
- **Le filtre « message sans réponse »** passe des abonnements aux packs : il retrouve un message lu mais laissé sans
  réponse.

### Ce qui ne change pas

Rien dans l'app ni pour le membre. Aucune migration : chaque abonnement a déjà son pack, et la date de lecture de l'équipe
est déjà enregistrée (décision 2026-12-22-lu-par-l-equipe).

## Découpage prévu

1. Le compteur « non lus » dans `App\Filament\TeamMessages`, appliqué à tous les boutons « Messages » ; décision
   consignée, qui remplace la règle « en attente d'une réponse » (2026-12-04-messages-sans-reponse) pour les compteurs.
2. Le panneau du pack ; « Messages » et son filtre retirés des abonnements.
3. La liste et la fiche « Packs », avec leurs droits : les permissions des abonnements (voir ; modifier pour répondre), et
   le super administrateur voit et fait tout. Ces droits ne valent qu'au back-office : dans l'app, un pack reste géré par
   son détenteur seul.
4. Le lien « Voir le pack » sur la fiche d'un abonnement.
5. Textes fr, en, de ; tests ; documentation dans `docs/`.

## Critères de succès

- L'annonce 47 n'affiche plus de message en attente une fois son fil ouvert ; si le membre réécrit, le compteur repasse
  à 1.
- Un pack renouvelé apparaît une seule fois dans « Packs », avec tous ses abonnements sur sa fiche.
- Deux messages sur deux abonnements d'un même pack se lisent dans le même panneau, chacun avec sa référence.
- Un message lu sans réponse se retrouve par le filtre des packs.
- Un abonnement n'a plus « Messages » ; sa fiche ouvre celle de son pack.
- Sans la permission de voir les abonnements, la page « Packs » est refusée ; sans celle de les modifier, on ne répond pas.
- Un super administrateur ne gagne aucun droit dans l'app sur les packs des autres.
- Les tests des modules Subscription, Auth, Offer, Partner et Conversation passent.

## Questions ouvertes (défaut appliqué sans réponse)

- **Les packs des partenaires et les mises en avant** dans la même liste : oui (défaut), avec le filtre par type.

## Ce que j'ai décidé seul

- **Les places** ne s'affichent que pour un pack d'annonces : un partenaire ou une mise en avant n'en a qu'une.
- **L'état « En pause »** s'ajoute aux pastilles de l'app quand le compte du détenteur est suspendu.
- **Le panneau** montre aussi les étapes (demande, validation, refus), pas seulement les messages écrits.
- **La recherche** d'un pack de partenaire porte sur le nom du partenaire.

## Ce qui a été fait

- `App\Filament\TeamMessages::unread()` : la règle des non lus, pour les signalements, comptes, annonces, partenaires, packs.
- `SubscriptionPackResource` : liste, fiche, onglet « Abonnements », « Messages », compteur du menu.
- Onglet « Annonces » de la fiche d'un pack (`PackOffersRelationManager`, déclaré par le module Offer).
- « Messages » et son filtre retirés des abonnements ; « Voir le pack » sur leur fiche.
- Preuves : 1368 tests verts ; sur la base locale (MariaDB), la liste, ses filtres et les 25 fiches s'ouvrent, et l'annonce 47
  n'a plus de message non lu. Documentation `docs/packs.md`.

## Ce que je n'ai pas vérifié

- Le rendu à l'écran, dans un navigateur.

## Ce qui reste en suspens

- Rien.
