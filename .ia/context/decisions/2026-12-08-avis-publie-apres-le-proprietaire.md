Remplacée (en partie) par : 2026-12-25-contrat-moderation-et-delai-des-avis.md

# `2026-12-08` — L'avis d'un membre se publie après celui du propriétaire, ou au bout du délai

Complète : 2026-12-08-avis-a-l-aveugle.md

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-08 : « par contre, le propriétaire peut aller voir l'avis sur
  la page de l'offre alors qu'il n'a pas encore donné son avis ».
- **Ce qui est retenu** : un avis sur une offre est publié (lu par les autres, propriétaire compris) quand le
  propriétaire a donné le sien sur ce séjour, ou quand le délai des avis (`Setting::reviewEditDays()`, 14 jours) est
  passé depuis qu'il a été donné. Avant, seul son auteur le lit (« Mon avis » de la fiche). Partout où les avis se
  lisent : la fiche (nombre, moyenne, derniers avis), la liste « Avis », la note enregistrée de l'offre (cartes,
  accueil, tri), la note comme propriétaire sur la page d'un membre (`OfferReview::scopeRevealed`).
- **Décidé seul** :
  - **Le délai** : celui des avis, pour ne pas en ajouter un ; sans lui, un propriétaire qui ne note jamais cacherait
    les avis.
  - **La note de l'offre** se recalcule quand le propriétaire donne ou retire son avis, et chaque nuit pour les avis
    publiés par le délai (`review:refresh-summaries`, 00:15 ; `--all` une fois au déploiement).
- **Pas couvert** : la note du voyageur (`guest_reviews`) reste lue tout de suite (notification « … vous a donné la
  note de … », page du membre). À trancher.
- **Motif** : la demande.
- **Portée** : web (`OfferReview`, `GuestReview`, `Offer::refreshReviewSummary`, `OfferDetailResource`,
  `OfferReviewController`, `OfferReviewListing`, `MemberProfile`, commande et tâche planifiée, factory, tests). Rien
  dans l'app.
- **Corollaires** : en production, lancer `php artisan review:refresh-summaries --all` une fois.
- **Tranché par** : l'humain (le problème) ; le délai, Claude
