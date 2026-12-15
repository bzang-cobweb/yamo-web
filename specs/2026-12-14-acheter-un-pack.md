# 2026-12-14 — Acheter un pack, sans passer par une offre

Validation : validé par l'humain le 2026-12-14 (« Je valide »), avec les défauts des trois points à trancher.

## Ce que j'ai compris

Demande de l'humain (chat du 2026-12-14) : « B parce que maintenant c'est le pack qu'on achète mais on garde la
possibilité de sélectionner un pack (selon paiement et si gratuit) depuis une offre ».

Aujourd'hui, un pack ne s'ouvre que depuis une offre publiée : l'abonnement est pris **pour l'offre**, et à sa
validation un pack s'ouvre et l'offre y entre. Demain, **l'annonceur achète un pack** : le pack est ce qui s'abonne, ce
qui se paie, ce qui se prolonge et ce dont on parle avec l'équipe. Les offres ne font qu'y prendre une place.

| Sujet | Lecture retenue |
|---|---|
| Acheter | Depuis « Tarifs » (offres) : chaque formule devient touchable et ouvre « Prendre ce pack » (récapitulatif, prix, confirmation). « Mes packs » est toujours dans « Espace annonceur », même sans pack, avec « Acheter un pack » qui mène à « Tarifs ». |
| Avant paiement | Le pack apparaît dans « Mes packs » avec « En attente de paiement », sa référence et les instructions de paiement. On ne peut pas encore y mettre d'offres. |
| Validation | L'équipe valide le paiement au back-office, comme aujourd'hui : le pack démarre ce jour-là pour ses mois. Refusé : il reste dans « Mes packs », « Refusé » et son motif. |
| Gratuit | Pris sans paiement, validé aussitôt, une fois par compte. Toujours donné d'office à la première offre publiée d'un compte qui n'a jamais eu de pack ; il peut aussi être pris depuis « Tarifs ». |
| Depuis une offre | « Choisir un pack » propose seulement les packs du compte **payés (validés) ou gratuits**, en cours, avec une place libre. Aucun : le lien « Acheter un pack » vers « Tarifs ». On n'achète plus depuis une offre. |
| Prolonger | Sur la page du pack (« Prolonger ce pack ») : une formule de sa taille, payée puis validée, allonge le pack et toutes ses offres. Sur la page d'une offre dans un pack, sa ligne d'abonnement mène à son pack. |
| Messages avec l'équipe | Le fil d'abonnement est celui du **pack** : demande, validation, refus, messages ; prévenu : le compte qui détient le pack. |
| Back-office | La liste des abonnements montre le pack (« Pack 5 offres », son compte) à la place de l'offre ; valider, refuser, écrire : inchangé. |
| Données existantes | Supprimées en base locale à la demande de l'humain (« faire un truncate des abonnements issus d'une offre », « Oui, tout supprimer ») : abonnements pris depuis une offre, leurs conversations, les packs. L'app n'étant pas déployée, l'ancien parcours (un abonnement pris pour une offre) n'est plus géré : tout abonnement d'offres est pris pour un pack. |
| Partenaires | Inchangés. |

## Découpage prévu

1. Audit (`bza-dev:auditor`) : prise, validation, refus, messages et notifications d'un abonnement ; « Tarifs » ;
   « Mes packs » ; formulaire « Prolonger » d'une offre ; back-office des abonnements.
2. Le pack devient ce qui s'abonne et ce dont on parle : un pack créé à l'achat, sans dates jusqu'à sa validation ; son
   fil d'abonnement ; ses destinataires.
3. Acheter et prolonger depuis « Tarifs » et la page d'un pack ; « Mes packs » toujours visible, avec l'état du paiement.
4. Depuis une offre : choisir un pack seulement ; lien vers « Tarifs » ; ligne d'abonnement vers son pack.
5. Back-office : le pack dans la liste des abonnements.
6. Tests, décisions au registre, QA indépendante.

## Critères de succès (état observable)

- Un annonceur sans offre peut acheter un pack depuis « Tarifs » ; il le voit « En attente de paiement » dans « Mes
  packs » avec sa référence ; l'équipe le valide au back-office ; il peut alors y mettre ses offres, brouillons compris.
- Depuis la page d'une offre, seuls les packs validés ou gratuits, en cours, avec une place, sont proposés ; on ne peut
  plus y acheter.
- Prolonger un pack depuis sa page allonge toutes ses offres après validation.
- Les messages et étapes d'un achat sont dans le fil du pack.
- Le pack gratuit est toujours donné à la première publication d'un compte qui n'a jamais eu de pack.
- Les partenaires se comportent comme avant.
- L'app n'est pas modifiée, sauf accord de l'humain si un écran ne peut pas être servi.
- La suite web complète passe ; aucune dépendance ajoutée ; migrations additives et réversibles.

## Points à trancher

1. **Acheter depuis une offre** — lu : plus possible, l'offre ne fait que choisir un pack existant (« on garde la
   possibilité de sélectionner un pack »). Autre lecture : garder aussi l'achat depuis l'offre, qui y entre une fois
   validé. Défaut : la première.
2. **Offres avant paiement** — lu : aucune tant que le pack n'est pas validé. Autre lecture : les y mettre d'avance,
   affichées seulement après validation. Défaut : la première.
3. **Début du pack** — lu : le jour de la validation (pas le jour de l'achat). Défaut : celui-là.

## Ce que j'ai décidé seul

- Le pack est ce qui s'abonne (`SubscriptionPack` implémente `Subscribable` et `Conversable`, type `pack` déclaré sans
  formules) : la référence porte « PK », la conversation d'abonnement est la sienne, son en-tête « Pack 5 offres ».
- `SubscriptionService::request` refuse une offre ; `buyPack` crée le pack sans dates puis son abonnement, verrouillé par
  compte ; le pack gratuit d'office passe par `buyPack`, puis l'offre y entre.
- « Pack » sur la page d'une offre (brouillons compris) : vers son pack, « Choisir un pack », ou « Tarifs ».
- « Concerne : Offres » de « Messages » compte les conversations des packs ; le sujet « Abonnement » est celui des packs.
- Un pack refusé se reprend depuis sa page (« Prolonger ce pack »).
- « Prendre ce pack » dans un panneau à la hauteur de son contenu (décision 2026-12-14-prendre-un-pack-en-panneau).

## Ce qui a été fait

Achat depuis « Tarifs » (`PackBuyForm`, `POST v1/subscription-plans/{plan}/packs`), prolongation depuis la page du pack
(`POST v1/subscription-packs/{pack}/extend`), « Mes packs » toujours visible avec l'état du paiement, page d'un pack
(« Paiement et messages », « Prolonger ce pack »), page d'une offre, notifications d'un pack, back-office, conversations.
Tests : `PackPurchaseTest` et tests existants réécrits ; suite complète verte (1277). QA indépendante : GO
(`.ia/runs/2026-12-14-acheter-un-pack/01-qa-check.md`), trois écarts mineurs.

## Ce que je n'ai pas vérifié

Le rendu dans l'app et au back-office ; la concurrence sur MariaDB ; les e-mails et SMS réels ; les traductions
anglaises et allemandes relues par un locuteur.

## Ce qui reste en suspens

Les mineurs de la QA : deux premières publications simultanées d'un compte peuvent faire échouer la seconde au lieu de
l'ignorer ; plusieurs achats payants en attente d'une même formule sont possibles ; une formule inactive répond 422.
Le code des abonnements pris pour une offre elle-même (fil, historique) reste, inutilisé pour les offres.
