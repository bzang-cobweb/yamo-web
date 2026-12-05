# `2026-12-05` — La ligne grise d'un lien de menu tient sur une ligne

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-05 : « tronquer la 2ème ligne du menu si plus d'une ligne »
  (la page « Informations » d'une offre, dont les étapes listent leurs champs).
- **Ce qui est retenu** : dans l'app, la ligne grise sous le libellé d'un lien de menu (profil, sous-menus servis : page
  d'un partenaire, d'une offre, « Informations »…) tient sur une ligne, coupée par « … » ; une ligne qui montre sans
  ouvrir (`info` : historique, statistiques) garde tout son texte, rien d'autre ne le montre.
- **Motif** : des liens réguliers, lisibles d'un coup d'œil.
- **Portée** : app : `ProfileMenuLink` (`numberOfLines`), `ProfileSubMenuScreen.test.tsx`. **Nouvelle version de l'app**
  nécessaire ; rien côté serveur.
