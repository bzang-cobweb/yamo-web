# `2026-12-05` — Une ligne sous le nom dans l'en-tête d'un formulaire : « Membre depuis … »

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-05 : « ajouté un sous-titre a form avatar et mettre la date
  "membre depuis xxx" ».
- **Ce qui est retenu** :
  - `Form::avatar()` peut servir `subtitle` (facultatif) : une ligne sous le nom, en texte secondaire, centrée ; sans
    elle, rien ne change ;
  - le panneau d'un membre (`PartnerMemberForm`) y met « Membre depuis décembre 2026 » (en : « Member since … », de :
    « Mitglied seit … »), la date de son **rattachement au partenaire** (`partner_users.created_at`), au format mois et
    année comme la page d'un membre ;
  - app : `FormAvatar.subtitle`, affiché par `FormAvatarHeader` (`form-avatar-subtitle`).
- **Motif** : savoir depuis quand un compte fait partie du partenaire ; une capacité générique, réutilisable par
  tout formulaire servi.
- **Portée** : `packages/form` (`Form::avatar()`), `PartnerMemberForm`, traductions fr/en/de, `PartnerSpaceApiTest` ;
  app : `features/form/types`, `FormAvatarHeader`, `FormActions.test.tsx`. **Nouvelle version de l'app** nécessaire
  pour voir la ligne ; les versions actuelles l'ignorent.
