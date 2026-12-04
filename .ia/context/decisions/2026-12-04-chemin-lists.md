# `2026-12-04` — Le chemin d'une liste servie : `/lists/…` au lieu de `/profile/lists/…`

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-04 : « pourquoi profile dans le lien /profile/lists/ alors que ça
  n'a rien à voir avec le profil ? », puis « renommer /profile/lists/ en /lists/ ».
- **Ce qui est retenu** :
  - L'app ouvre une liste servie par `/lists/[liste]` ; les menus (« Mon espace », profil), les compteurs et les actions
    des cartes y mènent.
  - L'ancien chemin `/profile/lists/[liste]` reste dans l'app et ouvre la même liste : les notifications déjà
    enregistrées le portent dans leurs données.
  - Le serveur envoie `/lists/…` ; le chemin n'est écrit qu'une fois, `Listing::linkTo($nom)` et `Listing::link()`
    (paquet form), utilisés par les notifications d'une demande, le rappel, celles d'un partenaire et le lien des
    abonnements.
- **Motif** : les listes servies ne sont plus seulement celles du profil.
- **Portée** : mobile : route `src/app/lists/[list].tsx`, l'ancienne la réexporte, `_layout.tsx`, `ProfileMenuLinks`,
  `useItemActions`, tests. Web : `Listing::linkTo()`/`link()`, `Offer`, `Partner`, `BookingNotification`,
  `BookingReminder`, `PartnerNotification`, tests. Redéploiement de l'app nécessaire AVANT celui du serveur : une app
  sans la route `/lists/` n'ouvre pas les nouveaux liens.
- **Corollaires** : `openapi.json` garde l'ancien chemin dans quatre descriptions ; il n'a pas été régénéré (la
  génération stricte échoue sur des erreurs existantes, et le fichier est très en retard : plus de 9 000 lignes de
  différence). À régénérer dans un chantier à part.
- **Tranché par** : l'humain (demande dans le chat).
