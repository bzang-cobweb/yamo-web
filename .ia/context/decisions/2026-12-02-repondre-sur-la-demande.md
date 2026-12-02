# `2026-12-02` — On répond à une demande sur sa page, et seulement là

- **Type** : décision
- **Remplace** : 2026-11-22-traiter-si-en-attente.md
- **Remplace en partie** : 2026-11-19-contrat-calendrier-offre.md (répondre depuis le panneau d'un jour),
  2026-11-22-calendrier-carte-demandes-recues.md (Accepter et Refuser sur les cartes du calendrier)
- **Question posée** : l'humain, dans le chat, le 2026-12-02 : « on tourne en rond si on clique sur une card dans détail
  calendrier puis sur traiter la demande », puis « je ne suis pas convaincu de tout ce processus » ; proposition : un
  seul endroit pour répondre (la page de la demande), le calendrier pour voir et bloquer, les notifications comme
  boîte de réception ; réponse : « Oui, fais-le ».
- **Ce qui est retenu** :
  - Page d'une demande, pour le propriétaire, tant qu'elle attend une réponse : « Accepter » (bouton principal) et
    « Refuser » (second bouton) ouvrent leur formulaire (`BookingThreadDetailsService`). Sinon, pas de bouton (sauf
    « Inviter à donner un avis », inchangé).
  - Plus de « Traiter la demande » : les notifications reçues par le propriétaire ne portent plus de lien vers le
    calendrier (`BookingNotification`), la clé `offer::booking.notify.handle` est retirée.
  - Les cartes des calendriers n'ont plus de boutons : toucher une carte ouvre la page de la demande
    (`ReceivedBookingListing::withAnswerActions` retiré).
- **Motif** : la boucle calendrier → demande → calendrier ; un seul endroit pour répondre, en voyant toute la demande.
- **Portée** : web (`BookingThreadDetailsService`, `BookingNotification`, `OfferCalendar`, `ReceivedBookingListing`,
  textes, tests). Rien dans l'app.
- **Tranché par** : l'humain (accord dans le chat)
