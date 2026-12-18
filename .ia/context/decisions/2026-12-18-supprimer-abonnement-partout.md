# `2026-12-18` — Un abonnement se supprime partout, celui d'un partenaire compris

- **Type** : décision
- **Question posée** : « est-ce qu'on peut supprimer ces abonnements tout comme ceux des partenaires ? » — constat : seul
  un pack d'annonces se supprimait (pas en cours) ; l'abonnement d'un partenaire était explicitement refusé, ceux d'une
  annonce (« À la une », « En vedette dans la région ») n'avaient pas de lien.
- **Réponse de l'humain** : « mettre la suppresion partout meme pour partenaire ».
- **Ce qui est retenu** :
  - La règle du pack d'annonces (décision 2026-12-14-supprimer-un-pack) s'applique à tous les packs : qui le gère le
    supprime quand il ne court pas (paiement en attente, refusé, terminé) ; ses demandes, paiements et messages partent
    avec lui, ses membres en sortent. `SubscriptionPackPolicy::delete` ne refuse plus le pack d'un partenaire.
  - Le lien rouge « Supprimer » (décision 2026-12-15-lien-supprimer-rouge) en bas de la page « Abonnement » d'un
    partenaire et de celle d'une mise en avant, comme sur la page d'un pack ; une seule source : `PackDeleteForm::link`.
  - Le formulaire dit « abonnement » pour ces deux-là : « Supprimer l'abonnement », sous-titre le nom du partenaire ou le
    titre de l'annonce, titre « À la une » / « En vedette dans la région » pour une mise en avant ; « Abonnement
    supprimé. »
  - Supprimé, un partenaire n'a plus d'abonnement (« Aucun abonnement ») ; un nouvel abonnement crée un nouveau pack.
- **Motif** : demande de l'humain ; même règle pour tous les abonnements.
- **Portée** : `SubscriptionPackPolicy`, `PackDeleteForm`, `PackSpaceMenu`, `PartnerSpaceMenu`, `OfferSpaceMenu`.
- **Corollaires** : l'historique des paiements d'un partenaire part avec son pack supprimé (comme pour un pack).
