# `2026-12-16` — Formulaire « Abonnement » d'un partenaire : le texte comme celui de « Packs », à gauche

- **Type** : décision
- **Question posée** : « formulaire abonnement changer le texte en s'inspirant de celui de packs et aligné à gauche »
  (humain, chat du 2026-12-16).
- **Décision** : le formulaire « Abonnement » d'un partenaire dit à quoi sert un abonnement et comment il se paie, sur le
  modèle du texte de « Packs » : « Un abonnement permet d'afficher votre partenaire sur l'application pendant sa durée.
  Un abonnement payant se règle hors de l'application ; l'affichage démarre ou se prolonge dès réception du paiement. »
  (fr, en, de). Sa note et ce texte sont alignés à gauche. « Prolonger ce pack » garde son texte et reste centré.
- **Remplace** : pour un partenaire, le texte du paiement et l'alignement centré (décision 2026-12-05-formules-centrees).
- **Mécanisme** : `SubscriptionExtendForm::description()` et `titleAlign()` (`start`) pour un partenaire ; clé
  `subscription.form.partner_intro`.
- **Portée** : serveur seulement ; test `PartnerSpaceApiTest`.
- **Tranché par** : humain.
