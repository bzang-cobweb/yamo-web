# `2026-12-02` — Page d'une demande terminée : son avis dans un encadré sous la conversation

- **Type** : décision
- **Complète** : 2026-12-02-mon-avis-sur-la-demande.md
- **Question posée** : l'humain, dans le chat, le 2026-12-02 : « et comment on voit son avis une fois qu'on ne peut plus
  l'éditer ? » ; « non pas sur la fiche » ; choix parmi « Mes avis », la carte, un encadré sur la page de la demande :
  « 3 » ; puis, entre une bulle (serveur seul) et un encadré (changement de l'app, présenté) : « Encadré (app) ».
- **Ce qui est retenu** :
  - Serveur (`BookingThreadDetailsService`) : pour le membre, demande terminée et notée, `boxes` :
    `[{title: 'Votre avis', rating, rating_text, text, stamp}]` ; rien pour le propriétaire.
  - App : `DetailBoxes`, sous la conversation de la page d'une notification : un cadre bordé, le titre, les étoiles
    (`Stars`) et la note, le texte, la date à droite. Générique : tout encadré servi s'y affiche.
  - La ligne « Votre avis » de « Info » et le bouton « Modifier mon avis » (pendant le délai) restent.
- **Motif** : retrouver son avis, même figé, là où l'on suit sa réservation.
- **Portée** : web (`BookingThreadDetailsService`, `BookingThreadTest`) ; app (`DetailBoxes`, `NotificationDetailScreen`,
  types, test).
- **Tranché par** : l'humain (choix dans le chat, accord pour le changement de l'app)
