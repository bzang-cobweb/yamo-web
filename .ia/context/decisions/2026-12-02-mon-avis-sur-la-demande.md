# `2026-12-02` — Page d'une demande terminée : « Modifier mon avis » et l'avis dans « Info »

- **Type** : décision
- **Complète** : 2026-12-02-avis-en-panneau-demande.md
- **Question posée** : l'humain, dans le chat, le 2026-12-02 : « j'ai laissé un avis mais je ne le vois plus » ; constat :
  l'avis donné, le bouton « Laisser un avis » disparaissait et rien ne le montrait sur la page de la demande ;
  proposition : « Modifier mon avis » et l'avis dans « Info » ; réponse : « Oui, les deux ».
- **Ce qui est retenu** (`BookingThreadDetailsService`, pour le membre, demande terminée) :
  - Avec son avis, le bouton du bas dit « Modifier mon avis » (`offer::review.edit_title`) et ouvre le même formulaire
    `offer.review`, prérempli, dans un panneau à sa hauteur.
  - Son avis en dernière ligne de « Info » : « Votre avis : 3,9 ★ · Merci c'était génial! » (`lines.review`,
    fr/en/de). Pas pour le propriétaire. Pas dans la conversation : ce n'est pas un échange avec l'hôte.
- **Motif** : l'avis donné ne doit pas sembler perdu.
- **Portée** : web (`BookingThreadDetailsService`, textes, `BookingThreadTest`). Rien dans l'app.
- **Tranché par** : l'humain (choix dans le chat)
