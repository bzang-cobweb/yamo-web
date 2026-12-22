# Contrat — Les réservations d'un compte suspendu, et ne rien verser avant d'être sur place

- **Demande** : « propose-moi une solution pour les réservations en cours » ; « et si on demandait de ne verser aucun
  acompte ? ce serait plus simple vu qu'on aura que les déjà commencées » ; « à garder » (humain, chat du 2026-12-22).
- **Validation** : validé par l'humain le 2026-12-22 (« Valider le contrat »).
- **Complète** `2026-12-20-suspension-et-suite-des-signalements.md` et `2026-12-21-mesures-d-un-signalement.md`, qui
  laissaient les réservations d'un compte suspendu telles quelles.

« Réservation » vaut ici pour un séjour ou une visite ; le compte suspendu peut être celui de l'annonceur ou du client.

## Ce que j'ai compris

### 1. Ne rien verser avant d'être sur place

Stay met en contact et ne prend part à aucun paiement. La consigne aux membres : « Ne versez rien avant
d'être sur place. », sans énumérer acompte, caution ou loyer (l'app ne sert pas qu'aux logements). Entre les garanties de l'annonceur et la protection du client contre une arnaque, le client passe
d'abord. La caution et l'avance de loyer d'une annonce restent possibles, payées à l'arrivée.

- **En envoyant une demande** (au client) : « Ne versez rien avant d'être sur place. Tout paiement entre
  membres est à vos risques et n'engage pas Stay. » (précisé par l'humain le 2026-12-22) ; **quand elle est acceptée** : « Ne versez rien
  avant d'être sur place. »
- **En publiant une annonce** : « Ne demandez aucun paiement avant l'arrivée. »
- **Dans les conditions d'utilisation**, section 4, « Les paiements entre membres » : « Ne versez rien avant d'être sur
  place, et ne demandez aucun paiement avant l'arrivée. Tout paiement entre membres, avant ou après l'arrivée,
  se fait à leurs risques : il n'engage que les membres concernés, jamais :app. »
- **Règle « Fraude ou arnaque »** montrée à un membre sanctionné : demander un paiement avant l'arrivée y est cité.

### 2. À la suspension

Une seule suspension, complète, comme aujourd'hui, depuis la fiche d'un compte ou en traitant un signalement.

| Réservation | À la suspension |
|---|---|
| En attente | annulée |
| Acceptée, pas commencée | annulée |
| Déjà commencée | gardée, l'autre membre est prévenu |

Les dates de l'annonceur se libèrent. Une réservation annulée ne revient pas à la réactivation.

### 3. Ce que reçoit l'autre membre

Dans le fil de la réservation, et par e-mail ou SMS selon ses préférences. Jamais un mot sur la suspension ni sur un
signalement. « visite » ou « séjour » selon la réservation ; « demande » si elle était en attente, « réservation » si
elle était acceptée.

- **Annulée, au client** : « Votre réservation de séjour « Studio meublé à Akwa » a été annulée par l'équipe Stay :
  l'annonceur n'est plus disponible. Nous sommes désolés pour ce contretemps. » Si elle était acceptée, en plus : « Ne
  versez rien. Les paiements se font entre membres : Stay ne peut pas les rembourser. » Et un lien « Voir d'autres
  annonces à Douala ».
- **Annulée, à l'annonceur** : « La réservation de séjour de Paul pour « Studio meublé à Akwa » a été annulée par
  l'équipe Stay : le client n'est plus disponible. Vos dates sont de nouveau libres. »
- **Déjà commencée** : « Awa n'est plus joignable dans l'app. Votre séjour « Studio meublé à Akwa » n'est pas annulé. Vous
  avez ses coordonnées sur la page de la réservation. » À l'annonceur : « Le séjour de Paul… n'est pas annulé. »
- **Compte réactivé, séjour encore en cours** : « Awa est de nouveau joignable dans l'app. »

### 4. Le membre suspendu

Son alerte et son fil « Compte suspendu » d'aujourd'hui, rien de plus. À son retour, il voit l'étape « Annulée par
l'équipe » dans le fil de ses réservations annulées.

### 5. Au back-office

« Suspendre » et « Traiter » avec « Compte suspendu » disent, avant de confirmer, ce qui arrivera : « 3 réservations
seront annulées, 1 séjour commencé est gardé. » L'équipe n'a rien à choisir.

## Ce qui ne change pas

- Compte supprimé : ses réservations à venir restent annulées, avec le texte actuel.
- Annonce désactivée seule : ses réservations continuent, et l'annonceur peut encore répondre.
- Comptes déjà suspendus à la mise en place : rien n'est annulé après coup.

## Découpage prévu

1. La consigne : demande, acceptation, publication, conditions (fr, en, de), règle « Fraude ou arnaque ».
2. Suspendre annule et prévient ; réactiver prévient ; fourni par le module Offer (contrat `MemberModeration`).
3. Le lien « Voir d'autres annonces » ; le décompte au back-office.
4. Textes fr, en, de ; tests ; `docs/blocage-et-suspension.md`.

## Critères de succès

- Après une suspension, il ne reste au compte aucune réservation en attente ou acceptée qui ne soit pas commencée.
- Chaque autre membre concerné est prévenu une seule fois par réservation, sans qu'on lui parle de suspension.
- Un séjour commencé n'est jamais annulé par une suspension.
- La consigne est visible en envoyant une demande, une fois acceptée, et en publiant une annonce.
- L'app n'a pas besoin d'une nouvelle version. Si un point l'exige, il est présenté avant d'être construit.
- Les tests des modules touchés passent.

## Choix par défaut, à confirmer

- **Une réservation qui commence le jour même** compte comme commencée : elle est gardée.
- **Une visite acceptée** est gardée seulement si elle est prévue le jour même.

## Ce que j'ai décidé seul

- **« Voir d'autres annonces : <région> »** au lieu de la ville : la recherche filtre par région, plus par ville (décision
  2026-12-05-recherche-sans-ville). Le lien est sur la page de la réservation, ouverte par « Ma réservation » du menu ⋮ du
  fil : un fil ne sait pas ouvrir une liste filtrée sans changer l'app.
- **« Réservation » partout**, même en attente : l'app ne dit plus « demande ».
- **Le téléphone d'un membre suspendu** reste visible depuis un séjour en cours ; sa page restait fermée à tous.
- **La consigne sur la page de la réservation** s'arrête quand le séjour commence.

## Ajouté ensuite par l'humain (2026-12-22)

- La consigne du client est la note orange du formulaire de réservation, sous le titre.
- L'annonceur a la sienne au formulaire « Accepter » : « Ne demandez aucun paiement avant l'arrivée. Tout paiement entre
  membres est à vos risques et n'engage pas Stay. »
- Pas d'aide sous le champ « Statut » d'une annonce : la consigne reste au message qui suit « Publier ».

## Ce qui a été fait

Suspendre annule et prévient, réactiver prévient (`MemberModeration`, `OfferModerationService`, `BookingService`) ; décompte
au back-office ; consigne au formulaire, à l'acceptation, à la publication, dans les conditions et la règle « Fraude ou
arnaque » ; textes fr, en, de ; `docs/reservations-compte-suspendu.md`. Suspension essayée sur la base locale MariaDB, dans
une transaction annulée.

## Ce que je n'ai pas vérifié

- Le rendu dans l'app et au back-office.
- Le SMS d'une annulation : coupé à 140 caractères, il peut perdre la fin du texte ; le fil l'a en entier.
