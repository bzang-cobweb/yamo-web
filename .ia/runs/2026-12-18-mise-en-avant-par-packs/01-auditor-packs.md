# 01 — Audit : packs typés et mise en avant (chantier 2026-12-18-mise-en-avant-par-packs)

STATUT : TERMINÉ (lecture seule ; aucun fichier du projet modifié ; pas de spec `spec_*.json` produite : le prompt limite l'écriture à ce rapport).

Convention de ce rapport : les types sont nommés **`offer_featured`** et **`offer_boosted`** (précision du coordinateur), valeurs de la
colonne `type` existante de `subscriptions` et `subscription_packs` (`string(30)`, assez long). Colonnes cibles : `offers.featured_pack_id`,
`offers.boosted_pack_id`. « À généraliser » = endroit qui suppose aujourd'hui colonne cible = `subscription_pack_id` ou type de pack = type de la cible.

---

## 1. Packs typés (Modules/Subscription)

### 1.1 Registre `SubscribableTypes` (Modules/Subscription/app/Support/SubscribableTypes.php)
- `register($type, $model, $route, $parameter, $plans=true)` l.25 : table `type => {model, route, parameter, plans}`. Aucune notion de colonne cible.
- `models()` l.35, `isPacked($type)` l.41 (vrai si le modèle est `Packable`), `keys()` l.53 (types avec formules au back-office),
  `typeOf(Model)` l.59 : **premier type enregistré** dont `$model instanceof` — si `offer_featured`/`offer_boosted` sont enregistrés avec
  `Offer::class`, `typeOf($offer)` reste `offer` seulement s'ils sont enregistrés **après** `offer` (ordre d'appel des providers).
  `find($type,$id)` l.71, `route($type)` l.83.
- Enregistrements : `offer` → Modules/Offer/app/Providers/OfferServiceProvider.php:147 ; `partner` → Modules/Partner/app/Providers/PartnerServiceProvider.php:127 ;
  `pack` (plans:false) → Modules/Subscription/app/Providers/SubscriptionServiceProvider.php:95 ; singleton l.62.
- Piège : `UserSubscriptionTable::typeName()` (l.245-251) fait `array_search($class, models())` → pour `Offer::class` renvoie le premier type (`offer`) ;
  `packTypeName('offer_featured')` (l.239-242) passerait par `models()['offer_featured']` = Offer → libellé « Annonce » (types.offer), pas « Pack À la une ».

### 1.2 Contrats et traits
- `Packable` (Contracts/Packable.php:14-27) : `subscriptionPack()` (BelongsTo), `packHolderId()`, `canHoldPackPlace()` — une seule relation, figée.
- `OwnsPack` (Contracts/OwnsPack.php) : partenaire ; hors périmètre.
- `HasSubscriptionPack` (Concerns/HasSubscriptionPack.php) — **tout en dur sur `subscription_pack_id`** :
  - l.17-31 boot `saved` : statut changé et `! canHoldPackPlace()` → `leavePack()` ; `user_id`/`country_id` changés et `! fitsItsPack()` → `leavePack()` ; `deleted` → `leavePack()`.
    Ne sort que du pack de publication → à étendre aux deux colonnes (contrat « Qui entre » : archivée, supprimée, changée de compte/pays quitte ses packs).
  - l.34-37 `subscriptionPack()` belongsTo FK implicite `subscription_pack_id`.
  - l.40-45 `fitsItsPack()` lit `subscription_pack_id`.
  - l.48-52 `joinPack($pack)` : `forceFill(['subscription_pack_id'=>…])->saveQuietly()` + `setRelation('subscriptionPack')`.
  - l.58-66 `leavePack()` : update `subscription_pack_id = null` en base (`withoutGlobalScopes`, inclut les soft-deleted), `unsetRelation('subscriptionPack')`.
