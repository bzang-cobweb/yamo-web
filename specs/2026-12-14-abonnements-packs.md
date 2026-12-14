# 2026-12-14 — Abonnements d'offres en packs

Validation : validé par l'humain le 2026-12-14 (« oui je valide mais une offre publiée n'entre pas d'elle même dans
un pack. c'est toujours manuel »).

## Ce que j'ai compris

Demande de l'humain (chat du 2026-12-14) : « c'est mieux de tout faire en pack. donc on garde les formules actuelles
qu'on modifie en pack qui indique le nombre d'offres par formule ».

Aujourd'hui, un abonnement couvre **une** offre : la formule (durée, prix, pays) est prise pour l'offre, et sa
validation prolonge les dates d'affichage de cette offre. Demain, pour les offres, **tout abonnement est un pack** :
la formule dit combien d'offres elle couvre, et l'abonnement pris couvre jusqu'à ce nombre d'offres du même compte,
sur une seule période.

| Sujet | Lecture retenue |
|---|---|
| Formules | Les formules d'offres existantes restent ; chacune reçoit un **nombre d'offres** (obligatoire, 1 au moins ; 1 pour les formules existantes). Prix fixe par pack, par pays, comme aujourd'hui. |
| Qui détient le pack | Le **compte** propriétaire des offres. Un pack ne couvre que des offres de son compte et de son pays (la formule est par pays). |
| Partenaires | **Inchangés** : leurs formules, leurs abonnements, leur prolongation et leur back-office restent tels qu'aujourd'hui ; le nombre d'offres n'existe que sur les formules d'offres. |
| Entrer dans un pack | **Toujours manuel** : sur la page d'une offre sans pack, « Choisir un abonnement » propose les packs actifs du compte qui ont une place libre, puis les formules (un nouveau pack). L'offre ajoutée à un pack prend ses dates d'affichage. Rien n'entre d'office. |
| Nouveau pack | Prendre une formule depuis une offre crée un pack qui contient cette offre. La formule gratuite d'office (décision 2026-12-13-abonnement-gratuit-d-office) reste : à la première publication, l'offre prend le pack gratuit, qu'elle occupe ; les autres offres y entrent à la main. |
| Libérer une place | Une offre dépubliée, retirée ou supprimée quitte son pack ; sa place se libère pour une autre offre. |
| Dates | Les dates d'affichage sont celles du pack ; chaque offre du pack les recopie (ce qui garde les pastilles, l'affichage et l'accueil tels quels). |
| Prolonger | « Prolonger » sur la page d'une offre prolonge **son pack** : toutes ses offres avec. |
| Fin du pack | Toutes ses offres cessent d'être affichées ensemble ; la page de chacune propose de prolonger. |
| Formule gratuite d'office | Gardée : une offre sans pack prend la formule gratuite (un pack gratuit de N offres) ; « une seule fois » se lit désormais **une fois par compte**. |
| Changer de pack | Hors périmètre : pas de passage d'un pack de 5 à 10 en cours de période ; on prend un nouveau pack. |
| Messages d'abonnement | Le fil d'abonnement reste celui de l'offre depuis laquelle le pack a été pris (validation, refus, messages avec l'équipe). |
| Données existantes | Chaque abonnement d'offre existant devient un pack de 1 qui contient son offre ; migration additive et réversible. |

## Découpage prévu

1. Audit (`bza-dev:auditor`) du module Subscription et de l'abonnement d'une offre (formules, `SubscriptionService`,
   `HasSubscriptions`, `ExtendAction`, listes des formules et de l'historique, back-office).
2. Base : nombre d'offres sur la formule ; rattachement d'une offre à son pack ; migration des abonnements existants.
3. Service : prendre, valider, prolonger un pack ; entrée et sortie d'une offre ; dates recopiées sur ses offres ;
   formule gratuite d'office et « une seule fois » par compte.
4. Ce que voit le propriétaire, servi par le serveur : sur la liste des formules, « Jusqu'à N offres » ; sur la page
   de l'offre, son pack et ses places (« 3 offres sur 5 ») ; l'historique des abonnements.
5. Back-office : le nombre d'offres sur la formule (champ et colonne) ; les offres d'un abonnement.
6. Tests, décisions au registre, doc.

## Critères de succès (état observable)

- Au back-office, une formule d'offre porte un nombre d'offres ; les formules existantes valent 1.
- Un compte qui prend une formule de N offres peut y ajouter à la main, depuis la page de chacune, jusqu'à N offres,
  toutes avec les mêmes dates d'affichage ; une fois le pack plein, il n'est plus proposé. Aucune offre n'entre
  d'office dans un pack existant.
- Prolonger depuis une offre prolonge toutes les offres de son pack ; à sa fin, aucune n'est plus affichée.
- Dépublier ou supprimer une offre libère sa place ; le pack est de nouveau proposé aux autres offres.
- Les partenaires et leurs abonnements se comportent comme avant.
- Les abonnements existants continuent d'afficher leurs offres aux mêmes dates.
- L'app n'est pas modifiée, sauf accord de l'humain si un écran ne peut pas être servi.
- La suite web complète passe ; aucune dépendance ajoutée ; migrations additives et réversibles.

## Points à trancher

1. ~~**Détenteur**~~ — tranché par l'humain (chat du 2026-12-14) : « je veux garder les abonnements actuels pour les
   partenaires. c'est pour les offres que je veux mettre en place les packs ». Le pack est détenu par le compte
   propriétaire des offres ; les partenaires et leurs abonnements ne changent pas.
2. ~~**Entrée d'office**~~ — tranché par l'humain : non, l'entrée dans un pack est toujours manuelle.
3. ~~**Formule gratuite**~~ — validé : un pack gratuit couvre N offres aussi, une fois par compte.

## Ce que j'ai décidé seul

Voir `.ia/context/decisions/2026-12-14-packs-choix-de-mise-en-oeuvre.md` : pack en table à part ; un abonnement pris
depuis une offre dans un pack le prolonge, son fil est celui de cette offre ; « une seule fois » et la formule gratuite
d'office par compte ; une offre quitte aussi son pack si elle change de compte ou de pays.

## Ce qui a été fait

Base (`subscriptions.max_items`, `subscription_packs`, `offers.subscription_pack_id`,
`user_subscriptions.subscription_pack_id`, reprise des abonnements existants en packs de 1) ; service (ouvrir,
prolonger, entrer, quitter) ; formulaire « Prolonger » (packs puis formules) ; page d'une offre (« Pack · 3 sur 5
offres ») ; historique ; « Tarifs » (« Jusqu'à N offres ») ; back-office (champ, colonnes). `SubscriptionPackTest` ;
suite complète verte (1274). QA indépendante : GO (`.ia/runs/2026-12-14-abonnements-packs/02-qa-check.md`), son écart
majeur corrigé.

## Ce que je n'ai pas vérifié

Le rendu dans l'app et au back-office ; une vraie concurrence de deux requêtes sur la dernière place ; les traductions
anglaises et allemandes relues par un locuteur.

## Ce qui reste en suspens

Les écarts mineurs assumés de la décision ci-dessus (prise d'office non verrouillée par compte, abonnement validé après
dépublication, passage d'un pack échu à un autre, jours perdus à la dépublication, dates modifiées à la main).
