# Contrat — Les mesures sans signalement

- **Demande** : « est-ce qu'on ne doit pas pouvoir faire toutes ces actions dues à un signalement sans forcément que ça
  vienne d'un signalement […] en backoffice, est-ce qu'on ne peut pas désactiver une annonce si on le désire et
  informer le client comme maintenant, faire des avertissements, … ? », puis « propose-moi le contrat » (humain, chat du
  2026-12-21).
- **Validation** : validé par l'humain le 2026-12-21 (« Valider le contrat »).

## Ce que j'ai compris

Les mesures du contrat 2026-12-21-mesures-d-un-signalement ne se prennent aujourd'hui que depuis un signalement, sauf
la suspension et la suppression, déjà possibles depuis la fiche d'un compte. L'équipe doit pouvoir modérer d'elle-même :
avertir un membre, désactiver une annonce qu'elle a repérée, avec **les mêmes effets et les mêmes messages** pour le
membre que depuis un signalement. Sans signalement, il n'y a ni auteur à prévenir ni « Signalement traité ».

### Au back-office

| Où | Action | Ce qu'on choisit | Ce qui se passe |
|---|---|---|---|
| Fiche d'un compte | **Avertir** (nouveau) | la règle enfreinte, obligatoire : comportement inapproprié, fraude ou arnaque, contenu inapproprié, autre | le fil « Avertissement » avec le message automatique et le rappel de la règle ; l'alerte selon ses préférences ; il peut répondre |
| Fiche d'une annonce | **Désactiver** (nouveau), à la place de « Réactiver » quand elle est publiée, en brouillon ou archivée | la règle enfreinte, obligatoire : fraude ou arnaque, informations fausses, contenu inapproprié, autre | le statut « Désactivée par l'équipe », retirée de ses packs ; le fil « Annonce désactivée » avec le message automatique et la règle ; l'alerte selon ses préférences ; « Réactiver » le dit dans le même fil |
| Fiche d'un compte | **Suspendre** (existe) | le motif interne (obligatoire, comme aujourd'hui) et, en plus, la règle enfreinte, facultative | le même fil « Compte suspendu » et la même alerte obligatoire ; avec une règle, le fil la rappelle ; sans, « pour manquement à nos règles » |
| Fiche d'un compte | **Supprimer** (existe) | la règle enfreinte, facultative, et la confirmation | la même fermeture (réservations à venir annulées, annonces désactivées, identifiants bloqués) et le même e-mail ; avec une règle, il la rappelle |

- **Le motif interne** de la suspension n'est jamais montré au membre ; seule la règle choisie l'est.
- **Répondre au membre** hors d'un signalement : un bouton **« Messages »** sur la fiche de son compte (ses fils
  d'avertissement et d'annonce désactivée, le plus récent d'abord, la réponse signée « Stay ») et sur la fiche d'une
  annonce désactivée (le fil de sa désactivation). Le bouton porte le nombre de ses messages en attente, comme les
  autres, en orange s'il en attend.
- **L'onglet « Mesures »** de la fiche d'un compte compte toutes ses mesures, avec ou sans signalement.
- **Depuis un signalement**, rien ne change : « Traiter » reste comme aujourd'hui.

### Pour le membre

Rien ne distingue une mesure prise sans signalement : même fil, mêmes textes, mêmes alertes, même pastille. Le premier
message dit « Votre compte a été signalé à l'équipe Stay » pour un signalement ; sans signalement, il dit « L'équipe Stay
a constaté un manquement à nos règles » (la même phrase, sans « signalé »).

## Découpage prévu

1. La mesure garde sa règle et son annonce elle-même (déjà en colonnes `reason` et `offer_id`) : les textes la lisent
   sur la mesure, plus sur le signalement ; les textes « sans signalement » pour l'avertissement et l'annonce
   désactivée.
2. Fiche d'un compte : « Avertir » (règle obligatoire) ; « Suspendre » et « Supprimer » avec la règle facultative ;
   « Messages » ; l'onglet « Mesures ».
3. Fiche d'une annonce : « Désactiver » (règle obligatoire) ; « Messages » quand elle est désactivée.
4. Textes fr, en, de ; tests ; documentation `docs/blocage-et-suspension.md`.

## Critères de succès

- Depuis la fiche d'un compte, l'équipe avertit un membre : il reçoit le même fil et la même alerte que depuis un
  signalement, avec la règle choisie ; il peut répondre, et l'équipe lui répond depuis cette fiche.
- Depuis la fiche d'une annonce, l'équipe la désactive : même statut, retrait des packs, même fil et même alerte ; elle
  la réactive de même.
- Suspendre ou supprimer depuis la fiche d'un compte peut rappeler une règle choisie ; le motif interne reste caché.
- Depuis un signalement, tout se passe comme aujourd'hui.
- Le super administrateur peut tout faire ; il faut sinon la permission de modifier les comptes (avertir, suspendre,
  supprimer) ou les annonces (désactiver, réactiver).
- Les tests des modules Auth et Offer passent.

## Questions ouvertes (défaut appliqué sans réponse)

- **Avertir son propre compte** : non (défaut), comme suspendre.
- **Désactiver une annonce en brouillon ou archivée** : oui (défaut), pour qu'elle ne puisse pas être republiée ; son
  annonceur est prévenu de même.
- **Plusieurs annonces à la fois** depuis la liste des annonces : non (défaut), une à une depuis sa fiche.

## Ce que j'ai décidé seul

- **« Messages » sur la fiche d'un compte** montre tous ses fils d'avertissement et d'annonce désactivée, chacun sous son
  titre, et la réponse va au plus récent : un seul champ de réponse, comme les autres panneaux « Messages ».
- **Désactiver** est proposé tant que l'annonce n'est pas désactivée ni supprimée (publiée, brouillon ou archivée).
- **Le texte d'une suspension avec une règle** est le même que depuis un signalement (il ne parle pas de signalement) ;
  ceux de l'avertissement, de l'annonce désactivée et de la fermeture ont leur tournure « l'équipe a constaté ».
- **La règle et l'annonce** sont lues sur la mesure, plus sur le signalement ; la relation `offer` d'une mesure est
  déclarée par le module Offer, comme celle d'un signalement.
- Le panneau d'une mesure au back-office (compteur, historique) a un domicile commun, `Modules\Auth\Filament\MemberMeasureThread`,
  partagé par le signalement, le compte et l'annonce.

## Ce qui a été fait

- Service des mesures : avertissement, annonce désactivée, suspension et fermeture avec ou sans signalement ; textes
  « l'équipe a constaté » (fr, en, de).
- Fiche d'un compte : « Avertir », la règle dans « Suspendre » et « Supprimer », « Messages ».
- Fiche d'une annonce : « Désactiver », « Messages » quand elle a été désactivée.
- Preuves : `MemberMeasureTest` (+1), `OfferReactivationTest` (+1) ; modules Auth, Offer, Conversation, Subscription,
  Partner et `RouteGuardTest` : 960 tests verts ; Pint propre. Documentation `docs/blocage-et-suspension.md`.

## Ce que je n'ai pas vérifié

- Le back-office à l'écran (le panneau de navigateur refuse yamo.ddev.site) : tests Livewire seulement.

## Ce qui reste en suspens

- Rien.
