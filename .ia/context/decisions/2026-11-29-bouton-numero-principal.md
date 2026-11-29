# `2026-11-29` — « Mes numéros » : on n'ajoute un numéro qu'avec le bouton du bas, et « Ajouter un numéro principal » quand le compte n'en a pas

Remplacée en partie par : 2026-11-29-numero-et-numeros-supplementaires.md

Remplace en partie : 2026-11-28-numeros-depuis-les-cartes.md (« Ajouter un numéro » dans le menu « ⋮ »)

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-11-29 :
  - « remplacer le bloc numéro principal juste par un bouton ajouter un numéro principal qui s'affiche juste quand il
    n'y a aucun numéro principal » ;
  - puis « garder le bouton en bas et enlever le menu qui permet d'ajouter ».
  - Il a aussi répondu à deux questions : la carte du numéro principal reste quand il y en a un, et le bouton se place
    dans la barre fixe du bas.
- **Ce qui est retenu** (`auth.phones`) :
  - Sans numéro principal (`users.phone` vide) : la liste n'a plus de carte « Aucun numéro principal ». La barre du bas
    porte « Ajouter un numéro principal », qui ouvre `auth.profile.phone`.
  - Avec un numéro principal : la carte reste en tête de liste. La barre du bas porte « Ajouter un numéro », qui ouvre
    `auth.profile.phones.create`.
  - Le menu « ⋮ » de la barre du haut est retiré.
- **Motif** : la demande. Un seul endroit pour ajouter un numéro.
- **Portée** : serveur seulement (`Modules/Auth/app/Lists/UserPhoneListing.php`, `Modules/Auth/lang/*/phones.php`). L'app
  affiche déjà `footer`.
- **Corollaires** : `phones.list.no_primary` est supprimé, et `add_primary` devient « Ajouter un numéro principal ».
- **Tranché par** : l'humain (demande dans le chat)
