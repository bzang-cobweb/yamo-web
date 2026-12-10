Remplacée par : 2026-12-10-demande-carte-comme-fil.md

# `2026-12-10` — Carte d'une demande : les dates dans la ligne de l'étape en attente

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-10 : « ajouter les dates uniquement pour l'étape en attente »,
  puis « les cards ne doivent rien perdre mettre demande de visite/séjour le/du xxxx ».
- **Décision** :
  - Sur la carte d'une demande en attente de réponse, l'étape porte ses dates : « Demande de visite le 11 déc. 2026 »,
    « Demande de séjour du 1 déc. 2026 au 4 déc. 2026 ». Les autres étapes (« … acceptée », « … refusée »…) restent
    sans dates.
  - Dans « Messages », c'est tout. Dans « Demandes reçues » et le calendrier, pour ne rien perdre, une demande qui
    n'attend plus de réponse garde ses dates sur leur ligne (« Séjour du … au … ») ; en attente, elles ne sont pas
    répétées.
- **Motif** : la demande.
- **Portée** : serveur seulement (`Booking::conversationCard`, `OfferRequestItem`).
- **Tranché par** : l'humain.
