# `2026-12-12` — Les références des réservations et des abonnements

- **Type** : décision
- **Question posée** : « faire un champ à part pour le numéro de réservation, faire des propositions sur le format et la
  règle » ; puis « STAY-CMBK-7K3F9Q pour numéro de réservation », « faire la même chose pour les codes abonnement »,
  « pour abonnement partenaire STAY-CMYYXX-7K3F9Q avec XX 2 lettres pour dire abonnement et YY pour dire partenaire »
  (humain, chat du 2026-12-12).
- **Décision** :
  - une réservation a une référence à part de son identifiant : `STAY-` + code du pays de l'offre + `BK` + `-` + six
    caractères, par exemple `STAY-CMBK-7K3F9Q` ;
  - un abonnement : `STAY-` + code du pays de la formule + type de la cible (`OF` une offre, `PA` un partenaire) + `SB`
    + `-` + six caractères, par exemple `STAY-CMOFSB-4H8KQ2`, `STAY-CMPASB-4H8KQ2` ;
  - les six caractères sont tirés au hasard parmi `ABCDEFGHJKMNPQRSTUVWXYZ23456789` (ni 0/O, ni 1/I/L), retirés en cas
    de doublon : la référence ne se devine pas et ne dit rien du nombre de réservations ;
  - attribuée à la création, unique, jamais modifiée ; les réservations existantes en reçoivent une à la migration ; les
    abonnements existants gardent leur référence (`STAY-4H8KQ2`), déjà communiquée pour un paiement.
- **Décidé par la session** : les lettres `OF`, `PA` et `SB` (proposées, à changer sur demande).
- **Affichage** : le reçu montre la référence de la réservation (« Réservation n° STAY-CMBK-… ») ; les abonnements la
  montraient déjà.
- **Portée** : `App\Support\Reference`, `Booking` (à la création), migration `2026_12_23_100200_add_reference_to_bookings`,
  `UserSubscription::newReference`, `Subscribable::subscriptionReferenceCode` (Offer, Partner), `SubscriptionService`,
  `BookingReceiptController`, tests.
- **Tranché par** : humain (le format) ; session (les lettres des abonnements).
