# 2026-12-18 — Mise en avant des annonces par packs

Validation : validé par l'humain le 2026-12-18 (« Je valide »), avec les défauts des quatre points à trancher.

> **Révisé le 2026-12-18** (décision 2026-12-18-mise-en-avant-comme-abonnement-partenaire) : une mise en avant est
> toujours pour une seule annonce, son pack à elle, comme l'abonnement d'un partenaire ; plus d'achat depuis des
> « Tarifs », ni de pack de mise en avant dans « Mes packs » ou à choisir depuis l'annonce.

## Ce que j'ai compris

Demande de l'humain (chat du 2026-12-18) : vendre la mise en avant d'une annonce **comme un pack**, créé à chaque
achat ; « garder 1 mois la mise en avant et boosted. supprimer les colonnes dans offers les dates du pack font foi ».

Aujourd'hui, deux dates posées à la main au back-office mettent une annonce en avant : `offers.featured_until`
(« En vedette jusqu'au » : bloc « À la une » de l'accueil, épinglée en tête de la recherche) et `offers.boosted_until`
(« En vedette dans la région jusqu'au » : en tête du carrousel de sa région). Rien ne s'achète, et le propriétaire ne
voit rien.

Demain, une mise en avant **s'achète comme un pack** et ses dates font foi :

| Sujet | Lecture retenue |
|---|---|
| Deux nouvelles sortes de packs | `offer_featured` (« À la une ») et `offer_boosted` (« En vedette dans la région »), à côté de `offer` (publication) et `partner` : même table `subscription_packs`, colonne `type` existante. |
| Formules | Dans la table des formules (`subscriptions`), types `offer_featured` et `offer_boosted`, réglées au back-office comme les autres : pays, **mois** (1 en pratique, pas de durée en jours), nombre de places, prix, période, « une seule fois ». |
| Lien annonce → pack | Deux colonnes sur `offers` : `featured_pack_id` et `boosted_pack_id`. `subscription_pack_id` reste le pack de **publication**, qui porte la période d'affichage ; une mise en avant n'y touche pas. Une annonce est au plus dans un pack de chaque sorte. |
| En avant maintenant | Une annonce est à la une tant que son pack `offer_featured` court (sa fin aujourd'hui ou plus tard), en vedette dans sa région tant que son pack `offer_boosted` court. L'ordre « la date la plus lointaine d'abord » de la recherche lit la fin du pack. |
| Colonnes supprimées | `offers.featured_until` et `offers.boosted_until` disparaissent (migration ; le retour arrière recrée les colonnes vides). L'app n'est pas déployée : les dates locales sont perdues sans reprise. |
| Acheter | Comme un pack de publication : « Tarifs » de la sorte → « Prendre ce pack » → « En attente de paiement » avec référence, indications de paiement et fil avec l'équipe → validation ou refus au back-office → le pack démarre le jour de sa validation. Prolonger depuis la page du pack. |
| Depuis une annonce | Sur la page d'une annonce publiée, une ligne par sorte : « Mettre à la une » / « Mettre en vedette dans la région » ouvre le choix parmi les packs de cette sorte du compte, validés, en cours, avec une place ; aucun : le lien vers les « Tarifs » de cette sorte. Dans un pack : « À la une jusqu'au … », qui mène au pack. |
| Filtres de « Mes annonces » | Un filtre « Mise en avant », en puces comme le statut, plusieurs à la fois : « À la une » et « En vedette dans la région » ; une annonce passe si son pack de cette sorte court aujourd'hui. Demande de l'humain : « dans filtres mes annonces ajouter ces 2 filtres ». |
| Mes packs | Les packs des trois sortes, chacun avec ce qu'il est (« Pack À la une », « Pack en vedette dans la région ») ; ajouter, retirer une annonce, renommer, supprimer : comme aujourd'hui. |
| Qui entre | Une annonce publiée du compte et du pays du pack. Archivée, supprimée, changée de compte ou de pays : elle quitte ses packs, comme son pack de publication. |
| Back-office | Les deux champs de dates de l'annonce sont remplacés par ses packs de mise en avant, en lecture, avec un lien vers chacun ; la liste des abonnements et des packs filtre les nouvelles sortes. Le filtre « En vedette » de la liste des offres lit le pack. |
| Sans paiement appliqué | Inchangé : « À la une » complète avec les mieux notées ; le carrousel de région tire les autres au hasard. |
| Partenaires | Inchangés (`partners.featured_until` reste). |
| Données de démo | Le seeder crée des packs `offer_featured` validés au lieu de poser `featured_until`. |

## Découpage prévu

1. Audit (`bza-dev:auditor`) : packs et formules typés (`SubscribableTypes`, `SubscriptionPack::members`, achat,
   validation, prolongation, « Choisir un pack », « Mes packs », « Tarifs »), et tout usage de `featured_until` et
   `boosted_until` (accueil, recherche, back-office, seeder, tests).
2. Le type de pack déclare sa colonne sur la cible (`subscription_pack_id`, `featured_pack_id`, `boosted_pack_id`) :
   membres, places, entrée et sortie lisent cette colonne. Migration additive des deux colonnes.
3. `Offer` : « à la une » et « en vedette dans la région » lus sur les packs ; accueil et recherche ; suppression des
   deux colonnes ; back-office ; seeder.
4. Achat : « Tarifs » des deux sortes ; lignes de la page d'une annonce ; « Mes packs » ; fil, notifications ; les deux
   filtres de « Mes annonces ».
5. Traductions fr, en, de ; `queue:restart`.
6. Tests, décisions au registre, QA indépendante.

## Critères de succès (état observable)

- Un annonceur achète un pack « À la une » d'un mois depuis ses « Tarifs » ; il le voit « En attente de paiement » dans
  « Mes packs » ; l'équipe le valide au back-office ; il y met une annonce publiée depuis la page de l'annonce ; elle
  apparaît dans le bloc « À la une » et en tête de la recherche jusqu'à la fin du pack incluse, plus après.
- Même parcours pour « En vedette dans la région » : l'annonce passe en tête du carrousel de sa région.
- Une annonce dans un pack de mise en avant garde sa période d'affichage, celle de son pack de publication.
- Dans « Mes annonces », le filtre « À la une » ne garde que les annonces dans un pack « À la une » en cours, « En
  vedette dans la région » de même ; les deux cochés : l'une ou l'autre.
- Prolonger un pack de mise en avant prolonge la mise en avant de toutes ses annonces.
- `offers` n'a plus de colonnes `featured_until` ni `boosted_until`.
- Les packs de publication et les partenaires se comportent comme avant.
- L'app n'est pas modifiée, sauf accord de l'humain si un écran ne peut pas être servi.
- La suite web complète passe ; aucune dépendance ajoutée.

## Points à trancher

1. **Mise en avant à la main au back-office** — aujourd'hui l'équipe pose une date sans achat. Lu : plus de saisie
   directe ; pour offrir une mise en avant, l'équipe crée une formule gratuite (« une seule fois » au besoin). Autre
   lecture : un bouton du back-office qui crée un pack validé pour l'annonce, sans formule. Défaut : la première.
2. **Places d'un pack de mise en avant** — lu : réglées par formule, comme les packs de publication (1 place, 3
   places…) ; on peut changer d'annonce en cours de pack. Autre lecture : toujours 1 place, l'annonce choisie à
   l'achat. Défaut : la première.
3. **Annonce non affichée** — une annonce publiée mais hors de sa période d'affichage (pack de publication expiré, avec
   paiement appliqué) peut-elle entrer dans un pack de mise en avant ? Lu : oui, elle n'apparaît simplement nulle part
   tant qu'elle n'est pas affichée ; la page de l'annonce le signale déjà. Autre lecture : refuser l'entrée. Défaut :
   la première.
