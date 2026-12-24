# `2026-12-24` — Chez l'annonceur, un seul bouton d'avis : inviter, puis « Laisser votre avis »

Remplace (en partie) : 2026-12-08-inviter-avis-prioritaire.md et 2026-12-12-noter-le-client-en-premier.md (les deux boutons côte à côte)

- **Type** : décision
- **Demande de l'humain** : « le bouton laisser un avis n'est pas prioritaire, il n'apparait que si le client a donner son avis donc
  quand on n'a plus besoin de l'inviter » (chat du 2026-12-24).
- **Ce qui est retenu** : en bas de la page d'un séjour terminé, « Inviter à donner un avis » seul tant que le client n'a pas donné
  son avis ; « Laisser votre avis » ensuite, tant que l'annonceur n'a pas donné le sien. La même règle sur les cartes des
  réservations reçues et du calendrier.
- **Inchangé** : l'annonceur peut toujours noter le premier, depuis le bloc « Votre avis » de la page et depuis « Avis à donner » ;
  à l'aveugle des deux côtés.
- **Portée** : `BookingSpaceMenu::actions` et `reviewCardButton`, `ReceivedBookingListing`. Serveur seulement.
- **Tranché par** : l'humain.
