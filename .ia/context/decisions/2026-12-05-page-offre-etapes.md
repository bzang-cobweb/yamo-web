Remplace en partie : 2026-12-05-page-offre.md (« Informations » ouvre le formulaire entier)

# `2026-12-05` — « Informations » de la page d'une offre : une page, une étape du formulaire par lien

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-05 : « Informations doit avoir une page avec menu pour chaque
  étape du formulaire ».
- **Ce qui est retenu** :
  - « Informations » ouvre sa page (`offer.{id}.info`) : un lien par étape du formulaire de l'offre, dans l'ordre (sans
    l'étape « Langue »), son titre et les libellés de ses champs en deuxième ligne ;
  - un lien ouvre le formulaire sur cette étape seule (`offer.offer`, enregistrement « 12.3 ») : ses champs, sans étapes,
    envoyé à `PATCH /api/v1/offers/12/3` ; une étape qui n'existe pas, ou l'offre d'un autre : 404 ;
  - l'enregistrement d'une étape ne touche pas au reste : les autres champs reprennent la valeur actuelle de l'offre
    (`OfferForm::keptInput()`, comme si le formulaire entier était renvoyé sans changement) ; les photos, les blocs
    d'informations et le contact ne changent que si l'étape les envoie ;
  - le formulaire entier reste (ajout d'une offre, et l'ancienne route `PATCH /offers/12`).
- **Motif** : modifier une offre comme un partenaire, une partie à la fois, sans risquer d'effacer le reste.
- **Portée** : `OfferForm` (`forRecord`, `fields`, `allSteps`, `keptInput`, `submission`), `OfferRequest`,
  `OfferController::update`, route `offers/{offer}/{section?}`, `OfferSpaceMenu` (`.info`), `OfferSpaceApiTest`. Aucun
  changement de l'app.
