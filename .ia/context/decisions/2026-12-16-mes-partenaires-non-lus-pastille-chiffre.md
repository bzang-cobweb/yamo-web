# `2026-12-16` — « Mes partenaires » : les non lus en pastille chiffrée

- **Type** : décision
- **Question posée** : « mettre la pastille avec le chiffre pour les messages non lus » (humain, chat du 2026-12-16).
- **Décision** : sur la carte de « Mes partenaires », les messages non lus de sa conversation de validation sont une
  pastille verte avec le nombre, en haut à droite de la carte (comme « Messages »), plus « 1 message non lu » en bas
  de la carte. La pastille n'ouvre rien de particulier : la carte ouvre la page du partenaire, d'où « Validation »
  mène aux messages.
- **Remplace** : la ligne « x messages non lus » en bas de la carte, qui ouvrait les messages (décision
  2026-12-03-mes-partenaires-non-lus).
- **Mécanisme** : `MyPartnerListing::item()`, `ListItem::unreadCount()` (`unread_count`, déjà affiché par l'app).
- **Portée** : serveur seulement ; test `StartPartnerThreadsTest`.
- **Tranché par** : humain.
