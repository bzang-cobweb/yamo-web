# `2026-12-12` — La référence d'une réservation sur sa page et dans ses e-mails

Complète : 2026-12-12-references.md

- **Type** : décision
- **Question posée** : « ajoute la référence sur la page réservation et les mails » (humain, chat du 2026-12-12).
- **Décision** :
  - page de la réservation : un bloc « Référence » (« STAY-CMBK-7K3F9Q »), après les autres blocs d'information,
    pour le client comme pour l'hôte ;
  - e-mails d'une réservation (demande, modification, acceptation, refus, annulation, rappel de réponse, expiration,
    veille, invitation à donner son avis, à noter le client, note reçue) : une ligne « Réservation n° STAY-CMBK-… » avant
    la formule de fin, comme sur le reçu. Pas dans les SMS, pour qu'ils restent courts.
- **Portée** : `BookingSpaceMenu`, `BookingText::referenceLine`, les notifications de réservation, lang
  `booking.space.reference` (fr, en, de) ; serveur seulement.
- **Tranché par** : humain ; session (sa place sur la page, pas de SMS).
