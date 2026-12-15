# `2026-12-14` — Un pack ouvre directement la liste de ses offres

- **Type** : décision
- **Question posée** : « Quand on touche un pack dans « Mes packs », que doit-on voir ? » (après « je ne veux pas la
  même chose que les membres d'un partenaire, je veux juste une liste »).
- **Réponse de l'humain** : « Directement ses offres ».
- **Remplace** : 2026-12-14-page-pack-comme-partenaire (la page intermédiaire, retirée) ; les petites cartes à deux par
  ligne de 2026-12-14-mes-packs.
- **Ce qui est retenu** :
  - La carte d'un pack ouvre la liste de ses offres (`offer.pack`), une par ligne, chacune avec la carte de « Mes offres »
    (statut et affichage, note, vues, favoris, adresse, réservations, non lus ; « page pack cards offres comme dans mes
    offres », 2026-12-15), sans sa pastille d'abonnement (« Pas affichée »… : « enlever le statut pour abonnement »), et la
    croix « Retirer du pack » sur sa photo ; d'abord sa photo à gauche (`imageSide`), avec
    la recherche sur leur titre (« ajouter la recherche »), comme « Mes offres ».
  - « Pack 10 offres » dans la barre, titre de la page (« titre du contenu comme titre de la page »), son prix par mois
    dessous (décision 2026-12-14-pack-sous-titre-barre) ; en tête, comme le nombre d'éléments des autres listes,
    « 4/10 offres » (recherche comprise, « x/y offres à la place de x offres »), puis sa période et sa pastille de statut ;
    sans offre (ou sans résultat), pas d'en-tête, le texte de la liste vide seul, comme les autres listes (« même règles
    si la liste est vide », décision 2026-12-11-liste-vide-sans-doublon).
  - Menu ⋮ : « Ajouter des offres » (une place libre), « Prolonger ce pack » (permis), « Paiement et messages » (sa
    conversation), « Supprimer le pack » (pas en cours). En bas : « Ajouter des offres », sinon « Paiement et
    messages » s'il attend son paiement, sinon « Prolonger ce pack ».
  - La ligne « Pack » de la page d'une offre ouvre cette liste ; l'en-tête de la conversation d'un pack mène à « Mes
    packs ».
- **Motif** : demande de l'humain.
- **Portée** : les packs d'offres.
- **Corollaires** : app : la pastille d'en-tête (décision 2026-12-14-pastille-statut-pack) reste ; le titre au style des
  pages (2026-12-14-titre-pack-style-pages) est retiré, le titre étant dans la barre ; nouvelle version de l'app
  nécessaire.