4. **Pack gratuit** — lu : aucun pack de mise en avant n'est donné d'office (le pack gratuit à la première publication
   reste un pack de publication). Défaut : celui-là.

## Ce que j'ai décidé seul

- Les deux filtres de « Mes annonces » sont deux puces d'un même filtre « Mise en avant », comme « Statut » : une
  annonce passe si elle a l'une des mises en avant choisies.
- Le registre des types (`SubscribableTypes`) déclare pour chaque type la colonne de la cible (`subscription_pack_id`
  par défaut, `featured_pack_id`, `boosted_pack_id`) ; un type de mise en avant est un type en packs sur une autre
  colonne. Les opérations d'une cible (choisir, prendre, entrer, quitter) prennent le type, la publication par défaut.
- Choisir un pack de mise en avant depuis une annonce : `POST /api/v1/offers/{offer}/promote/{type}`, avec la règle
  `extend` de l'annonce ; prendre un pack : la route existante `subscription-packs/take/{type}/{id}`.
- Repassée en brouillon, une annonce quitte ses packs de mise en avant (publiée seulement) et garde son pack de
  publication ; archivée ou supprimée, elle les quitte tous.
- `withCount('members')` part d'un pack sans type : remplacé par `withMembersCount()`, un compte par type.
- « Mes packs » : la sorte devant les places d'un pack de mise en avant (« À la une · 1/1 annonce »).
- Back-office : la fiche de l'annonce montre le nom et la fin de ses packs de mise en avant, sans lien (il n'existe pas
  de page de pack au back-office) ; les colonnes de la liste lisent la fin du pack.
- Fabrique : `featuredUntil()`, `boostedUntil()` et `OfferFactory::promote()` remplacent les dates dans les tests.

## Ce qui a été fait

- Migrations `2026_12_24_101200_add_promotion_packs_to_offers` et `2026_12_24_101300_drop_featured_and_boosted_until_from_offers`,
  jouées en local.
- Modules Subscription (registre, trait, service, formulaires, « Tarifs » des deux sortes, libellés, back-office des
  abonnements) et Offer (modèle, accueil, recherche, page d'une annonce, « Mes annonces », « Mes packs », liste et
  retrait des annonces d'un pack, fils de messages, back-office, seeder), traductions fr, en, de.
- Tests : `OfferPromotionPackTest` (3 tests) et tests existants adaptés ; suite complète verte (1298).
- Vérifié sur l'émulateur : les deux lignes de la page d'une annonce et le panneau « Mettre à la une ».
- QA indépendante : GO, 0 bloquant (`.ia/runs/2026-12-18-mise-en-avant-par-packs/02-qa-check.md`).

## Ce que je n'ai pas vérifié

- Prolonger un pack de mise en avant : vrai par construction (l'annonce lit la fin du pack), sans test dédié.
- Le retour arrière réel des deux migrations (lu, pas joué).
- L'achat jusqu'au bout sur l'émulateur (le panneau affiché, pas envoyé).

## Ce qui reste en suspens

- Les clés de traduction `offer.featured_until` et `offer.boosted_until` servent encore de libellés au back-office
  (« En vedette jusqu'au ») : nom sans effet, à renommer si on y touche.
- Aucun badge « À la une » sur les cartes pour les visiteurs (non demandé).
