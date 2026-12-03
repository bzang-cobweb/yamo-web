# `2026-12-03` — « Mes partenaires » : « Ajouter un partenaire » dans le menu ⋮ du haut

- **Type** : décision
- **Remplace en partie** : 2026-11-24-devenir-partenaire.md et 2026-11-27-mes-partenaires-ajouter.md (le bouton fixe
  en bas)
- **Question posée** : l'humain, dans le chat, le 2026-12-03 : « mes partenaires déplacer ajouter dans un menu 3 petits
  points », puis « renommer le libellé en ajouter ».
- **Ce qui est retenu** : « Ajouter un partenaire » n'est plus un bouton fixe en bas de « Mes partenaires » ; c'est
  l'entrée « Ajouter » du menu ⋮ de la barre du haut (`header_actions`, clé `partner.member.add_menu` ; le formulaire
  garde son titre « Ajouter un partenaire »), qui ouvre le formulaire d'ajout en page entière, comme
  « Ajouter » de « Mes offres » (décision 2026-12-02-mes-offres-ajouter-en-menu). Pas proposé à qui ne peut pas créer.
- **Motif** : la demande ; le même geste que « Mes offres ».
- **Portée** : web (`MyPartnerListing::headerActionsFor`, plus de `footer()`, traductions des trois langues ; `MyPartnerApiTest`). Servi par le
  serveur, sans redéploiement de l'app ; vérifié dans le simulateur.
- **Tranché par** : l'humain (demande dans le chat).
