# `2026-12-17` — Page d'un pack : sans prix sous son titre

- **Type** : décision
- **Question posée** : « page d'un pack enlever le prix dans le sous-titre de la page » (humain, chat du 2026-12-17).
- **Décision** : sous le titre de la page d'un pack, « Pack 10 offres » seul, sans « · 2 000 FCFA / mois » (son prix est
  sur « Paiement ») ; sans nom, son titre est déjà « Pack 10 offres » : pas de sous-titre.
- **Mécanisme** : `PackSpaceMenu::page()` (`header.subtitle`) ; Le formulaire de suppression reprend le même sous-titre (`SubscriptionPack::pageSubtitle()`) ; `summaryLine()` retiré.
- **Portée** : serveur seulement ; test `MyPacksTest`.
- **Tranché par** : humain (sans sous-titre quand il ferait doublon : décidé seul).
