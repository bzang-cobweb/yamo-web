# `2026-12-09` — « Messages » se recherche

Complète : 2026-12-09-filtre-messages-offres-partenaires.md

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-09 : « ajouter la recherche ».
- **Ce qui est retenu** : la barre « Rechercher… » des listes de « Messages » (`conversations`, `offer.messages`) trouve
  une conversation par :
  - un autre participant (prénom, nom, pseudonyme), jamais le lecteur lui-même ;
  - le texte d'un message ou d'une étape ;
  - le titre de l'offre (d'une demande, d'un échange, d'un abonnement) et le nom d'un partenaire, que leurs modules
    ajoutent (`ConversationListing::searchUsing`).
  Elle se combine avec les filtres.
- **Décidé seul** : chercher aussi dans les autres membres d'un partenaire (participants de ses conversations) ; un titre
  traduit est cherché dans sa colonne JSON, une lettre accentuée stockée échappée peut ne pas être trouvée.
- **Portée** : web (modules Conversation, Offer, Partner). App : aucun changement (la recherche des listes existe).
- **Tranché par** : l'humain
