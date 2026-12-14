RAPPORT — 2026-12-14-abonnements-packs / tâche 01 (audit Subscription + abonnement d'une offre)

Livrable      : .ia/memory/spec_subscription.json (concept `subscription`) : sections 1_schema, 2_subscription_service,
                3_dates_affichage, 4_ecrans_servis, 5_back_office, 6_distinction_offre_partenaire, 7_cycle_de_vie_offre,
                8_tests, 9_risques_packs, incertitudes, stack. Chaque fait porte son chemin et ses lignes.
Preuve        : le JSON se relit (`python3 -c "import json;json.load(open('.ia/memory/spec_subscription.json'))"`).
                Chaque référence se vérifie avec `sed -n <lignes>p <fichier>`.
Périmètre     : écrits : .ia/memory/spec_subscription.json, ce rapport. Aucun fichier du projet modifié.
Déplacements  : création du dossier .ia/runs/2026-12-14-abonnements-packs/ (il n'existait pas). Sinon aucun.
Non couvert   : - lus seulement par grep (noms des tests et assertions) : SubscriptionTest, UserSubscriptionResourceTest,
                  SubscriptionPricingTest, Conversation/*Test, et les tests Offer et Partner ;
                - lus en partie : PartnerSpaceMenu, MyPartnerListing, PartnerService::accept, Partner::displayTag ;
                - non lus : fichiers de langue ;
                - état réel de la base non vérifié : noms des index après le renommage subscriptions -> user_subscriptions,
                  et l'index de paid_until après son passage en expires_at ;
                - app mobile non auditée ;
                - .ia/memory/spec_index.json non produit : hors du périmètre d'écriture de la tâche ;
                - skill bza-dev:audit-source introuvable sur la machine : l'enveloppe est reconstituée sur le modèle de
                  spec_mes_offres.json.
                Méthode de relevé : lecture complète du module Subscription (hors tests) et des fichiers Offer cités ;
                ailleurs, grep sur subscri|extendDisplay|HasDisplayPeriod|expires_at|ExtendAction|UserSubscription|
                static::deleting|deleted|saved|ARCHIVED|morphMap. Un mécanisme qui n'utilise aucun de ces mots (par exemple
                une requête SQL brute sur ces tables) n'a pas pu être trouvé.
Effets de bord: aucun. Pas de commit : la mémoire de l'utilisateur exige son accord avant chaque commit. Le fichier est à
                commiter par chemin une fois l'accord donné.
Règle générale: le lien formule -> souscription -> dates d'affichage n'est écrit qu'à un seul endroit
                (SubscriptionService::validateLocked + HasDisplayPeriod::extendDisplay), et il est partagé avec Partner.
                La règle « une fois » est lue par cible en deux endroits cohérents : plansFor (once_per_target) et
                hasNoSubscriptionYet (formule gratuite d'office). Ils ne se contredisent pas.
Reste ouvert  : - écart avec le contrat : `OfferService::publish` n'existe pas. La formule gratuite d'office passe par
                  l'événement `saved` du trait HasSubscriptions, commun à Offer et Partner ;
                - aucun point d'accroche n'existe à la dépublication ou à la suppression d'une offre : il faudra en créer
                  un pour libérer une place dans le pack.

Les 10 faits les plus utiles à l'implémentation
1. user_subscriptions est polymorphe : une souscription couvre une seule cible (morphs `subscribable`, sans morphMap, donc
   le nom complet de la classe). Aucune table ni colonne ne relie aujourd'hui une offre à une souscription autre que la
   sienne (create_subscriptions_table.php:18, UserSubscription.php:103-106).
2. Il y a un index unique `subscriptions(type, country_id, months)` (2026_12_14_100000:34), repris par une règle unique
   au back-office (SubscriptionForm.php:41). Deux formules d'offre de même durée mais de nombres d'offres différents sont
   donc impossibles en l'état.
3. La validation part de la cible : `extendDisplay(months)` sur l'offre, puis les dates de l'offre sont recopiées dans la
   souscription (SubscriptionService.php:143-150 ; HasDisplayPeriod.php:145-167). Pour un pack, le sens est à inverser.
4. La formule gratuite d'office est posée par `HasSubscriptions::bootHasSubscriptions` (saved, après création ou
   changement de statut) -> `grantFreePlan` -> `request(..., null)` (HasSubscriptions.php:23-31 ; SubscriptionService.php:75-84).
   Ce chemin est partagé avec Partner.
5. « Une seule fois » se lit par cible à deux endroits : `plansFor` (souscriptions validées de la cible,
   SubscriptionService.php:51-54) et `hasNoSubscriptionYet` (HasDisplayPeriod.php:135-138).
6. Quand une souscription est en attente, `request` la rend telle quelle (SubscriptionService.php:95-99), et
   `OfferPolicy::extend` refuse tant qu'il en reste une (OfferPolicy.php:258-266). Les deux raisonnent par offre.
7. La dépublication passe par `changeStatus(DRAFT)` et la suppression par un soft delete (OfferService.php:67-70, 109-112).
   Ni l'une ni l'autre n'a de hook, et aucun événement métier n'existe : les souscriptions et les dates restent.
8. Écrans servis :
   - `subscription.extend` reçoit `record=offer.{id}`, découpé par `explode('.', 2)` + `ctype_digit` (SubscriptionExtendForm.php:30-45) ;
   - `subscription.history` filtre sur `target=offer.{id}` (SubscriptionHistoryListing.php:41-52, 130-139) ;
   - `subscription.pricing.offer|partner` (SubscriptionPricingListing.php:31-34).
   Les trois sont enregistrés dans SubscriptionServiceProvider.php:61-68. `ExtendAction::pageTarget/record` alimente
   OfferSpaceMenu.php:171-206 et PartnerSpaceMenu.php:99,135.
9. Le fil d'abonnement est une conversation (topic subscription) dont le sujet est la cible, unique par offre
   (ConversationService.php:21-25). `recordStep`, `notify` et `message` y écrivent via `target()` : avec un pack, `target()`
   doit rester l'offre d'origine pour que le fil reste le même.
10. Sur l'offre, `starts_at` et `expires_at` (date, nullable) suffisent à la visibilité (Offer::scopeVisibleToOthers,
    Offer.php:505-508) et aux pastilles (displayTag, Offer.php:546-560). Recopier les dates du pack sur chaque offre garde
    l'accueil et les pastilles tels quels. Attention : le back-office d'une offre permet d'éditer ces dates à la main
    (OfferForm.php:249-257).
