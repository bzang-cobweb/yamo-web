Remplacée par : 2026-12-09-avis-sans-conversation.md


# `2026-12-09` — Le fil des avis d'une demande porte « Laisser un avis », selon la règle des avis

- **Type** : décision
- **Complète** : 2026-12-08-avis-bouton-tant-que-pas-donne.md, 2026-12-08-laisser-avis-apres-le-membre.md,
  2026-12-09-avis-lien-reservation.md
- **Question posée** : l'humain, dans le chat, le 2026-12-09 : « sur un fil review mettre le bouton Laisser un avis
  selon la règle des avis ».
- **Décision** : en bas de la conversation des avis d'une demande (sujet `review`), le même bouton que sur la page de la
  demande, ouvert en panneau :
  - le membre : « Laisser un avis » (`offer.review`), séjour terminé, s'il peut donner son avis et ne l'a pas donné ;
  - le propriétaire : « Laisser votre avis » (`offer.booking.review-guest`), une fois l'avis du membre donné et tant
    que le sien ne l'est pas ;
  - avis donné : plus de bouton (il se modifie depuis son bloc sur la page de la demande).
- **Où** : la règle est une seule, `BookingSpaceMenu::reviewButton()`, utilisée par le bas de la page de la demande et
  par `AddBookingToConversation`. Une conversation close (`acceptsMessages` faux) perd son bouton, sauf si l'écouteur
  le garde (`ConversationSerializing::$keepsLink`) : ce n'est pas « Écrire ».
- **Motif** : le fil des avis est l'endroit où l'invitation arrive ; on y répond sans passer par la demande.
- **Portée** : le fil `review` seulement ; le fil de la demande reste sans bouton une fois terminée
  (décision 2026-12-08-notification-terminee-sans-ecrire). L'app refait la page après l'envoi : le bouton disparaît.
