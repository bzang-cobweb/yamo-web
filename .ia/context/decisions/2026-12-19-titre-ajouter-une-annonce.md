# `2026-12-19` — Formulaire d'ajout d'une annonce titré « Ajouter une annonce »

- **Type** : décision
- **Question posée** : « formulaire ajouter une annonce titre: ajouter une annonce » (il affichait « Ajouter : Annonce »).
- **Ce qui est retenu** : le titre du formulaire d'ajout vient du domaine (`Domain::createTitle()`) : la location
  (`RentalDomain`) sert son libellé d'ajout, « Ajouter une annonce » ; les autres domaines gardent « Ajouter : Article ».
  Le titre de la modification ne change pas.
- **Portée** : web (`Domain`, `RentalDomain`, `OfferForm::title`).
- **Tranché par** : humain
