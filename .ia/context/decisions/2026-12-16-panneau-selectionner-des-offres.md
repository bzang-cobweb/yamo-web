# `2026-12-16` — Panneau « Ajouter des offres » d'un pack : « Sélectionner des offres » en titre

- **Type** : décision
- **Question posée** : « formulaire ajouter des offres titre du panel sélectionner des offres » (humain, chat du
  2026-12-16).
- **Décision** : le panneau qui s'ouvre depuis « Offres du pack » a pour titre « Sélectionner des offres » (en : « Select
  listings », de : « Angebote auswählen ») ; le bouton du bas qui l'ouvre garde « Ajouter des offres », le bouton
  d'envoi « Ajouter ».
- **Mécanisme** : `PackAddForm::title()`, clé `subscription::subscription.pack.add_title` (fr, en, de).
- **Portée** : serveur seulement ; test `MyPacksTest`.
- **Tranché par** : humain.
