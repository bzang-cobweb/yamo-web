# `2026-12-09` — Les formulaires d'avis disent que l'avis de l'autre est déjà donné

- **Type** : décision
- **Complète** : 2026-12-08-avis-a-l-aveugle.md, 2026-12-09-fil-avis-laisser-un-avis.md
- **Question posée** : l'humain, dans le chat, le 2026-12-09 : faut-il rediriger « Laisser un avis » vers la réservation,
  ou vers une page à part ? Claude a proposé de garder le formulaire en panneau et de lui donner le contexte ; l'humain :
  « oui fais-le ».
- **Décision** : pas de page dédiée ; le formulaire en panneau, ouvert depuis le fil des avis ou la page de la demande,
  porte en note (`notice`), quand l'autre partie a déjà donné son avis et que le lecteur n'a pas encore donné le sien :
  - membre (`OfferReviewForm`) : « Le propriétaire a déjà donné son avis : vous le lirez une fois le vôtre envoyé. » ;
  - propriétaire (`BookingReviewGuestForm`) : « Le membre a déjà donné son avis : vous le lirez une fois le vôtre
    envoyé. »
  Sinon, pas de note.
- **Pas fait** : les dates en sous-titre et le nom du logement dans la barre, proposés par Claude, contredisent
  2026-12-08-avis-formulaires-sans-sous-titre (les dates retirées à la demande de l'humain) et la personne dans la
  barre ; laissés en attente de l'humain.
- **Motif** : la règle « à l'aveugle » se comprend au moment de donner son avis, sans quitter le fil.
- **Portée** : web seulement (formulaires et traductions fr/en/de). Rien dans l'app.
