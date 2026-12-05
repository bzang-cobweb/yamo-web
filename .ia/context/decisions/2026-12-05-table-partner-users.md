# `2026-12-05` — La table des membres d'un partenaire s'appelle `partner_users`

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-05 : « renommer donc la table user_partners en
  partner_users » ; la table s'appelait en fait `partner_user` (aucune `user_partners`).
- **Ce qui est retenu** : migration `2026_12_10_120000_rename_partner_user_to_partner_users` (`Schema::rename`, retour
  arrière vers `partner_user`) ; lignes, colonnes et clés inchangées ; le nom vit dans `Partner::MEMBERS_TABLE`, passé aux
  deux relations (`Partner::users()`, `User::partners`) et utilisé par `PartnerMembersListing` et `PartnerService`.
- **Motif** : un nom au pluriel, comme `partner_invitations`.
- **Portée** : migration, `Partner`, `PartnerServiceProvider`, `PartnerMembersListing`, `PartnerService`, commentaires,
  `PartnerThreadTest`. À lancer en production avec les autres migrations.
