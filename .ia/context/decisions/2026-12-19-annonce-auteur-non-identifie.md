# `2026-12-19` — Une annonce s'affiche même si son auteur n'est pas identifié

- **Type** : décision
- **Question posée** : « afficher aussi une annonce même si son auteur n'est pas identifié ».
- **Ce qui est retenu** : une annonce publiée, du pays courant et dans sa période d'affichage (pack payé ou gratuit,
  en cours) est visible des autres, que son auteur soit identifié ou non (`Offer::scopeViewableByOthers`,
  `isViewableByOthers`). Remplace la condition « auteur identifié » de 2026-11-29-offres-des-membres-identifiés pour
  l'affichage. « Identifié : Oui/Non » reste sur la fiche. Ajouter une annonce demande toujours d'être identifié
  (inchangé, non demandé).
- **Portée** : web (`Offer`).
- **Tranché par** : humain
