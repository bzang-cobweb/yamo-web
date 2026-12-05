Remplace en partie : 2026-12-05-page-partenaire-supprimer.md (le bouton rouge en bas), 2026-12-05-page-partenaire-page-publique.md (le lien « Page publique » dans la liste)

# `2026-12-05` — Page d'un partenaire : un menu ⋮ avec « Voir la page publique » et « Supprimer »

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-05 : « que penses-tu de mettre un menu 3 petits points sur la
  page avec les liens voir et supprimer et enlever le bouton supprimer en bas de page et le lien voir dans le menu ? » ;
  avis : bonne idée (une action rare et destructive n'a pas besoin d'un gros bouton ; la liste reste la gestion ; comme
  les autres écrans) ; réponse : « Oui, fais-le ».
- **Ce qui est retenu** :
  - la page du partenaire sert `menu`, le menu ⋮ de sa barre du haut : « Voir la page publique » (sa page publique) pour
    tous ses comptes, puis « Supprimer » pour un administrateur, en rouge, après la confirmation, en corbeille pour tous,
    puis retour à « Mes partenaires » avec « Partenaire supprimé. » ;
  - plus de bouton rouge en bas (`footer`, plus servi) ni de lien « Page publique » dans la liste ;
  - app : `ProfileSubMenuScreen` montre le menu ⋮ servi à droite de la barre (`ProfileScreenShell` passe `right` à
    `BackHeader`) ; une entrée ouvre un écran (`link`) ou envoie sa demande après sa confirmation ; une entrée inconnue est
    ignorée ; le bouton du bas d'un sous-menu (`footer`), jamais publié, est retiré.
- **Portée** : `PartnerSpaceMenu`, traductions, tests ; app : `ProfileSubMenuScreen`, `ProfileScreenShell`, types,
  tests (même version que 2026-12-05-page-partenaire).
- **Tranché par** : humain
