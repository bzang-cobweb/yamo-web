Remplacée en partie par : 2026-12-05-page-partenaire-menu.md

# `2026-12-05` — Page d'un partenaire : « Supprimer » en bas, comme « Se déconnecter »

- **Type** : décision
- **Complète** : 2026-12-05-page-partenaire.md, 2026-12-03-partenaire-supprimer.md
- **Question posée** : l'humain, dans le chat, le 2026-12-05 : « Mettre le lien supprimer comme se déconnecter dans
  profil ? » ; avis : oui, en bas de la page, pour un administrateur, avec confirmation ; une capacité générique de
  l'app (un bouton servi en bas d'un sous-menu) ; garder « Supprimer » dans le menu ⋮ de la carte tant que la nouvelle
  version n'est pas publiée ; réponse : « Oui, ajoute-le ».
- **Ce qui est retenu** :
  - la page du partenaire sert `footer` pour un administrateur (règle `delete`) : « Supprimer », la confirmation de la
    carte, `DELETE /v1/partners/{id}` (en corbeille pour tous), suite `back` avec « Partenaire supprimé. » ;
  - app : `ProfileSubMenuScreen` affiche `footer` en bouton plein (`SubmitButton`, celui d'un formulaire), rouge s'il est
    `destructive` (demande « ajouter le bouton rouge »), fixé en bas de l'écran dans la barre des formulaires
    (`useFixedFooter`, demande « at the bottom page ») ; sans barre fixe, sous les liens ; confirmation
    (`Alert`), envoi, puis retour à l'écran précédent avec le message (`back`), sinon le message et la page rechargée ;
    un envoi que l'app ne sait pas faire (`profileSubmission` refuse) : pas de bouton ;
  - « Supprimer » reste dans le menu ⋮ de la carte de « Mes partenaires » pour les versions de l'app sans ce bouton ; à
    retirer une fois la nouvelle version publiée.
- **Motif** : la page est l'endroit où l'on gère son partenaire ; l'action destructive en bas, à l'écart des liens.
- **Portée** : `PartnerSpaceMenu`, tests ; app : `ProfileSubMenuScreen`, type `ProfileSubMenuFooter` (même version que
  2026-12-05-page-partenaire).
- **Corollaires** : retirer « Supprimer » du menu ⋮ de la carte après la publication de la nouvelle version de l'app.
- **Tranché par** : humain
