# `2026-12-08` — « Inviter à donner un avis » : un message facultatif

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-08 : « Mettre un message au formulaire » (le formulaire
  « Inviter à donner un avis »).
- **Ce qui est retenu** : le formulaire a un champ « Message » (zone de texte, facultatif, même longueur maximale qu'un
  message de demande). Envoyé, il est joint à l'invitation : cité sous le texte de la notification (`message`, comme le
  mot d'une réponse) et ajouté à l'e-mail ; pas au SMS. Vide : l'invitation comme avant.
- **Motif** : la demande.
- **Portée** : web seulement (`BookingInviteReviewForm`, `BookingController::inviteReview`, `BookingReviewInvitation`,
  traductions fr/en/de). L'app cite déjà le `message` d'une notification.
- **Tranché par** : l'humain (demande dans le chat)
