# `2026-12-10` — « Vos avis » de l'hôte : le voyageur noté en tête

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-10 : « propriétaire vos avis cards ne devrait il pas mettre en
  avant le membre noté ? ».
- **Décision** : dans « Vos avis » de l'espace annonceur, la carte d'une note donnée suit la carte « Avis à donner » de
  l'hôte (décision 2026-12-10-avis-hote-voyageur) :
  - en tête, le voyageur noté : sa photo en petit et « Votre avis sur <nom> » (« Your review of », « Ihre Bewertung
    von »), avec la date de la note dessous. Le seul nom aurait fait lire la carte comme un avis du voyageur, puisque
    « Avis sur vos offres » a la même forme (l'humain : « oui mets « Votre avis sur … » ») ;
  - le titre de l'offre, puis en gris le titre composé et le séjour, chacun sur sa ligne ;
  - la note, puis le texte en italique.
  Côté client, la carte ne change pas : l'offre en titre, le séjour, la note et sa date, puis le texte.
- **Motif** : l'hôte note une personne, pas son logement. La carte doit dire d'abord qui il a noté, comme ses formulaires,
  ses lectures et ses cartes à donner.
- **Portée** : serveur seulement (`MyReviewsListing::item`, vue `given` ; texte `review.mine.given_about`). Le séjour est mis dans la ligne grise, sous le
  titre composé : en `detail`, il s'afficherait à côté des étoiles et passerait à la ligne.
- **Tranché par** : l'humain (question), session (mise en forme).
