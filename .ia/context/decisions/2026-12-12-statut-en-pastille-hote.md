# `2026-12-12` — « Réservations reçues » : le statut en pastille en bas, plus au bout des dates

Remplace (en partie) : 2026-12-10-demande-carte-comme-fil.md — le statut au bout de la ligne des dates, sur la carte
de l'hôte.

- **Type** : décision
- **Question posée** : « réservations reçues enlever le statut en fin de ligne et mettre en pastille en bas » (humain,
  chat du 2026-12-12).
- **Décision** : la carte de l'hôte (« Réservations reçues », « Réservations » de la page d'une offre, calendrier) montre
  le titre de l'offre puis « Séjour du … au … » / « Visite le … », sans statut. En bas, en pastilles :
  - le statut, de sa couleur (« Acceptée » vert, « Refusée », « Expirée »…) ; en attente avec un délai, « Répondre sous
    X h » en orange à sa place (décision 2026-12-10-repondre-sous-a-la-place) ; sans délai, « En attente » ;
  - puis, acceptée, l'échéance en rouge (décision 2026-12-12-pastille-echeance-hote-voyageur).
- **Motif** : la demande ; le statut se lit d'un coup d'œil, comme sur la carte du voyageur.
- **Portée** : `OfferRequestItem` ; serveur seulement. La carte de « Messages » (`Booking::conversationCard`) garde le
  statut au bout de sa ligne.
- **Tranché par** : humain.
