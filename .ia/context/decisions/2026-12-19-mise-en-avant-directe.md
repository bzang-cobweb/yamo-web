# `2026-12-19` — « À la une » et « En vedette » sans abonnement : les formules directement

- **Remplace** (en partie) : `2026-12-18-mise-en-avant-page-abonnement.md` — le lien ouvrait toujours la page
  « Abonnement ».
- **Type** : décision
- **Question posée** : « pourquoi il y a 2 pages pour mettre à la une une annonce, pareil pour en vedette ? », puis
  « Oui, directement » (humain, chat du 2026-12-19).
- **Décision** : sur la page d'une annonce publiée sans abonnement de ce type, le lien « À la une » (ou « En vedette dans
  la région ») ouvre directement ses formules dans un panneau, avec en tête l'explication détaillée (où elle apparaît,
  le tirage au hasard, le pack en cours, le paiement). Une fois un abonnement demandé, le lien ouvre sa page
  « Abonnement » (statut, période, paiement, messages, « Prolonger l'abonnement »), dont le formulaire garde le texte
  court.
- **Motif** : sans abonnement, la page ne faisait qu'expliquer et renvoyer au formulaire.
- **Portée** : serveur seulement — `OfferSpaceMenu::promotionEntry`, `SubscriptionExtendForm::description`,
  `OfferPromotionPackTest`.
- **Tranché par** : humain.
