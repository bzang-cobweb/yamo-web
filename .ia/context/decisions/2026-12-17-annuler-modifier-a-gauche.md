# `2026-12-17` — Annuler, modifier une demande : le texte à gauche

- **Type** : décision
- **Question posée** : « annuler et modifier texte aligné à gauche » (humain, chat du 2026-12-17).
- **Décision** : dans les panneaux « Annuler » et « Modifier » d'une demande, le texte du contenu (les dates en
  sous-titre, la règle d'annulation) est aligné à gauche, comme les champs ; avant, centré.
- **Remplace** : le titre centré (décisions 2026-12-08-annuler-proprietaire-titre et 2026-12-08-modifier-proprietaire-titre,
  pour l'alignement).
- **Mécanisme** : `titleAlign()` = `start` dans `BookingCancelForm` et `BookingEditForm`.
- **Portée** : serveur seulement ; test `BookingApiTest`.
- **Tranché par** : humain.
