Remplacée par : 2026-12-06-retour-onglets-vers-mon-espace.md

# `2026-12-05` — « Mes offres » : le retour d'un autre onglet revient à « Mes offres »

Complète : 2026-12-02-barre-mes-offres.md

- **Type** : décision
- **Question posée** : « mes offres -> notifications -> bouton retour ne revient pas sur mes offres ».
- **Constat** : les onglets de la barre du bas d'une liste (« Notifications », « Calendrier » de « Mes offres ») s'affichent sur place, dans un en-tête à retour ; sans retour d'étape inscrit, la flèche fermait tout l'écran (`router.back()`), jusqu'au profil.
- **Ce qui est retenu** : sur un onglet autre que celui de la liste, la flèche de l'en-tête revient à l'onglet de la liste (« Mes offres ») ; depuis « Mes offres », elle ferme l'écran comme avant. Mécanique : `ListSection` inscrit ce retour par `useBackStep` (celui des formulaires à étapes).
- **Motif** : demande de l'humain ; seul l'app peut corriger la navigation (rien à servir). **Demande une nouvelle version de l'app.**
- **Portée** : app `ListSection` ; vaut pour toute liste qui sert une barre d'onglets.
- **Corollaires** : `ListSection.test.tsx` (le test échoue sans la correction). Le bouton retour matériel d'Android n'est pas relié à cet empilement (inchangé).
- **Tranché par** : humain (le besoin) ; session (la mécanique), 2026-12-05
