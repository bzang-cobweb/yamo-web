# `2026-12-10` — Un avis encore caché n'est pas listé

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-10 : « est-ce qu'on devrait même afficher ces cards ? que font
  les autres app ? ». Airbnb, Booking.com et Vrbo ne listent pas un avis encore caché parmi les avis reçus.
  Recommandation acceptée (« oui fais les trois »), puis précisée : « enlever le message qui indique que l'autre a déjà
  donné son avis des cards avis ».
- **Décision** :
  - « Avis sur vous » et « Avis sur vos offres » ne listent que les avis qu'on lit déjà. Un avis encore caché (à
    l'aveugle) n'y est pas et ne compte pas : son séjour est dans « Avis à donner ».
  - Les cartes « Avis à donner » ne disent pas que l'autre a déjà donné le sien : pas de message.
  - La page de la réservation ne change pas : son bloc dit toujours « Déjà donné : il s'affichera quand vous aurez donné
    le vôtre. ». La note du formulaire (« Le membre a déjà donné son avis… ») reste aussi.
- **Motif** : une carte sans note ni texte n'apprend rien et fait croire qu'il y a quelque chose à lire ; la demande.
- **Portée** : serveur seulement (`MyReviewsListing::constrain` retire de la vue reçue les séjours de ses avis à donner,
  `ReviewsToGive` ; la carte reçue est toujours lisible et ouvre l'avis en panneau). Texte retiré :
  `review.mine.received_hidden`. Aucun changement dans l'app.
- **Corollaires** : un avis caché qui devient lisible (le sien donné, ou plus modifiable) apparaît dans la vue reçue.
- **Tranché par** : l'humain.
