# `2026-12-25` — La fiche d'un compte au back-office garde son propre enregistrement

- **Type** : risque assumé
- **Constat** : la recherche des doublons entre l'app et le back-office n'a trouvé qu'un écart d'effets non voulu : la fiche
  d'un compte enregistre elle-même le mot de passe, l'e-mail et le téléphone, sans les services de l'app.
  - Mot de passe changé par l'équipe : les appareils du membre restent connectés (l'app déconnecte les autres).
  - E-mail changé : il garde la date de vérification de l'ancien ; l'ancienne adresse n'est pas prévenue.
  - L'e-mail d'un compte suspendu ou fermé est accepté sur un autre compte.
  - Téléphone : seul le numéro principal des autres comptes est contrôlé (lu dans le code, pas essayé).
- **Décision** : laisser ainsi.
- **Tranché par** : humain, 2026-12-25 (« Laisser ainsi »), après présentation des écarts et d'une correction.
- **Motif** : non précisé par l'humain.
- **Portée** : la fiche d'un compte au back-office (`UserForm`, `EditUser`). Les services de l'app ne changent pas.
- **Corollaires** : changer le mot de passe d'un compte piraté au back-office ne déconnecte pas le pirate de l'app ; le
  suspendre coupe l'accès. Ces écarts ne se re-signalent pas. Les doublons sans différence d'effet (membres d'un
  partenaire, création d'un signalement, historique des fils) se regroupent quand on modifie ces écrans.
