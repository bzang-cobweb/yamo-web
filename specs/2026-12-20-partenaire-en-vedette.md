# Contrat — Mettre un partenaire en vedette par un abonnement

- **Demande** : « mais je ne vois pas l'abonnement pour la mise en avant du partenaire », puis « Oui, la construire »
  (humain, chat du 2026-12-20).
- **Validation** : validé par l'humain le 2026-12-20 (« Valider le contrat »).

## Ce que j'ai compris

Aujourd'hui, un partenaire passe « en vedette » (en tête du carrousel de l'accueil, tiré au hasard entre vedettes) par
une date saisie à la main dans le back-office (`featured_until`). Les annonces, elles, achètent leur mise en avant comme
un abonnement (contrat 2026-12-18-mise-en-avant-par-packs, qui avait laissé les partenaires de côté).

Il s'agit de donner au partenaire la même chose que « À la une » pour une annonce :

1. **Une formule « En vedette »** pour les partenaires, créée dans le back-office comme les autres formules (type
   `partner_featured`, par pays, durée, prix, gratuite possible).
2. **Sur la page du partenaire** (ses comptes administrateurs) : un lien « En vedette ».
   - Sans abonnement : il ouvre directement les formules dans un panneau, avec en tête l'explication détaillée (en tête
     du carrousel de l'accueil pendant la durée choisie, tiré au hasard entre partenaires en vedette, il faut être
     affiché, comment payer).
   - Avec un abonnement : sa page (statut, période, paiement et référence, refus, messages avec l'équipe, « Prolonger »,
     « Supprimer » quand il ne court pas) et ses statistiques du carrousel sur 30 jours.
3. **Le paiement et la validation** comme les autres abonnements : gratuite validée aussitôt ; payante en attente,
   validée par l'équipe dans le back-office, avec son fil de messages.
4. **Être en vedette** = avoir un abonnement « En vedette » en cours. **Plus de dates saisies à la main**
   (« supprimer les colonnes des dates saisies à la main ») : la colonne `featured_until` des partenaires est supprimée
   (aucun partenaire n'en a une aujourd'hui en local, l'app n'est pas déployée : pas de reprise) ; dans le back-office,
   les champs « Début », « Fin » et « En vedette jusqu'au » de la fiche d'un partenaire et la colonne « En vedette
   jusqu'au » de leur liste sont retirés. La période d'affichage d'un partenaire vient déjà de son abonnement ; sa mise en
   avant viendra de son abonnement « En vedette ».

## Découpage prévu

1. Modèle : le partenaire porte son pack de mise en avant (`featured_pack_id`, migration additive) à côté de son pack
   d'abonnement. Le type `partner_featured` est déclaré comme type de mise en avant.
2. Service : la prise de formule de mise en avant (`requestPromotion`) accepte un partenaire. **Point délicat** : elle
   suppose aujourd'hui une cible qui « rejoint » un pack (annonce) ; un partenaire possède son pack. Je généraliserai par
   type plutôt que par modèle, pour ne pas changer l'abonnement normal du partenaire.
3. Route `POST /partners/{id}/promote` ; formulaire de formules (`subscription.extend`) pour ce type.
4. Page du partenaire : le lien « En vedette » et la page de l'abonnement, sur le modèle des annonces.
5. Carrousel de l'accueil et page « Partenaires » : « en vedette » lu sur le pack en cours au lieu de la date.
6. Back-office : le type dans les formules ; les champs et la colonne de dates retirés ; l'abonnement visible et
   validable comme les autres.
7. Suppression de la colonne `featured_until` (migration à part, `down()` la recrée vide).

## Critères de succès

- Un administrateur de partenaire voit « En vedette » sur la page de son partenaire, choisit une formule, et, une fois
  validée, son partenaire passe en tête du carrousel de l'accueil jusqu'à la fin de l'abonnement.
