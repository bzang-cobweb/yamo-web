# `2026-12-08` — Page d'une demande : « Voir l'offre » sous la photo ; l'encadré « Bien » de la notification retiré

Remplace :
- 2026-12-08-page-demande-bloc-bien.md (la ligne « Bien ») ;
- 2026-12-07-notification-bloc-bien.md (l'encadré « Bien » de la page d'une notification et son changement de l'app).

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-08 : « proposes moi aussi comment rediriger ver l'offre depuis
  l'entête ». Trois propositions : un lien sous la photo (servi), la photo et le titre cliquables (changement de
  l'app), le menu ⋮. Réponse : « A, et retire l'encadré de la notification ».
- **Ce qui est retenu** :
  - **Sous la photo.** L'en-tête de la page d'une demande sert un lien « Voir l'offre » (en « View the offer », de
    « Angebot ansehen »), qui ouvre la fiche de l'offre. C'est le lien d'en-tête déjà connu de l'app (« Modifier le
    logo » d'un partenaire) : rien à faire côté app.
  - **La ligne « Bien »** de la page d'une demande est retirée.
  - **L'encadré « Bien »** de la page d'une notification est retiré :
    - côté serveur, avec `OfferHeading::box` et le texte `offer::offer.property_box` ;
    - côté app, le changement des encadrés cliquables (`DetailBoxes`, types, `NotificationDetailScreen`, son test) est
      annulé avant tout commit.
- **Motif** : la demande.
- **Portée** : web (`BookingSpaceMenu`, `OfferHeading`, `BookingThreadDetailsService`, `AddOfferToMessageThread`,
  `AddBookingToReviewNotification`, textes, tests) ; app (retour à l'état commité des fichiers de notification).
- **Tranché par** : l'humain
