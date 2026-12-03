# `2026-12-03` — La période d'affichage d'une offre ou d'un partenaire compte toujours

- **Type** : décision
- **Remplace en partie** : 2026-11-24-visibilite-pays-paiement.md (les dates n'y comptaient que le paiement appliqué)
- **Question posée** : l'humain, dans le chat, le 2026-12-03 : « toujours considérer ces dates pour afficher une offre.
  Rajouter un trait à utiliser pour partenaire et offre » ; puis, après lecture du trait : « enlever la condition
  payment required », puis « enlever aussi pour le partenaire. offre et partenaire doivent utiliser ce trait »
  (voir aussi 2026-12-03-sans-paiement-partenaires).
- **Ce qui est retenu** :
  - Une offre ou un partenaire n'est visible des autres que dans sa période d'affichage (`starts_at`, `expires_at`) :
    commencée (sans début : commencée) et jusqu'à sa fin comprise, en jours ; sans date de fin, sans limite.
  - Le réglage du paiement (`payment_required`, `partner_payment_required`) n'entre plus dans cette règle : avant, les
    dates ne comptaient que le paiement appliqué, et sans date de fin rien n'était visible.
  - Un seul trait pour les deux modèles : `App\Models\Concerns\HasDisplayPeriod` (scopes `inDisplayPeriod`,
    `displayStarted` ; méthodes `isInDisplayPeriod`, `isDisplayStarted`, `isDisplayRunning`), sans méthode
    `paymentRequired()`. Il remplace `HasPaymentRange`. `Offer::paymentRequired()` et `Partner::paymentRequired()`
    disparaissent ; `Partner::isShown()`, `statusTag()`, `statusTagUntil()` ne prennent plus le réglage.
  - La pastille aussi vient du trait : `displayUntilLabel()` donne « … jusqu'au 23 févr. 2027 » et, les
    `DISPLAY_EXPIRING_DAYS` (7) derniers jours, le compte à rebours ; chaque modèle donne ses textes
    (`displayUntilKeys()` : « En ligne … » pour un partenaire, « Publiée … » pour une offre). Plus de calcul en double
    dans `Partner::statusTagUntil()` et `OfferListing::statusLabel()`. Réponse à la question « Faut-il le mettre dans le
    trait ? » : « Oui, dans le trait ».
  - L'auteur voit toujours les siennes (« Mes offres », sa fiche) ; un partenaire hors de sa période a la pastille
    « Pas affiché » pour ses comptes.
  - Le formulaire d'un partenaire affiché dit « jusqu'au … » dès qu'il a une date de fin, paiement appliqué ou non.
- **Motif** : la demande.
- **Portée** : web (`HasDisplayPeriod`, `Offer`, `Partner`, `PartnerForm::notice`, `MyPartnerListing`,
  `AddPartnerToNotificationThread`, `OfferListing`) ; tests `CountryAndDisplayPeriodTest` (renommé),
  `OfferVisibilityApiTest`, `PartnerApiTest`, `MyPartnerApiTest`. Rien dans l'app. Le réglage du paiement reste utilisé
  ailleurs (attente de paiement d'un partenaire, avis de publication, filtres de l'accueil).
- **Corollaires** : le paiement appliqué, une offre ou un partenaire sans date de fin est visible sans limite : rien ne
  force plus une date de fin à la publication. La pastille d'une offre publiée hors de sa période reste « Publiée » (sans
  date) dans « Mes offres » ; la ligne « Payé à partir du … » garde son libellé. À revoir si besoin.
- **Tranché par** : l'humain (accord dans le chat).
