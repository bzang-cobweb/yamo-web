Remplace en partie : 2026-12-03-abonnements.md (« Prolonger » dans le menu de la carte d'un partenaire)

# `2026-12-05` — « Prolonger » en bas de la page d'un partenaire

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-05 : « déplacer prolonger dans le footer de la page partenaire ?
  est-ce une bonne idée ? » ; avis : oui, c'est l'action principale de la page au moment où elle apparaît, à l'inverse de
  « Supprimer » ; comme la page « Abonnement » ; réponse : « Oui, fais-le ».
- **Ce qui est retenu** :
  - la page du partenaire sert `footer` : « Prolonger », qui ouvre l'écran des formules (`subscription.extend`), dans
    les mêmes conditions qu'avant (un administrateur ; validé ; dans ses derniers jours, fini ou sans dates ; aucun
    abonnement en attente ; une formule proposée, `ExtendAction::record`) ; sinon pas de bouton ;
  - la carte de « Mes partenaires » ne sert plus « Prolonger » : plus de menu sur la carte ;
  - app : `ProfileSubMenuScreen` montre le bouton servi en bas, plein, dans la barre fixe comme celui d'un formulaire
    (rouge s'il est destructif) ; il ouvre un formulaire (`form`, `record`), un écran (`link`), ou envoie sa demande
    après sa confirmation ; le menu ⋮ et ce bouton partagent la même façon de lancer une entrée.
- **Corollaires** : la version de l'app déjà publiée, sans la page du partenaire, n'a plus « Prolonger » sur la carte
  jusqu'à la nouvelle version.
- **Portée** : `PartnerSpaceMenu`, `MyPartnerListing`, tests ; app : `ProfileSubMenuScreen`, types, tests (même version
  que 2026-12-05-page-partenaire).
- **Tranché par** : humain
