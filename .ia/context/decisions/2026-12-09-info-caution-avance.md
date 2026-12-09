Remplacée par : 2026-12-09-message-lien-offre.md

# `2026-12-09` — « Info » d'un échange sur une offre : la caution et l'avance de loyer

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-09 : « add caution and avance loyer lines in info », puis « mettre
  comme sur la fiche de l'offre ».
- **Ce qui est retenu** : dans « Info » d'une conversation `offer_message`, après le prix, les lignes de la
  fiche de l'offre : une location au mois, « Caution : 2 mois » et « Avance de loyer : 3 mois », seulement s'il y en a ;
  un meublé, « Caution » et son montant, toujours (0 sans montant). Une vente : rien.
- **Décidé seul** : les libellés et les valeurs de la fiche (`offer::rental.deposit_months`, `advance_months`, `deposit`),
  pas les montants calculés de la page d'une demande ; pas de total ; les charges ne sont pas ajoutées (non demandées).
- **Portée** : web (module Offer). App : aucun changement.
- **Tranché par** : l'humain
