# `2026-12-07` — La page d'une notification « Avis » sans l'heure d'envoi

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-07 : « c'est quoi cette heure dans detail notification d'un
  avis? ». C'est l'heure d'envoi de l'invitation, 10 h en production avec la tâche du matin. Réponse : « Oui,
  retire-la ».
- **Ce qui est retenu** : la page d'une notification d'un type qui reprend son texte dans un encadré (`page_text`,
  « Avis ») sert `stamp: null`. L'app n'affiche plus de date sous le texte. Les autres notifications la gardent.
- **Motif** : la demande. L'heure n'apporte rien à une invitation.
- **Portée** : web (`NotificationResource`, `NotificationFiltersTest`). Rien dans l'app.
- **Tranché par** : l'humain