- `DisplaysPackPeriod` (Concerns/DisplaysPackPeriod.php) : `starts_at`/`expires_at` = ceux du pack `subscription_pack_id` (l.53-62, l.101-103). Reste propre au pack de publication — ne pas toucher (contrat : la mise en avant n'y touche pas).
- `HasSubscriptions` (Concerns/HasSubscriptions.php) : `subscriptions()` l.116-119 = `hasMany(UserSubscription, 'subscription_pack_id', 'subscription_pack_id')` (abonnements du pack de publication) ; `bootHasSubscriptions` l.23-31 → `grantFreePlan` à la création / changement de statut.
- `HasDisplayPeriod` (app/Models/Concerns/HasDisplayPeriod.php) : `scopeInDisplayPeriod` l.48-51 et `scopeDisplayStarted` l.58-61 `whereHas('subscriptionPack')` ; `hasNoSubscriptionYet` l.133-140 lit `subscription_pack_id`. Propre à la publication.

### 1.3 `SubscriptionPack` (Models/SubscriptionPack.php)
- `TYPE='pack'` l.49 (type « abonnable » du pack lui-même, distinct de sa colonne `type`).
- **`members()` l.91-99** : classe = `models()[$this->type]` (sinon premier type Packable), **FK en dur `subscription_pack_id`** → à généraliser (colonne par type).
  Utilisé par `owner()` l.126, `usedPlaces()` l.137-140 (`freePlaces`, `placesLabel`, `usedLabel`, `occupiedLabel`), `withCount('members')` (MyPackListing:102, SubscriptionService:150), `deletePack`, `removeFromPack`, back-office `UserSubscriptionInfolist::packOffers` l.128-133.
  Piège : `withCount('members')` instancie un modèle vide (`type` null) → branche de repli l.96 (premier type Packable = `offer`, colonne `subscription_pack_id`) : un `withCount` sur des packs `offer_featured` compterait sur la mauvaise colonne si le repli n'est pas adapté.
- `scopeRunningFor($type,$userId,$countryId)` l.107-110 (générique par type ; aucun appelant hors du modèle trouvé par grep sur `runningFor` — non vérifié exhaustivement).
- `isRunning()` l.112 (`expires_at >= today`) ; `extend($months)` l.224-235 (allonge ou repart d'aujourd'hui ; `syncMembers()` vide l.241) → **prolonger un pack de mise en avant prolonge de fait ses annonces** si l'« à la une » est lu sur le pack.
- `extendDays()` l.213-218 : `models()[$this->type]::extendDays()` → pour `offer_*` = `Offer::extendDays()` (Setting::offerExtendDays).
- Libellés type-aveugles (tous « Pack N annonces ») : `titleLabel` l.259 (`pack.title`), `usedLabel` l.253, `occupiedLabel` l.341, `infoLine` l.313 (`pack.offers`), `displayLabel` l.330, `pageSubtitle` l.322, `subscriptionKindLine` l.271, `subscriptionTitle` l.408 → à décliner par type (« Pack À la une », « Pack en vedette dans la région »).
- `subscriptionLink()` l.488 → `/lists/subscription.packs.mine` ; `pageLink()` l.498 → `/profile/menu/pack.{id}` : type-aveugles (OK si « Mes packs » liste les 3 sortes).
- `subscriptionReferenceCode()` l.482 `PK` ; référence créée avec `($pack->owner() ?? $pack)::class` (SubscriptionService:419) → `…PKSB…` pour toutes les sortes.

### 1.4 `Subscription` (formule, Models/Subscription.php)
- `scopeOfferedFor($type,$countryId)` l.76-90 : type exact ; si `isPacked($type)` → `months = 1 OR price = 0` (l.85) : convient aux formules d'1 mois.
- `itemsLabel` l.143 (`pack.items` « N annonces »), `perItemLabel` l.132 (« Soit … par offre »), `unitPrice` l.116 : vocabulaire « annonces ».

### 1.5 `SubscriptionService` (Services/SubscriptionService.php)
| Méthode | Lignes | Ce qu'elle fait | Suppose |
|---|---|---|---|
| `plansFor` | 46-67 | pack : `plansForHolder(user, pack.type, country)` de même `max_items` ; Packable : `plansForHolder(holder, typeOf(target))` | `typeOf($offer)`=`offer` |
| `plansForHolder` | 75-87 | formules `offeredFor($type)` du pays, sans « une seule fois » déjà validées pour un pack du même type/compte | générique par `$type` |
| `buyPack` | 94-114 | verrou compte, vérifie l'offre, crée pack `type = $plan->type`, `request()` | générique (le type vient de la formule) |
| `packsFor` | 124-130 | packs ouverts avec place, sauf l'actuel | **`subscription_pack_id`** l.126 |
| `openPacksFor` | 140-152 | packs du compte, **`type = typeOf($target)`** l.142/148, en cours ou en attente, `withCount('members')` ; exige `canHoldPackPlace()` | type = type cible ; brouillon admis |
| `plansToBuyFor` | 160-168 | `plansForHolder(holder, typeOf(target))` | type = type cible |
| `buyPackFor` | 176-190 | achète puis `joinPack` | `joinPack` = colonne publication |
| `packChoicesFor` | 198-206 | pack actuel + `packsFor` | **`subscription_pack_id`** l.201 |
| `candidatesFor` | 216-225 | `models()[pack.type]` du compte/pays, **`whereNull('subscription_pack_id')`** l.223, filtre `canHoldPackPlace()` | colonne + brouillon admis (contrat : publiées seulement pour la mise en avant) |
| `addToPack` | 233-250 | verrou pack, candidats, places, `joinPack` | colonne via `joinPack` |
| `deletePack` | 256-267 | interdit si en cours ; `members()->each(leavePack)` ; supprime abonnements ; supprime pack | `leavePack` = colonne publication |
| `removeFromPack` | 274-283 | `members()` puis `leavePack()` | idem |
| `choose` | 289-305 | `pack.{id}` → `join` ; Packable sans pack → erreur | — |
| `join` | 308-325 | actuel = `subscription_pack_id` l.314 ; vérifie `packsFor` ; `joinPack` | colonne |
| `grantFreePlan` | 348-380 | à la publication ; Packable : pack gratuit si le compte n'a **aucun pack du type `typeOf(target)`** l.370 | type `offer` seulement → aucun pack gratuit de mise en avant (conforme point 4) |
| `request` | 387-433 | crée l'abonnement du pack (référence, montant) ; gratuit → `validate` sans notif ; payant → `notify(REQUESTED)` | générique |
| `ownPackFor` | 440-467 | partenaire | hors périmètre |
| `validate`/`validateLocked` | 473-518 | pack : `subscription_id` suit la formule, `extend(months)` ; met à jour l'abonnement ; `notify(VALIDATED)` | générique (démarre le jour de validation) |
| `refuse`/`refuseLocked` | 521-549 | REFUSED + notif | générique |
| `notify`/`recordStep`/`conversation` | 592-645 | fil `TOPIC_SUBSCRIPTION` du pack | générique |

---

## 2. Formulaires, listes, routes, back-office, fils

### 2.1 Formulaires (Modules/Subscription/app/Forms)
- `PackBuyForm` (`subscription.pack.buy`) : `forRecord` l.34-44 = formule achetable (`plansForHolder` avec `$plan->type`) → générique ; titre l.69-74 et placeholder l.52 `pack.title` (« Pack N annonces ») → à décliner ; soumission `api.v1.subscription-plans.packs.store` l.111.
- `PackTakeForm` (`subscription.pack.take`, `?record=offer.{id}`) : `record()` l.55-60 = `typeOf($target).'.'.id` → toujours `offer.` ; `forRecord` l.68-79 `find($type)` + `Packable` + `canHoldPackPlace` + policy `extend` ; `open()` l.82 `openPacksFor`, `plans()` l.88 `plansToBuyFor` (type = typeOf) ; étape formules sous-titre `pricing.offer_intro` l.131 ; soumission `api.v1.subscription-packs.take` `{type,id}` l.191. À généraliser : le type de pack doit être porté par le record (ex. `offer_featured.{id}`) puisque `find('offer_featured', id)` rendrait l'Offer si le type est enregistré.
- `PackChooseForm` (`subscription.pack.choose_plan`) : **`TYPE = 'offer'` en dur l.29**, `plansForHolder(user, 'offer', pays courant)` l.51 ; textes `pricing.offer_intro`/`offer_title` l.81/92 ; route `api.v1.subscription-packs.store` (sans type : le type vient de la formule, controller `choose`).
- `PackAddForm` (`subscription.pack.add`, `?record={pack}`) : refuse pack partenaire l.39, policy `manage` ; choix `candidatesFor($pack)` l.49 ; `maxSelected(freePlaces)` l.73 ; route `api.v1.subscription-packs.offers.store`. Générique si `candidatesFor`/`freePlaces` le deviennent.
- `PackRemoveOfferForm` (Modules/Offer/app/Forms) : **`record()` l.31-34 = `$offer->subscription_pack_id.'.'.id`** ; **`forRecord` l.42 `where('subscription_pack_id', $pack)`** → à généraliser (colonne du type du pack).
- `PackDeleteForm` : policy `delete` (pas en cours) ; générique.
- `PackRenameForm` : refuse pack partenaire l.34 ; générique.
- `PackPaymentForm` : `infoLine` l.61 (« N annonces · prix / mois ») ; indications de paiement du pays l.102 ; générique sauf libellé.
- `SubscriptionExtendForm` (`subscription.extend`, `?record={type}.{id}`) : Packable → liste des packs `packChoicesFor` l.57, **actuel = `subscription_pack_id` l.58** ; `hidesSubmit` **l.275** idem ; soumission via `SubscribableTypes::route($type)` l.255 (pour `offer` : `api.v1.offers.extend` → `OfferController::extend` → `SubscriptionService::choose`). Pack → formules en cartes (`itemsLabel`) l.91-104.

### 2.2 Listes
- `SubscriptionPricingListing` (abstraite) : `name()` = `subscription.pricing.{type}` l.31 ; `query()` `offeredFor(type, pays)` l.95-100 ; `item()` packé → `itemsLabel`/`perItemLabel` l.124-126 ; « Prendre ce pack » → `PackBuyForm` si `canBuy` l.136-155 ; `highestUnitPrice` l.161-165 ; `headingFor` `pricing.types.{type}` l.106-112 ; `summary()` l.39-55.
  Ajouter une sortie = une sous-classe avec `type()` (`offer_featured`, `offer_boosted`) + enregistrement `ListingRegistry` (SubscriptionServiceProvider.php:77-78) + titres/intro.
- `OfferPricingListing` : `type()='offer'` l.10, titre `pricing.offer_title`, intro `pricing.offer_intro`. `PartnerPricingListing` : `partner`.
- `OfferSpacePricingListing` (Modules/Offer/app/Lists) extends `OfferPricingListing`, `name()='offer.space.pricing'`, filtre caché `offer` → sous-titre ; registre OfferServiceProvider.php:261. Il en faudra l'équivalent par sorte (ou un filtre de type) pour les lignes « Mettre à la une » sans pack.
- `MyPackListing` (Modules/Offer/app/Lists, `subscription.packs.mine`) : **`packCount` `where('type','offer')` l.66**, **`query()` `where('type','offer')` l.100**, `withCount('members')` l.102 ; carte `displayLabel`/`occupiedLabel` l.119 ; pied « Voir les packs » → `PackChooseForm` l.48-55. Lien profil « Mes packs » OfferServiceProvider.php:311-326 (compte `packCount`, ouvre `PackChooseForm` sans pack).
- `OfferPackListing` (`offer.pack`, filtre caché `pack`) : `query()` = `OfferListing::query()` l.76 ; **`constrain` `where('subscription_pack_id', pack)` l.87** ; carte `delete(... ['pack' => $record->subscription_pack_id ...])` **l.171** et `PackRemoveOfferForm::record($record)` l.177 ; `chosenPack` ne filtre pas le type l.190 ; `addablePack` `candidatesFor` l.201.
- `SubscriptionHistoryListing` : `filterFor` `typeOf(target)` l.50-52 ; requête `subscription_pack_id` de la cible l.140-141 (cible = offre → pack de publication).

### 2.3 Pages servies
- `PackSpaceMenu` (Modules/Offer/app/Support, `/profile/menu/pack.{id}`) : générique (nom, paiement, « Offres » → `OfferPackListing`, messages, supprimer, pied « Prolonger » via `ExtendAction::record($pack)`), libellés `pack.offers_link`, `occupiedLabel`.
- `OfferSpaceMenu::page()` (Modules/Offer/app/Support/OfferSpaceMenu.php) ligne « Pack » **l.184-205** : `ExtendAction::record($offer)` l.186 ; `$pack = $offer->subscriptionPack` l.187 ; condition `$pack !== null || canHoldPackPlace()` l.188 ; libellé l.192 ; `choose` l.195 (`'offer.'.id`) ; `take` l.198 (`plansToBuyFor` + `PackTakeForm::record`) ; cible l.199-203 (extend / take / `OfferSpacePricingListing`) ; entrée `subscription` l.204. Pied l.261-265 (choisir / « Prendre un pack » → `/lists/subscription.pricing.offer`). Les deux nouvelles lignes (« Mettre à la une », « Mettre en vedette dans la région ») s'insèrent ici, publiée seulement.
- `ExtendAction` (Subscription/Support/ExtendAction.php) : `record()` l.68-87 → `typeOf(target).'.'.id` et `packsFor()` (Packable) → colonne publication.

### 2.4 Routes API
- Modules/Subscription/routes/api.php : messages l.10-13 ; `subscription-packs/{pack}/offers` POST/DELETE l.16-19 (`can:manage,pack`) ; `subscription-plans/{plan}/packs` l.22-25 (`can:buy,plan` → `SubscriptionPolicy::buy` = `isPacked(type)`) ; `subscription-packs` POST l.27-29 (choose) ; **`subscription-packs/take/{type}/{id}` l.32-36, `type` `[a-z_]+` (accepte `offer_featured`)** ; `{pack}/extend` l.37-40 ; DELETE `{pack}` l.42-45 ; PUT `{pack}` l.47-50.
- Controller `SubscriptionPackController` : `buy` l.25, `choose` l.38-57 (formule quelconque → `buyPack`, type de la formule), `take` l.63-76 (`find($type,$id)` + policy `extend` + `buyPackFor`), `update`, `delete`, `extend` l.94-100, `store` l.102, `destroy($pack, int $offer)` l.109-114 → `removeFromPack`.
- Modules/Offer/routes/api.php:48 `offers/{offer}/extend` (`can:extend` → `OfferPolicy::extend` l.258-268 : propriétaire + `canHoldPackPlace`) → `OfferController::extend` l.135-144 → `choose()`.

### 2.5 Back-office Filament
- Formules : `SubscriptionForm` (…/SubscriptionResource/Schemas/SubscriptionForm.php) type `keys()` l.26-31 ; `months` visible si `hasMonths` (non packé ou prix 0) l.47-52 ; `max_items` visible si `isPacked` l.55-68 ; unicité applicative l.51/67 (`sameKind` l.109). `SubscriptionTable` types `keys()` l.20, colonne `max_items` si packé l.36-38, filtre type l.56-58. Libellés `subscription::subscription.types.{type}` → ajouter `offer_featured`, `offer_boosted` (fr/en/de).
- Abonnements : `UserSubscriptionTable` filtre `type` l.109-117 (types distincts de `subscription_packs` ayant des abonnements, `packTypeName`) ; **`packTypeName` l.239-242 : `offer` ou '' → « Pack », sinon `typeName(models()[type])`** → voir piège §1.1. `UserSubscriptionInfolist` l.49-69 (type, détenteur, membres via `packOffers` l.128-133 = `members()`).
- **Pas de ressource Filament des packs** (aucun `SubscriptionPackResource` trouvé) : le « lien vers chacun » du contrat (back-office de l'offre) n'a pas de page de pack cible existante — seulement la fiche `UserSubscriptionResource` (view).
- `SubscriptionPolicy::buy` l.30-33 générique.

### 2.6 Fils et notifications
- `SubscriptionNotification` : fil `subscription:{typeOf(target)}:{id}` l.~70-76 → cible = pack → `subscription:pack:{id}` (type-aveugle) ; corps `_pack` l.~122 ; titre via `subscriptionTitle` (« Pack N annonces »).
- `AddSubscriptionToConversation` l.89-94 : `type_label` = `subscriptionKindLine` du pack.
- « Messages » : OfferServiceProvider.php **l.224 et l.243 `SubscriptionPack::query()->where('type','offer')`** (filtre « Concerne : Offres » et sujet `offer_subscription`) → les fils des packs `offer_featured/offer_boosted` en seraient exclus ; PartnerServiceProvider l.63-78 (packs partenaires, hors périmètre).

---

## 3. Mise en avant actuelle (`featured_until`, `boosted_until`)

| Fichier:ligne | Usage |
|---|---|
| Modules/Offer/app/Models/Offer.php:74-75 | phpdoc |
| Offer.php:86 | `#[Fillable]` contient `featured_until`, `boosted_until` |
| Offer.php:199, 204 | casts `date` |
| Offer.php:405-408 | `scopeFeatured` : `whereDate(qualifyColumn('featured_until'), '>=', today())` |
| Offer.php:416-419 | `scopeBoosted` : idem `boosted_until` |
| Offer.php:426-429 | `scopeNotFeatured` : null ou < today |
| Offer.php:451-454 | `isFeatured()` (utilisé seulement par des tests) |
| Offer.php:97 | `$with = ['subscriptionPack']` (piège : ajouter des relations ici les charge partout) |
| Modules/Offer/app/Lists/OfferBrowseListing.php:97-105 | `pinnedIds()` : `visibleToOthers()->featured()->orderByDesc('featured_until')` |
| OfferBrowseListing.php:113-116 | `pinned()` : `orderByDesc('featured_until')` |
| OfferBrowseListing.php:210-235 | `regionDraw()` : `boosted()->orderByDesc('boosted_until')` l.215-216, tirage au hasard |
| OfferBrowseListing.php:245-268 | `featuredOffers()` : `base()->featured()->inRandomOrder()` l.250, complété par les mieux notées l.252-262 |
| Modules/Offer/app/Http/Controllers/Api/HomeController.php:22 | accueil `featured` → `featuredOffers()` |
| MemberOffersListing.php:81-84 | `pinned()` → null (pas d'épinglage) |
| Modules/Offer/app/Services/OfferService.php:81 | `duplicate` : `replicate([... 'featured_until','boosted_until', ... 'subscription_pack_id' ...])` → retirer les deux colonnes, ajouter `featured_pack_id`, `boosted_pack_id` |
| Filament OfferForm.php:238-248 | `DatePicker` `featured_until` / `boosted_until` (onglet Accès) |
| Filament OfferTable.php:66-78 | colonnes triables `featured_until`, `boosted_until` |
| Filament OfferTable.php:106-111 | `TernaryFilter featured` → `featured()` / `notFeatured()` |
| database/seeders/DemoSeeder.php:360-370 | `featuredAndFavorites` : `update(['featured_until' => now()->addDays(30)])` offres index 2 et 9 |
| Modules/Offer/lang/{fr,en,de}/offer.php:112-118 | `featured_until`, `featured`, `featured_help`, `boosted_until`, `boosted_help` |
| Modules/Offer/lang/{fr,en,de}/mobile.php:11 | `featured` (« À la une ») — titre du bloc d'accueil, à garder |
| app/Models/Setting.php:57, 237 ; SettingResource:205 ; lang/*/settings.php:29,41 | `home_featured` (nombre de cartes), sans lien avec les colonnes |

Tests touchant ces colonnes : Modules/Offer/tests/Feature/Api/HomeApiTest.php (l.90-102 boosted, l.158-208 featured), OfferFavoriteApiTest.php (l.61-117 : épinglage, `isFeatured`, `featured()`), OfferFiltersApiTest.php:333-334, Filament/OfferResourceTest.php:128-146 (saisie + filtre), Filament/OfferReviewsAndAccessTest.php:87 ; tests/Feature/DemoSeederTest.php (seeder).

Partenaires (hors périmètre, à ne pas toucher) : Modules/Partner/app/Models/Partner.php, Lists/PartnerListing.php, Services/PartnerService.php, Filament PartnerForm/PartnerTable, migrations 2026_12_07_120000 et 2026_12_09_120000 ; test PartnerApiTest.php:136-138.

---

## 4. « Mes annonces » (Modules/Offer/app/Lists/OfferListing.php)
- `filters()` l.162-181 : `Field::chips('status')` (options `OfferStatusEnum::options()`) l.166-168 ; `Field::chips('booking_status')` l.171-173 ; puis filtres de recherche gardés (`SEARCH_FILTERS_KEPT` l.184 : region, property_type, rental_type) via `offerFilters($this->mine(), withIdentified:false)`.
- `applyFilters()` l.186-216 : lecture des puces `array_filter(array_map('strval', (array) ($filters['status'] ?? [])))` → `whereIn` ; booking_status → `whereHas('bookings', orWhere…)` ; puis `applyOfferFilters`.
- Ajouter un filtre en puces : un `Field::chips('<nom>')->label(...)->options([clé => libellé])` dans `filters()` (après `booking_status`), et dans `applyFilters` un bloc qui lit `(array) $filters['<nom>']`, garde les clés connues, puis `where(fn ($any) => $any->orWhere(…featured…)->orWhere(…boosted…))` (OU entre puces, contrat).
- `query()` l.233+ : `mine()` + `with(['media','address','country','pendingSubscriptions'])`. `OfferPackListing` réutilise `query()` mais pas `filters()`.
- Tests : pas de test trouvé des puces `status` de « Mes offres » par grep (`booking_status` testé dans BookingApiTest.php).

---

## 5. Migrations
- Conventions : `Modules/<Module>/database/migrations/AAAA_MM_JJ_HHMMSS_<verbe>_<objet>.php`, classes anonymes, docblock français, dates **fictives au-delà d'aujourd'hui** ; la plus récente de tout le dépôt : `2026_12_24_101100_read_display_period_on_pack.php` (Subscription). Offer : `2026_12_24_100100_add_subscription_pack_to_offers.php` (dernière du module). Prochaines : `2026_12_24_101200…` et suivantes.
- Modèle à suivre : `2026_12_24_100100_add_subscription_pack_to_offers.php:19` → `foreignId('subscription_pack_id')->nullable()->after('expires_at')->constrained('subscription_packs')->nullOnDelete()` ; down : `dropConstrainedForeignId`. Même forme pour `featured_pack_id` / `boosted_pack_id` (nullOnDelete cohérent avec `deletePack`).
  Note : `offers.expires_at` a été supprimée par 101100 — `after('expires_at')` n'est plus valable ; viser une colonne existante.
- Index existants à supprimer avec les colonnes : `offers_featured_until_index` (créé 2026_11_26_100000:16, `->index()`, gardé par `->change()` en 2026_12_07_130000) et `offers_boosted_until_index` (2026_12_07_190000:16). Leurs `down()` font `dropIndex([...])` avant `dropColumn` ; 101100 l.39-44 montre le motif `Schema::hasIndex('offers', …)` avant `dropIndex` (sûr SQLite/MariaDB). Retour arrière : recréer `featured_until` (date, nullable, index) et `boosted_until` (date, nullable, index).
- Contraintes : `subscriptions` unique (`type`,`country_id`,`months`,`max_items`,`price`) (2026_12_24_100400:17) → OK pour de nouveaux types ; `subscription_packs` index (`type`,`user_id`) ; `user_subscriptions.subscription_pack_id` non nul, cascade (101000:57-58).

---

## 6. Pièges
1. `typeOf()` = premier enregistrement correspondant (§1.1) ; `find('offer_featured', id)` renverrait une Offer → `PackTakeForm`/`take`/`SubscriptionExtendForm` acceptent alors ce type si enregistré.
2. `SubscriptionPack::members()` repli sans type (withCount) → colonne `subscription_pack_id`.
3. `joinPack`/`leavePack`/`fitsItsPack`/hooks `saved`/`deleted` : une seule colonne ; la sortie automatique doit couvrir les 3.
4. `canHoldPackPlace()` admet les brouillons (Offer.php:641-644) ; le contrat veut des annonces **publiées** pour la mise en avant (et brouillon ⇒ sortie ? non dit — à trancher par le plan).
5. `Offer::$with = ['subscriptionPack']` : les nouvelles relations ne doivent pas y être ajoutées sans peser le coût ; `regionDraw`/`pinnedIds` trient sur une colonne d'`offers` → il faudra un `join`/sous-requête sur `subscription_packs.expires_at` (penser à `reorder()` et au comportement MariaDB vs SQLite, cf. mémoire projet).
6. `pinnedIds` mémorisé par instance de listing (l.88-105) : sans effet inter-requêtes.
7. `UserSubscriptionTable::packTypeName` et OfferServiceProvider l.224/243 (`type = 'offer'` en dur).
8. `OfferFactory::packed()` (factories/OfferFactory.php:65-83) crée un pack `offer` pour toute offre datée ; les tests qui passent `featured_until` à la fabrique devront créer un pack `offer_featured`.
9. Unicité des formules côté back-office calculée avec `isPacked` (SubscriptionForm l.51/67) : `months` caché pour un pack payant (=1) — conforme au contrat (mois = 1).
10. Pas de cache applicatif ni de global scope sur Offer/SubscriptionPack hormis `SoftDeletes` d'Offer (d'où `withoutGlobalScopes()` dans `leavePack`) ; `SubscribableTypes` est un singleton.

## 7. Tests existants par point
- Achat / Tarifs / prendre / choisir : Modules/Subscription/tests/Feature/PackPurchaseTest.php, SubscriptionPricingTest.php, SubscriptionOncePerTargetTest.php, SubscriptionPackTest.php.
- Mes packs, ajout/retrait, page pack, `OfferPackListing` : MyPacksTest.php.
- Pack gratuit à la publication : FreePlanByDefaultTest.php.
- Validation/refus/prolongation, fils : SubscriptionTest.php, Conversation/SubscriptionConversationTest.php, Conversation/ConversationFiltersTest.php.
- Back-office abonnements : UserSubscriptionResourceTest.php. Seeders : OfferPackSeederTest.php, PartnerPlanSeederTest.php, tests/Feature/DemoSeederTest.php.
- Page d'une offre (ligne Pack, take, tarifs) : Modules/Offer/tests/Feature/Api/OfferSpaceApiTest.php, OfferApiTest.php.
- Période lue sur le pack : tests/Feature/Models/CountryAndDisplayPeriodTest.php.
- Mise en avant : HomeApiTest.php, OfferFavoriteApiTest.php, OfferFiltersApiTest.php, Filament/OfferResourceTest.php, Filament/OfferReviewsAndAccessTest.php.
- Duplication : OfferMenuActionsTest.php / OfferSpaceApiTest.php (grep `duplicate`).

## 8. Ce que l'audit ne couvre pas
- Contenu détaillé des tests (seulement localisés par grep), `SubscriptionHistoryListing` au-delà des lignes citées, `SubscriptionConfirmationForm`, `SubscriptionMessageForm`, `UserSubscriptionInfolist` en entier, `PartnerServiceProvider` en entier.
- L'app mobile (non lue) : le rendu des puces et des nouvelles lignes servies n'est pas vérifié.
- Ordre réel de chargement des providers de modules (détermine `typeOf`) : non vérifié (module.json / ordre de `modules_statuses`).
- `Offer::offerFilters`/`applyOfferFilters` (trait de filtres) non lu.
- Pas de spec `.ia/memory/spec_*.json` produite ; rapport non commité (règle projet : pas de commit sans accord de l'humain).
