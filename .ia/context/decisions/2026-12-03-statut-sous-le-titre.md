Remplacée en partie par : 2026-12-05-statut-notification-partout.md

Remplacée par : 2026-12-03-statut-fixe-en-tete.md

# `2026-12-03` — Page des messages d'un partenaire : le statut sous le titre, plus d'encadré

- **Type** : décision
- **Remplace en partie** : 2026-12-03-partenaire-page-de-gestion.md, 2026-12-03-encadre-sans-vues-clics.md (l'encadré)
- **Question posée** : l'humain, dans le chat, le 2026-12-03 : « page messages d'un partenaire est-ce qu'on peut mettre
  le statut sous le titre et supprimer l'encadré ? » ; avis : oui, l'encadré n'avait plus qu'une pastille ; réponse :
  « Oui, fais-le ».
- **Ce qui est retenu** :
  - Serveur : pour un compte du partenaire, `AddPartnerToNotificationThread` sert son statut dans l'en-tête
    (`heading.tag`, `Partner::statusTagUntil()` : « En ligne jusqu'au … », « En ligne, expire dans 5 jours ») ; plus
    d'encadré (`boxes`) ; « Modifier » reste dans le menu pour un administrateur.
  - App : `BackHeader` accepte un élément sous le titre (`below`), la barre s'agrandit (80) ; `NotificationDetailScreen`
    y met la pastille servie, alignée sur le titre. Les encadrés du haut restent pour les autres fils (le récapitulatif
    d'une demande).
- **Motif** : la pastille seule dans un encadré prenait trop de place.
- **Portée** : web (`AddPartnerToNotificationThread`, `PartnerThreadTest`) ; app (`BackHeader`,
  `NotificationDetailScreen`, `types`, `NotificationDetailScreen.test.tsx`). Redéploiement de l'app : une app plus
  ancienne n'affiche plus de statut sur cette page.
- **Tranché par** : l'humain (accord dans le chat).
