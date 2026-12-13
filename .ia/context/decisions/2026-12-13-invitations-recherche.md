# `2026-12-13` — « Invitations en attente » : une recherche sur l'e-mail et le téléphone

- **Type** : décision
- **Question posée** : « ajouter la recherche sur email et telephone » (humain, chat du 2026-12-14, sur la liste
  « Invitations en attente » d'un partenaire).
- **Décision** : la liste « Invitations en attente » a un champ « Rechercher un e-mail ou un téléphone », côté serveur
  comme les autres listes ; il cherche dans le contact saisi. Un téléphone se trouve aussi tapé avec des espaces
  (« 6 70 00 » trouve « +237670000005 ») : les chiffres seuls sont cherchés en plus.
- **Portée** : serveur — `PartnerInvitationsListing` (`searchPlaceholder`, `search`), texte `invitation.search` (fr, en,
  de), test. Aucun changement d'app.
- **Tranché par** : humain.
