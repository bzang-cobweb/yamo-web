RAPPORT — 2026-12-05-mes-offres-comme-mes-partenaires, tâche 01 (audit)
STATUT : TERMINÉ
Livrable      : .ia/memory/spec_mes_offres.json (concept `mes_offres`, JSON valide) + ce rapport
Preuve        : `python3 -I -c "import json;json.load(open('.ia/memory/spec_mes_offres.json'))"` ; chaque fait porte son chemin:ligne
Périmètre     : écrits seulement : .ia/memory/spec_mes_offres.json, ce rapport. Rien commité (consigne).
Déplacements  : aucun
Non couvert   : voir la fin (§ Non couvert)
Effets de bord: aucun
Règle générale: « une page de gestion servie = un sous-menu du profil inscrit par préfixe dans ProfileSubMenus » (Modules/Auth/app/Support/ProfileSubMenus.php:22-36), un seul endroit, à ce jour un seul utilisateur de gestion : PartnerSpaceMenu
Reste ouvert  : questions R1 à R6 ci-dessous

## 1. Référence « Mes partenaires » (faits vérifiés)
- Liste `partner.mine` MyPartnerListing.php:41. Carte : logo `imageSide` (l.143-144), statut `tag` (l.145) + `secondTag(displayTag)` une fois publié (l.152-154), slogan seul sur 1 ligne (l.142, 146), vues + clics `besideRating` (l.163-167), non lus du fil `partner:group:{id}` → `/notifications/{dernière}` (l.161, 168-170), lien `/profile/menu/partner.{id}` (l.151). Aucune action de carte (l.155-180) ; `actionsMenu()` reste à true (l.82). Pas de `sectionTabsFor`.
- Registre : ProfileSubMenus `add/resolve` coupe au 1er « . » (ProfileSubMenus.php:22-36), appelé par ProfileMenuService::submenu (l.115-117), route `GET v1/auth/me/menu/{menu}` (Auth routes/api.php:79). Inscription : PartnerServiceProvider.php:88.
- PartnerSpaceMenu : `resolve` (l.46-63) n'accepte que `{id}`, `{id}.info|history|stats` ; refus de la règle `space` → null (404). Page (l.66-152) : liens Informations (si `update`) → `.info` ; Membres → liste+filtre ; Validation (si fil) → dernière notif, ligne statut · non lus ; Abonnement (si publié) → fil / formules / `subscription.history` / ligne `info` (l.92-105) ; Historique → `.history` ; Statistiques → `.stats`. En-tête : image, `image_placeholder`, titre, slogan, `subtitle_lines: 1`, sans tags (l.118-129). Bas de page : « Choisir un abonnement » si `expires_at` null sinon « Prolonger l'abonnement », `subscription.extend` + record (l.134-138). Menu ⋮ : public `/partners/{id}` ; remove si `delete`, confirmation, DELETE, BACK, destructive (l.142-150). `.info` = une entrée par FORM_STEPS, `form partner.partner` + record `{id}.{step}` (l.160-186) ; `.history` = PartnerChangeLines (colonne `partners.last_changes`) ; `.stats` = views/clicks (l.217-226).
- PartnerForm : STEP_FIELDS l.37-43, FORM_STEPS l.50, forRecord `12.contact` (étape inconnue → 404 ; vérifie `update`) l.61-74, champs filtrés par étape l.133-142, submission PATCH avec `section` l.308-313 ; route `PATCH v1/partners/{partner}/{section?}` (Partner routes/api.php:27) ; le contrôleur ne modifie que `editedFields` (MyPartnerController.php:37-55).

