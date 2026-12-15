# `2026-12-14` — Le prix par mois d'un pack sous le titre de sa page

- **Type** : décision
- **Question posée** : —
- **Réponse de l'humain** : « prix par mois comme sous-titre de la page ».
- **Ce qui est retenu** :
  - La liste des offres d'un pack : dans la barre, « Pack 10 offres » et dessous son prix par mois (« 2 000 FCFA par
    mois », « Gratuit ») ; en tête de la liste, ses places, sa période, sa pastille.
  - Capacité générique : une liste servie peut avoir un sous-titre dans la barre (`Listing::subtitleFor`, clé
    `subtitle`, envoyée seulement quand il y en a un). App : `ProfileListScreen` le passe à la barre (`BackHeader`
    savait déjà l'afficher).
- **Motif** : demande de l'humain.
- **Portée** : toutes les listes servies (aucune autre n'en sert aujourd'hui).
- **Corollaires** : nouvelle version de l'app nécessaire.
