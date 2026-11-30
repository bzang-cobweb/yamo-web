Remplace en partie : 2026-11-30-connexion-en-haut-a-gauche.md (l'inscription alignée à gauche, son titre)

# `2026-11-30` — Inscription : « Entrez vos informations », centré, sans pays

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-11-30 : « page du formulaire s'inscrire remplacer "saisissez vos
  informations" par "entrez vos informations" et centrer ; ajouter la sélection du pays après le champ téléphone »,
  puis : « en fait enlever le pays dans le formulaire ».
- **Ce qui est retenu** : le titre de `auth.register` devient « Entrez vos informations » (fr ; en et de inchangés).
  Titre et liens sont centrés. La page reste en haut du panneau. Pas de champ « Pays » à l'inscription : le pays se
  choisit dans « Mes informations » (décision 2026-11-30-pays-du-compte-tous-les-pays).
- **Motif** : la demande.
- **Portée** : web (`Modules/Auth/app/Forms/RegisterForm.php`, `Modules/Auth/lang/fr/form.php`).
- **Corollaires** : le nouveau mot de passe hors « Mot de passe oublié ? » reste la seule étape alignée à gauche.
- **Tranché par** : l'humain (demande dans le chat)
