# `2026-12-10` — Les instructions d'arrivée, privées, sur la réservation acceptée

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-10, a retenu le point 7 des améliorations (les infos d'arrivée
  sur la page une fois acceptée, comme Airbnb) ; exécuté en mode nuit.
- **Décision** :
  - Un champ facultatif de l'offre, « Instructions d'arrivée » (accès, clés, digicode, personne à contacter), dans
    l'étape « Localisation » du formulaire de l'app, après l'indication, et dans l'onglet « Accès » du back-office ;
    pour une location (pas une vente) d'un bien bâti (pas un terrain). 2 000 caractères au plus.
  - Privé : jamais sur la fiche de l'offre.
  - Sur la page d'une réservation **acceptée** (ou terminée), un bloc « Arrivée » après l'adresse (en tête sans
    adresse), au client et au propriétaire.
- **Motif** : donner au client ce qu'il lui faut pour arriver, au bon moment, sans le publier.
- **Portée** : serveur seulement, sans migration (attribut du domaine, dans `offers.details`) : `RentalDomain`
  (`attributes`, `formSteps`, `adjustFacts`, `accessAttributes`), `BookingSpaceMenu::arrival` ; textes
  `rental.arrival_instructions*`, `booking.space.arrival`.
- **Corollaires** : pas traduit (texte saisi une fois par le propriétaire) ; pas encore rappelé dans l'e-mail de la veille.
- **Tranché par** : l'humain (le point), session de nuit (le champ, sa place, sa visibilité).
