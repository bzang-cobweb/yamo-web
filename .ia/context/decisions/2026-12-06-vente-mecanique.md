Remplacée (en partie) par : 2026-12-06-vente-type-offre.md

# `2026-12-06` — Vente : la mécanique retenue

Complète : 2026-12-06-contrat-vente.md, 2026-12-06-vente-arbitrages-audit.md

- **Type** : conséquence de conception
- **Ce qui est retenu** :
  - **Moteur de formulaires** (`packages/form`, app `features/form`) : `Field::alsoVisibleWhen()` (conditions toutes à remplir, servies dans `visible_when_also`) ; une option peut avoir plusieurs parents (`parent` = liste, servie en `parent` + `parents`) ; `Step::visibleWhen()` (servi dans `steps[].visible_when`) : l'app saute une étape cachée et valide une étape par son rang dans toutes les étapes. Une condition qui admet `''` admet aussi un champ absent (`null` dans `exclude_unless`). Le back-office (Filament) applique toutes les conditions et n'applique pas la vérification du parent d'une liste dépendante (elle lirait le parent sans le préfixe `details.`).
  - **Louer / Vendre** : attribut `transaction` (`rent` | `sale`) dans `details`, facultatif ; absent = à louer (`TransactionEnum::of`, `RentalDomain::RENT_VALUES = ['rent', '']`). Pas de migration : les offres existantes restent sans clé, lues comme à louer partout (conditions, filtres `whereNull … orWhere != sale`).
  - **Prix** : deux champs, `price` (loyer, pour louer) et `sale_price` (prix de vente, sans unité, pour vendre), enregistrés dans la colonne `price` (`OfferService`). `Domain::priceLabelFor()`, `priceNote()` (« Négociable », ajouté à `formattedPrice()`), `priceConditions()`, `isSale()`, `detailValues()`.
  - **Étapes** : « Prix et disponibilité » et « Règles » pour louer, « Prix » pour vendre (statut dans les deux). Une étape ouverte seule montre ses champs dans l'ordre de l'étape. « Informations » ne liste que les étapes de l'offre.
  - **Terrain** : `land` ; pièces, chambres, salles de bain, équipements cachés ; `rental_type` dépend du type de bien (longue durée pour tous, meublée et colocation pour les biens bâtis) ; `land_title` (oui / non) pour une vente de terrain.
  - **Demandes** : `Domain::bookingTypes()` (liste) ; une meublée à louer : séjour puis visite ; sinon visite. Formulaire d'une meublée : `type` (séjour / visite, séjour par défaut et si absent), champs du séjour, `visit_date` pour la visite. Bouton « Demander » (meublée) / « Demander une visite ». Une visite en attente par offre et par membre (ses séjours ne comptent pas). Plusieurs visites le même jour ne sont plus un chevauchement au calendrier. `BookingEditForm` reprend le type de la demande.
  - **Lignes « Info » d'une visite** : vente → « Prix de vente » ; meublée → « Prix par jour » ; sinon le détail mensuel.
  - **Avis** : pas d'avis sur une offre à vendre (`OfferPolicy::review`, `Offer::showsReviews`, `InviteReviewsCommand`).
  - **Recherche** : `Domain::leadingFilters()` ; « Je cherche à » louer / acheter (segmenté, louer par défaut) en tête ; type de location et disponibilité pour louer seulement ; `transaction` suit le maximum du curseur « Prix ».
  - **Démo** : visiteur 3 : maison, chambre et terrain à vendre, terrain à louer ; deux visites le même jour sur le studio meublé du membre ; le membre demande à visiter la maison à vendre.
- **Motif** : réaliser le contrat sans migration de données et en gardant compatibles les envois sans les nouveaux champs.
- **Portée** : web (Offer, packages/form, seeders, tests) et app (moteur de formulaires) ; l'app n'est pas encore publiée.
- **Tranché par** : session, 2026-12-06