## 2. « Mes offres » actuel
- Liste `offer.mine` (OfferListing.php:42), titre = libellé du domaine (l.52-55), existe seulement avec un domaine (l.47-50). Ses offres du pays courant (l.229-234).
- Carte (l.283-391) : photo `list` sans `imageSide` (l.304) ; statut `tag onImage` (l.310) + `secondTag(displayTag)` si publiée (l.333-335) ; note ★ (l.307) ; mise en avant détails · prix (l.311) ; vues + favoris `besideRating` (l.315-317) ; adresse (l.320) ; `edit` offer.offer (l.321) ; **lien `/offers/{id}`** (l.324).
- Menu ⋮ : Voir (l.326), Calendrier `?day=` (l.332, 393-406), Publier/Dépublier (l.338-346), Prolonger + Abonnement via `ExtendAction::apply` (l.349 ; ExtendAction.php:26-50), Retirer (l.352-356).
- Compteurs du bas : demandes en attente (orange, `atBottom`) et notifications non lues, tous deux → `/notifications/filtered` avec un filtre (l.359-388). Les clics (`clicks_count`) ne sont pas affichés.
- `sectionTabsFor` : Mes offres / Calendrier (`/v1/my-offers/calendar`) / Notifications `my_offers=1` + point (l.87-122). `headerActionsFor` : Ajouter (ou Identité) + Tarifs (l.129-159).
- Formulaire `offer.offer` : forRecord par `user_id` + pays, sans étape et sans `Gate` (OfferForm.php:53-61) ; étapes du domaine (l.244-274) ; RentalDomain::formSteps : presentation, features, price (inclut `status`), rules, informations, place, photos (RentalDomain.php:375-390). Envoi `PATCH v1/offers/{offer}`, sans section (l.306-313).
- **Modification partielle impossible aujourd'hui** : OfferService::columns lit `$data['title']` et `$data['status']` directement (OfferService.php:231, 234), remet `category_id`/`price` et les attributs du domaine à null s'ils manquent (l.233, 235, 247-252) ; OfferController::update synchronise `photos` avec `[]` par défaut (l.85) et OfferPhotoService::sync supprime les photos non citées (l.90-91).
- Statut : OfferStatusEnum draft/published/archived, tons warning/success/neutral (l.10-30) ; statusTag Offer.php:506 ; displayTag l.519-533 ; aucun circuit de validation par l'équipe.
- Abonnement : Subscribable (Offer.php:78, 84) ; un seul propriétaire `subscriptionOwners` (l.585) ; `subscriptionLink` → `/lists/offer.mine` (l.591) ; fil `subscription:offer:{id}` ; extend : route l.45, policy l.223-231.
- Historique : **aucun** (pas de `last_changes` sur `offers`, pas de ChangeLines). Statistiques : `views_count`, `clicks_count` (migration 2026_12_07_110000:15-16), favoris calculés, avis stockés.
- Fils : un par demande `booking:{demande}`, un par membre `offer_message:{offre}:{membre}`, abonnement `subscription:offer:{id}` ; **pas de fil unique par offre** (lien par `data->offer_id`).
- Membres : un seul `user_id` (create_offers_tables.php:26 ; OfferPolicy::owns l.297-302).

## 3. Policy / routes d'offre
OfferPolicy : update = propriétaire (l.202-209), delete = propriétaire sans demande en cours (l.250-263), extend (l.223-231), publish/unpublish (l.212-248), show : l'auteur la voit toujours (l.63-70), **pas de règle `space`**. Routes Offer routes/api.php:37-70 ; aucune route `{section}`.

## 4. Ce que l'app sait afficher (ProfileSubMenuScreen.tsx)
En-tête image/placeholder/lien/titre/sous-titre/`subtitle_lines`/tags (l.60-99) ; menu ⋮ form|link|envoi+confirmation, rouge si destructive (l.197-224) ; bas de page fixe (l.161-190) ; liens link > form+record/params > form page > menu > list(+filtre) > `info` (ProfileMenuLinks.tsx:19-65). `ITEM_LINK` accepte `/profile/menu/offer.12` (ListService.ts:12). Donc une page d'offre est **entièrement servable**, avec deux limites : image toujours ronde 72×72 `contain` (l.67, 230) ; un lien de sous-menu ne pré-remplit pas les filtres de `/notifications/filtered` (seule une `list` reçoit `filter`).

## 5. Tests
Partenaire : PartnerSpaceApiTest (helpers member/asUser/plan/partner l.37-70 ; tests l.71, 149, 188, 237), MyPartnerApiTest l.317-392 ; mobile ProfileSubMenuScreen.test.tsx l.92-200. Offres : pas de MyOfferApiTest ; assertions de carte dans OfferApiTest.php:731-771, 888-896 ; OfferCalendarApiTest.php:130-141 ; OfferVisibilityApiTest.php:215-226 ; SubscriptionTest.php:91-94 (helper `card`), 101-435.

