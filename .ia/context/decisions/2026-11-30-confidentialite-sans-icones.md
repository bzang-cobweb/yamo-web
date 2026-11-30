# `2026-11-30` — Sous-menu « Confidentialité » : sans icônes, une deuxième ligne

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-11-30 : « sous menu confidentialité : enlever les icônes et
  mettre un label comme deuxième ligne ».
- **Ce qui est retenu** : comme « Informations personnelles » (`ProfileMenuService::WITHOUT_ICONS`), les liens de
  « Confidentialité » n'ont plus d'icône et portent une deuxième ligne grise (`description`) :
  - Visibilité du profil : le choix actuel (« Tout le monde sur yamo », « Les membres identifiés »…) ;
  - Avis : « Pays, région et ville montrés » ou « Lieu non montré », selon le réglage ;
  - Mes données : « Recevoir une copie par e-mail » ;
  - Conditions et confidentialité : « Version 1.0 » (la version acceptée, sinon la version en cours) ;
  - Supprimer mon compte : « Définitivement après 30 jours » (`auth.account_deletion.grace_days`).
  Textes en fr, en et de (`auth::mobile.profile.privacyLines`).
- **Motif** : la demande. Le réglage actuel se lit sans ouvrir la page.
- **Portée** : web (`ProfileMenuService`, `ProfileMenuKey::descriptionFor`, `lang/*/mobile.php`). L'app affiche déjà la
  deuxième ligne et l'absence d'icône.
- **Corollaires** : aucun autre.
- **Tranché par** : l'humain (demande dans le chat) ; les textes de la deuxième ligne, par l'agent
