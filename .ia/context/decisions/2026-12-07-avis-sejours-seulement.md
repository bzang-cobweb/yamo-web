# `2026-12-07` — Un avis sur un logement : après un séjour terminé seulement

Remplace (en partie) : 2026-11-22-avis-apres-demande-terminee.md (l'avis après une visite terminée)

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-07. Une fois les invitations réservées aux séjours (décision
  2026-12-07-invitations-avis-sejour), restait à savoir si un avis restait possible de soi-même après une visite.
  Réponse : « Séjours seulement ».
- **Ce qui est retenu** :
  - **`OfferPolicy::review`** demande un **séjour** terminé dans ce logement : une visite terminée ne suffit plus (403).
  - **`can_review` de la fiche** suit la même règle.
  - **Le menu ⋮ d'une visite terminée** n'a plus « Laisser un avis ».
  - **Le message de refus** : « Vous pourrez donner votre avis après un séjour terminé dans ce logement. » (en, de
    aussi).
- **Motif** : la demande. Les avis et les notes ne viennent que des séjours.
- **Décidé seul** : un avis déjà donné après une visite reste publié. Son encadré reste visible sur la demande et il
  peut être retiré. Il ne peut plus être modifié.
- **Portée** : web (`OfferPolicy`, `BookingThreadDetailsService`, textes, `OfferReviewApiTest`). Rien dans l'app.
- **Tranché par** : l'humain