- Sans abonnement, le lien ouvre les formules en un geste ; avec, sa page montre statut, paiement, messages et
  statistiques du carrousel sur 30 jours.
- L'abonnement normal du partenaire (son affichage) fonctionne exactement comme avant.
- Plus aucune date saisie à la main sur un partenaire : ni colonne `featured_until`, ni champ de date dans sa fiche du
  back-office.
- L'app n'a pas besoin d'une nouvelle version (tout est servi).
- Les tests des modules Partner, Subscription et Offer passent.

## Questions ouvertes (défaut appliqué sans réponse)

- **Qui peut l'acheter** : les administrateurs du partenaire seulement (défaut), comme son abonnement normal.
- **Faut-il être affiché pour l'acheter** : oui, comme une annonce (défaut).
- **Libellé** : « En vedette » (défaut), plutôt que « À la une ».

## Ce que j'ai décidé seul

- **Mise en avant reconnue par type** : `SubscribableTypes::isPacked()` dit « en packs » un type dont le modèle est
  `Packable`, ou une mise en avant (colonne à elle) d'un modèle `Promotable`. Nouveau contrat `Promotable` (que
  `Packable` étend) : l'abonnement normal du partenaire (`partner`) reste hors packs.
- **Le propriétaire d'un pack** (`SubscriptionPack::owner()`) n'est jamais celui d'une mise en avant : le partenaire y est
  mis en avant, il ne possède pas ce pack. Ses administrateurs le gèrent tous (`SubscriptionPackPolicy::manage`).
- **Qui détient le pack** : celui qui l'a pris, sinon le premier administrateur.
- **Règle `promote`** du partenaire : un administrateur, quand le partenaire est affiché, indépendamment de la règle
  « Prolonger » de son abonnement à lui. Le formulaire des formules l'utilise pour une mise en avant quand la cible en a
  une (`extend` sinon).
- **Formules de mise en avant de plusieurs mois** : elles sont maintenant proposées (avant, seuls 1 mois ou gratuit
  l'étaient pour tout type en packs, alors que le back-office permettait d'autres durées). Vaut aussi pour « À la une »
  et « En vedette dans la région » des annonces.
- **Textes par type** : `promotion.{type}.view|pending_text|validated_text` quand ils existent (le partenaire), sinon
  ceux des annonces ; le message de paiement reçu dit « la mise en avant de « … » court jusqu'au … » (sans accord).
- **Liste du back-office** : la colonne « En vedette jusqu'au » lit la fin du pack, au lieu d'être retirée (ce n'est plus
  une date saisie à la main).
- **Statistiques du carrousel** : sur la page « En vedette » (plus sur la page « Abonnement »), et dans « Statistiques ».
- **Formule locale** : une formule « En vedette » (1 mois, 10 000 FCFA, Cameroun) créée dans la base locale, copie de
  celle d'« À la une », pour voir le lien.

## Ce qui a été fait

Migrations `partners.featured_pack_id` puis suppression de `partners.featured_until` ; type `partner_featured`
déclaré ; route `POST /partners/{id}/promote` ; modèle `Partner` (pack « En vedette », portées, `Promotable`) ; carrousel
de l'accueil et page « Partenaires » lus sur le pack ; page du partenaire (lien et page « En vedette ») ; back-office
(dates retirées, colonne sur le pack) ; textes fr, en, de ; fabrique `featuredUntil()` ; tests (parcours complet, ordre
des vedettes). Suites Partner, Subscription, Offer, Conversation : 518 tests verts.

## Ce que je n'ai pas vérifié

- Dans l'app (simulateur) : le lien, le panneau des formules, la page « En vedette ».
- Le back-office : création d'une formule `partner_featured`, validation d'un achat, colonne de la liste.
- Les notifications et le fil d'un abonnement « En vedette » au-delà de leurs textes.

## Ce qui reste en suspens

- La formule « En vedette » de production est à créer dans le back-office.
