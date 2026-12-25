Remplacée (en partie) par : 2026-12-25-regle-d-annulation-en-jours.md

Remplace : 2026-12-11-regle-d-annulation-par-offre.md
Remplace (en partie) : 2026-12-02-annulation-48-heures.md, 2026-12-10-reservation-regle-annulation.md

# `2026-12-25` — Une réservation acceptée s'annule jusqu'à la veille, par les deux membres ; à moins de 48 heures, c'est « tardif »

- **Type** : décision
- **Question posée** : l'annulation s'arrêtait 48 heures avant, ou selon une règle propre à l'annonce. L'humain, le 2026-12-25 :
  « est-ce important la règle sur l'annulation vu qu'on paye pas avant ? »
- **Décision** :
  - le client et l'annonceur annulent une réservation acceptée jusqu'à la veille de l'arrivée ou de la visite, avec un motif ;
  - à moins du délai du back-office (48 heures par défaut), l'annulation est dite tardive à l'autre membre, dans l'e-mail et le SMS ; rien n'est
    bloqué ;
  - le statut est « Annulée », sur la page comme dans le fil, sans « tardive » ni qui a annulé (« garder le statut simplement
    annulée », « enlever le bloc annulation », 2026-12-25) ; dans le fil, le message de celui qui annule dit « Réservation de séjour
    annulée. » (ou « de visite »), puis le motif à la ligne ;
  - quand l'annonceur annule, les dates se libèrent tout de suite ;
  - la règle d'annulation par annonce disparaît.
- **Tranché par** : humain, 2026-12-25 (« jusqu'à la veille », « L'ajouter », « Libérer les dates », « Valider le contrat »).
- **Motif** : aucun paiement ne passe par Stay avant l'arrivée ; bloquer une annulation ne protège personne, l'autre membre a
  surtout besoin d'être prévenu.
- **Portée** : contrat `specs/2026-12-25-annulation-tardive.md` ; documentation `docs/reservations-annulation.md`.
- **Corollaires** :
  - « tardive » et la raison sont gardées sur la réservation au moment d'annuler ; changer le délai ne change pas le passé ;
  - une annulation par Stay n'est jamais tardive ;
  - si un paiement passait un jour par Stay avant l'arrivée, cette décision serait à revoir.
