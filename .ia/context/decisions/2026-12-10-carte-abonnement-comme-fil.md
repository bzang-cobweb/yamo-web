Remplace (en partie) : 2026-12-09-carte-abonnement.md

# `2026-12-10` — Carte d'un abonnement dans « Messages » : comme une demande

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-10 : « pour les messages cards abonnements reprendre le
  sous-titre du fil et rajouter le texte de la step », « comme pour les demandes », puis « pour en attente mettre … plutôt
  paiement en attente ».
- **Décision** : sur la carte d'un abonnement dans « Messages », la ligne grise est le sous-titre de son fil puis le
  statut de son dernier abonnement en texte : « Abonnement · 6 mois · Paiement en attente », « … · Validé »,
  « … · Refusé ».
  - Offre : la personne en tête, puis le titre de l'offre, puis cette ligne (comme une demande).
  - Partenaire (une conversation de groupe) : le partenaire en tête, puis cette ligne, à la place de « l'auteur :
    l'étape » ; le dernier message dessous.
- **Motif** : la demande ; la même lecture que les cartes de demandes (décision 2026-12-10-demande-carte-comme-fil).
- **Portée** : serveur seulement (`HasSubscriptions::subscriptionCardLine`, `Offer::conversationCard`,
  `Partner::conversationCard` avec `line`, `ConversationListing`). Texte : `subscription.card_pending`.
- **Tranché par** : l'humain.