## Correspondance partenaire → offre
| Partenaire | Offre | Verdict |
|---|---|---|
| Carte → `/profile/menu/partner.{id}` | `/offers/{id}` aujourd'hui | se transpose (`offer.{id}`, nouveau préfixe) |
| Carte sans menu | 5 entrées de menu + `edit` | diffère : Calendrier/Publier n'ont pas de place sur la page partenaire |
| Image `imageSide` | photo en haut, statut sur la photo | à trancher |
| Policy `space` (rattaché) | `owns` (propriétaire) | se transpose (update/owns suffit, aucun autre compte) |
| En-tête logo/nom/slogan | photo/titre/ligne du type ou adresse | se transpose ; photo dans un cercle |
| Informations = étapes (STEP_FIELDS + `{section?}`) | étapes du domaine, PATCH entier | **diffère** : service, photos, route et forRecord à étendre ; `status` est dans l'étape « price » |
| Membres | — | pas d'équivalent (un seul `user_id`) |
| Validation (fil `partner:group`) | — | pas d'équivalent (statut choisi par le propriétaire) ; plus proche : Publier/Dépublier |
| Abonnement (fil/formules/historique) | ExtendAction, même contrat Subscribable | se transpose tel quel |
| Historique (`last_changes`) | — | pas d'équivalent (colonne et enregistrement à créer) |
| Statistiques vues/clics | vues, clics, favoris, avis | se transpose, en plus riche |
| Menu ⋮ Public / Supprimer | Voir `/offers/{id}` / Retirer (refusé avec demandes en cours) | se transpose ; message `delete_locked` à montrer |
| Bas de page Prolonger/Choisir | ExtendAction::record + `expires_at` | se transpose |
| Non lus du fil (carte) | 2 compteurs → `/notifications/filtered` | diffère : plusieurs fils par offre ; impossible depuis un lien de sous-menu |
| — | sectionTabs, Calendrier, demandes | pas d'équivalent côté partenaire |

## Risques
- R1 Versions de l'app : changer le lien de carte ou retirer le menu prive une app plus ancienne, qui n'a pas l'écran enrichi, de Voir/Retirer/Prolonger/Calendrier (même corollaire que 2026-12-05-page-partenaire-prolonger et -carte-partenaire-sans-supprimer). Les versions publiées ne sont pas connues.
- R2 Étapes seules : sans changement serveur, un PATCH partiel effacerait des valeurs et **supprimerait les photos** (OfferService.php:231-252, OfferController.php:85, OfferPhotoService.php:91). `title`, `status` et `photos` sont obligatoires dans le formulaire.
- R3 Tests qui casseront si la carte change : OfferApiTest:766-771, 888-896 ; OfferCalendarApiTest:130-141 ; OfferVisibilityApiTest:215-226 ; SubscriptionTest (Prolonger/Abonnement dans `actions`) ; à vérifier : BookingApiTest et les autres lecteurs de `offer.mine`.
- R4 Décisions remplacées : 2026-11-22-logements-carte-vers-fiche, 2026-11-21-actions-en-menu, 2026-12-04-barre-fiche-sans-proprietaire, 2026-11-23-publier-depublier-menu, 2026-12-03-prolonger-offre, 2026-12-04-page-abonnement, l'avis de 2026-12-05-carte-partenaire-sans-modifier-abonnement (« garder Abonnement sur les offres, qui n'ont pas de page »), 2026-12-03-calendrier-prochain-jour-a-traiter (où va Calendrier).
- R5 Préfixe `offer` dans ProfileSubMenus : aucune clé d'Auth (ProfileMenuKey) ne le porte, donc pas de conflit ; OfferListing existe seulement avec un domaine : la page devra le vérifier aussi.
- R6 Liens « demandes en attente / non lus » sur la page : une liste servie avec `filter`, ou la dernière notification ; sinon nouvelle capacité de l'app.

## Non couvert
Colonnes de `offers` relevées en partie seulement ; ListItemCard (rendu de la carte d'offre, compteurs cliquables ?) non relu ; PartnerChangeLines après la l.30, PartnerPolicy::attached, HasDisplayPeriod, hasOpenBookings non relus ; comportement de `OfferForm::forRecord('12.x')` non vérifié ; tests non exécutés ; le skill `bza-dev:audit-source` est introuvable sur la machine, donc l'enveloppe de la spec est reconstituée (signalé dans `incertitudes`).
