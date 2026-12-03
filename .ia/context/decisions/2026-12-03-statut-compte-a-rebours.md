# `2026-12-03` — « En ligne » / « Publiée » : un compte à rebours les 7 derniers jours

- **Type** : décision
- **Complète** : 2026-12-03-statut-en-ligne-jusqu-au.md, 2026-12-03-offre-publiee-jusqu-au.md
- **Question posée** : l'humain, dans le chat, le 2026-12-03 : « est-ce que le tag statut en ligne doit passer en rouge
  si expire bientôt » ; avis : orange plutôt ; objection : « on a déjà une pastille orange avec en validation » ;
  proposition : garder le vert et changer le texte ; réponse : « Oui, fais-le ».
- **Ce qui est retenu** : la pastille garde sa couleur (vert) ; les 7 derniers jours (`Partner::EXPIRING_DAYS`,
  `OfferListing::EXPIRING_DAYS`), son texte devient « En ligne, expire dans 5 jours », « En ligne, expire demain »,
  « En ligne, expire aujourd'hui » (offres : « Publiée, expire … ») ; avant, « En ligne jusqu'au 23 févr. 2027 » ; la
  fin passée, le statut seul. Textes fr/en/de. Sur la carte et dans l'encadré de la page des messages d'un partenaire.
- **Motif** : signaler la fin proche sans donner deux sens à une couleur (orange = en validation, rouge = problème).
- **Portée** : web (`Partner`, `OfferListing`, textes `partner` et `offer`, `MyPartnerApiTest`, `OfferApiTest`). Rien
  dans l'app.
- **Tranché par** : l'humain (accord dans le chat) ; le seuil de 7 jours : décidé seul.
