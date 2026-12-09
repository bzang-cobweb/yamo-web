Remplacée en partie par : 2026-12-09-statut-sans-fond.md

# `2026-12-04` — L'encadré du haut flotte par-dessus la conversation

- **Type** : décision
- **Complète** : 2026-12-03-encadre-fixe-en-haut.md
- **Question posée** : l'humain, dans le chat, le 2026-12-04 : « mettre l'encadré en sticky », puis « pourquoi quand je
  défile le message du fil disparaît même sur les endroits où il n'y a pas le sticky ? ». Expliqué : l'encadré avait sa
  bande, sur toute la largeur, au-dessus de la zone qui défile ; proposé de le faire flotter ; réponse : « Oui, fais-le ».
- **Ce qui est retenu** : sur la page d'une notification, l'encadré du haut (et le statut servi d'un partenaire) n'a
  plus de bande : il flotte par-dessus la conversation, en haut ; la conversation commence sous la barre et laisse au
  début la hauteur de l'encadré (mesurée), plus la marge habituelle. En défilant, les bulles passent dessous et restent
  visibles de chaque côté. Un encadré du haut a un fond (celui de la page à défaut du sien) pour que les bulles ne se
  voient pas au travers ; les touchers à côté passent à la conversation.
- **Motif** : la demande.
- **Portée** : app : `NotificationDetailScreen`, `DetailBoxes` ; test `NotificationDetailScreen.test`. Rien sur le
  serveur. Une app pas encore redéployée garde la bande.
- **Tranché par** : l'humain.
