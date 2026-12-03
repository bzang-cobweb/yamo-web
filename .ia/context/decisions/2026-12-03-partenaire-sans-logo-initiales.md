Remplacée par : 2026-12-03-logo-vide-icone.md

# `2026-12-03` — Carte de « Mes partenaires » sans logo : ses initiales sur un carré de couleur

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-03 : « partenaire cards prévoir un affichage si logo
  partenaire est vide » ; options : initiales, texte sur toute la largeur, icône générique ; réponse : « Initiales ».
- **Ce qui est retenu** :
  - Serveur : `ListItem::imageInitials(text, color)`, servi `image_initials` seulement sans image ;
    `Partner::initials()` : les premières lettres de ses deux premiers mots, en majuscules et sans accent (« Test sans
    logo » → « TS »), et une couleur choisie par son identifiant parmi six (`Partner::INITIALS_COLORS`).
  - App : à la place du carré vide, ses initiales en blanc sur sa couleur, à la taille d'un logo ; décoratif, caché aux
    lecteurs d'écran (le nom est lu). Capacité générique pour toute carte à image latérale.
- **Motif** : la demande ; des cartes alignées et reconnaissables.
- **Portée** : web (`packages/form` `ListItem`, `Partner`, `MyPartnerListing`, `MyPartnerApiTest`) ; app
  (`ListItemCard`, `types`, `ProfileListScreen.test.tsx`). Redéploiement de l'app : une app plus ancienne garde le carré
  vide.
- **Tranché par** : l'humain (choix dans le chat) ; les couleurs et la règle des initiales : décidées seules.
