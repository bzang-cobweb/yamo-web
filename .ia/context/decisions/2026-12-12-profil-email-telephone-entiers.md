# `2026-12-12` — « Profil » : l'e-mail et le téléphone en entier

Remplace (en partie) : 2026-11-27-email-telephone-masques.md — pour les pages du compte connecté.

- **Type** : décision
- **Question posée** : « mon profil afficher email et téléphone » (humain, chat du 2026-12-12), les pages les montrant
  masqués (« d•••@example.test », « +23 ••• 01 »).
- **Décision** : le compte connecté voit son e-mail et son numéro (au format international) en entier :
  - sous son nom, sur la page « Profil » (app) ;
  - dans « Informations personnelles », les lignes « Adresse e-mail » et « Numéro de téléphone » (serveur), toujours
    suivies de « non vérifiée / non vérifié » s'il y a lieu.
  Ailleurs, rien ne change : le rappel du dernier compte sur l'écran de connexion, les formulaires de changement
  d'e-mail ou de numéro, le contact d'urgence, la liste des numéros, les membres d'un partenaire, le contact d'une
  réservation restent masqués ; le serveur sert toujours `email_masked` et `phone_masked` (le rappel de connexion les
  garde sur l'appareil).
- **Portée** : app (dépôt mobile) — `ProfileScreen`, test ; serveur — `ProfileMenuKey`, test.
- **Tranché par** : humain.
