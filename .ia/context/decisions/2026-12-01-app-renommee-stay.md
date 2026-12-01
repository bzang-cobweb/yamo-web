# `2026-12-01` — L'application s'appelle « Stay »

- **Type** : décision
- **Question posée** : renommer l'app en « Stay » dans `app.json` ? (après l'intégration du logo,
  `2026-12-01-logo-stay-integre.md`).
- **Réponse** : « Yes, rename ».
  - App mobile (`app.json`) : `name` « Stay », `slug` et `scheme` « stay » (l'app n'est pas publiée, aucun lien
    `yamo://` ni projet EAS n'en dépend), texte de la permission photos « Stay accède à vos photos… ».
  - Serveur : `APP_NAME=Stay` dans `.env` et `.env.example` ; `GET /api/v1/app` sert `"name": "Stay"`, le nom
    affiché dans l'app et signé dans les e-mails et notifications.
- **Motif** : le changement de nom voulu par l'humain ; le nom affiché est servi par le serveur
  (`.ia/rules/serveur-d-abord.md`), `app.json` ne porte que le nom du téléphone (sous l'icône) et le lien profond.
- **Portée** : couvre le nom de l'app sur le téléphone et le nom servi en local. Ne couvre pas : le `.env` des
  serveurs déployés (à régler à leur prochain déploiement) ; la page `/` du web (`home.blade.php`, logo
  `yamo-logo-vertical-*`) ; les textes écrits en dur qui disent « yamo » (conditions et confidentialité dans
  `resources/legal/`, e-mails de vérification et de changement d'adresse, nom du fichier `yamo-donnees.json`) ; les
  clés de stockage internes de l'app (préfixe `yamo`), que l'on garde pour ne pas déconnecter les membres.
- **Corollaires** : le nom sous l'icône et le lien profond `stay://` ne changent qu'avec une nouvelle version native
  de l'app ; un lien `yamo://` éventuel ne l'ouvre plus.
- **Tranché par** : humain, en conversation, le 2026-12-01 ; le slug, le schéma et les clés de stockage, par la session.
