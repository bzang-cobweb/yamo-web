# `2026-12-22` — « Messages (1) » au back-office compte les messages non lus par l'équipe

- **Tranché par** : l'humain (chat du 2026-12-22 : « en backoffice j'ai l'annonce id 47 qui a toujours 1 message », puis
  validation du contrat 2026-12-22-page-packs-back-office).
- **Remplace en partie** : 2026-12-04-messages-sans-reponse (le compteur, la pastille « À répondre » et le menu
  « Abonnements ») et le corollaire de 2026-12-22-lu-par-l-equipe (« Messages (2) compte toujours les messages sans
  réponse »).
- **Décision** : le nombre d'un bouton « Messages » est celui des messages venus après la dernière intervention **et** la
  dernière lecture de l'équipe. Ouvrir le panneau le remet à zéro, pour toute l'équipe ; un nouveau message recompte.
- **Motif** : un « merci » du membre restait compté indéfiniment, faute d'une réponse inutile.
- **Portée** : `App\Filament\TeamMessages::unread()` et `readAt()`, pour tous : signalements, comptes, annonces,
  partenaires, packs. Aucun changement dans l'app.
- **Corollaires** : les messages d'un abonnement sont sur la fiche de son pack, plus sur l'abonnement (« retirer messages
  sur les abonnements et mettre un lien vers pack sur la fiche abonnement ») ; le menu « Abonnements » ne compte que les
  paiements en attente, « Packs » ceux qui ont des messages non lus ; un message lu mais laissé sans réponse se retrouve,
  pour les packs, par le filtre « Messages sans réponse ».
