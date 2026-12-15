Remplacée par : 2026-12-14-page-pack-liste.md

# `2026-12-14` — La page d'un pack comme celle d'un partenaire

- **Type** : décision
- **Question posée** : —
- **Réponse de l'humain** : « la page de détail pack charge la liste des offres du pack comme les membres d'un
  partenaire ».
- **Remplace** : la page d'un pack en liste d'offres avec en-tête (2026-12-14-mes-packs, 2026-12-14-pastille-statut-pack
  pour la page, 2026-12-14-titre-pack-style-pages).
- **Ce qui est retenu** :
  - La carte d'un pack de « Mes packs » ouvre sa page, un sous-menu du profil `pack.{id}` (`PackSpaceMenu`), comme
    celle d'un partenaire : dans la barre « Pack » ; en tête « Pack 10 offres », son prix par mois et sa période, sa
    pastille de statut ; ses liens « Offres » (« 4/10 offres », la liste de ses offres, comme « Membres ») et
    « Paiement et messages » (sa conversation) ; en bas « Ajouter des offres » s'il a une place, sinon « Prolonger ce
    pack » quand c'est permis ; dans le menu ⋮, « Supprimer le pack » s'il n'est pas en cours (et « Prolonger ce
    pack » quand le bas est pris). Son détenteur seul ; un autre compte : introuvable.
  - La liste de ses offres (`offer.pack`) : « Offres du pack », « 4/10 offres » en tête comme le nombre de membres, ses
    cartes comme les favoris, « Ajouter des offres ».
  - La ligne « Pack » de la page d'une offre et l'en-tête de la conversation d'un pack mènent à sa page.
  - App : rien de nouveau (les capacités d'un sous-menu servent) ; la pastille d'en-tête de liste ajoutée plus tôt
    est retirée de l'app, plus utile.
- **Motif** : demande de l'humain ; même présentation que la page d'un partenaire.
- **Portée** : les packs d'offres.
- **Corollaires** : seul changement d'app restant de ces retours : « Mes packs » relu au retour de « Tarifs »
  (décision 2026-12-14-prendre-un-pack-mes-packs-relu).
