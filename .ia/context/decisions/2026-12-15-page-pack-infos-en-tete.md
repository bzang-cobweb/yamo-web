# `2026-12-15` — Page d'un pack : ses informations avant la recherche

- **Type** : décision
- **Question posée** : —
- **Réponse de l'humain** : « page detail pack : liens menu : renommer et supprimer enlever "le pack" ; titre de la page
  "Pack" ; nom du pack, pack x offres, date, statut, prix tout ça avant la recherche / Formulaire prendre un pack : label
  Nom tout simplement / ajouter des offres : nom du pack et nombre de places libres sur x ».
- **Remplace** : sur la page d'un pack, son nom dans la barre et son prix en sous-titre de barre
  (2026-12-14-page-pack-liste, 2026-12-14-pack-sous-titre-barre), le nombre « 4/10 offres » seul en tête.
- **Ce qui est retenu** :
  - Barre : « Pack ». Avant la recherche, centrés (`intro`, `Listing::introFor`) : son nom (sinon « Pack 10 offres ») ;
    dessous « Pack 10 offres » s'il a un nom, sa période, son prix par mois ; sa pastille de statut en dernier ; gardés
    même sans offre ni résultat (« tout centrer avant la recherche et enlever x/x offres et garder le là où il était
    avant la liste ») ; son nom au style du titre d'une page, 18 gras (`title_style: title`, « le nom du pack un peu plus
    grand style du titre de page »).
  - Avant la liste, son nombre d'offres, comme les autres listes : « 4/10 offres », recherche comprise ; caché sans
    offre ni résultat (décision 2026-12-11-liste-vide-sans-doublon).
  - Menu ⋮ : « Renommer », « Supprimer » (sans « le pack ») ; plus « Ajouter des offres », seulement en bas (« pack page
    menu enlever lien ajouter des offres »).
  - « Prendre ce pack » : le champ s'appelle « Nom ».
  - « Ajouter des offres » : « Studios de Douala · 8 places libres sur 10 ».
  - App : une liste peut servir, au-dessus de sa recherche, ce dont elle parle (`intro` : titre, lignes, pastille,
    centré), en plus de son intitulé en tête des items (`ProfileListScreen`).
- **Motif** : demande de l'humain.
- **Portée** : la page d'un pack ; capacité générique pour les listes.
- **Corollaires** : nouvelle version de l'app nécessaire ; le sous-titre de barre servi (`subtitleFor`) reste
  disponible, inutilisé.
- **Ensuite (2026-12-15)** : la pastille d'un pack en cours porte sa date, « En cours jusqu'au 13 janv. 2027 »
  (« pastille en cours mettre la date »), sur sa carte de « Mes packs » comme sur sa page ; la ligne « Jusqu'au … » en
  double disparaît (terminé : « Terminé le … » reste) ; « Mes packs » affiche le nombre de packs avant la liste,
  « 2 packs », comme les autres listes (« mes packs mettre x packs avant la liste »).
- **Puis** : « le mois en version court », « garder les prix aussi » : le prix d'un pack au mois en court, comme celui
  d'une offre, « 2 000 FCFA / mois » (« Tarifs » garde « par mois ») ; les dates sont déjà au mois court (« 14 janv.
  2027 » ; juin n'a pas d'abréviation).
- **« Mes packs »** : plus de suppression sur ses cartes (« cards mes packs enlever la suppression ») ; la recherche, sur
  son nom ou sa taille (« ajouter la recherche sur mes packs ») ; dans « Espace annonceur », sa deuxième ligne comme
  « Réservations reçues » : « 1 en attente · 2 en cours », les zéros omis, rien sans pack attendu ni en cours.
