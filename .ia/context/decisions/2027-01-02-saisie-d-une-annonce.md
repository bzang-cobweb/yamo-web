# `2027-01-02` — Quatre règles de saisie d'une annonce

- **Type** : décision
- **Demande de l'humain** : « corriger les quatre ensemble » (chat du 2027-01-02).
- **Ce qui est retenu** :
  - **charges** : 100 000 000 au plus, comme le loyer, au lieu de 100 000, un garde-fou du premier code trop bas pour des francs CFA ;
  - **prix** et **prix de vente** : toujours supérieurs à 0 ;
  - **réduction au mois** : jamais plus petite que celle à la semaine ; vide ou 0, celle de la semaine vaut aussi au mois ;
  - **disponibilité** : « Disponible dès le 1 mars 2027 », puis « Disponible : Maintenant » à partir de ce jour, au jour du pays, sur l'annonce et sur la page d'une visite.
- **Motif** : un annonceur ne pouvait pas saisir ses vraies charges ; 28 jours pouvaient coûter plus cher que 27 ; une date passée faisait croire à une annonce abandonnée.
- **Portée** : app et back-office (`RentalDomain`, `NotBelowWeeklyDiscount`, les deux `OfferForm`) ; serveur seulement. Les annonces déjà enregistrées ne changent qu'à leur prochaine modification.
- **Tranché par** : l'humain.
