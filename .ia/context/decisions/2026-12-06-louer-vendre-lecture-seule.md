Remplacée par : 2026-12-06-vente-type-offre.md

# `2026-12-06` — « Louer ou vendre » en lecture seule à l'édition

Remplace (en partie) : 2026-12-06-louer-vendre-fige-apres-publication.md (le champ verrouillé à une seule option)

- **Type** : décision
- **Question posée** : « edition offre mettre le champ louer ou vendre en readonly ».
- **Ce qui est retenu** : d'une offre déjà publiée une fois, « Louer ou vendre » est servi en lecture seule (`readonly`), avec ses deux choix et la valeur actuelle, et l'aide « Ne change plus une fois l'offre publiée. ». Ce que l'app envoie pour ce champ est ignoré : `OfferForm::fixedValues()` remplace l'envoi avant la validation (les conditions du prix de vente le lisent) et à l'enregistrement. Une offre jamais publiée reste libre (lecture de la demande : l'édition d'une offre publiée, comme décidé juste avant).
- **Motif** : demande de l'humain ; un champ en lecture seule n'est ni validé ni envoyé par l'app, d'où la valeur de l'offre remise côté serveur.
- **Portée** : `OfferForm::fixedIfPublished()` et `fixedValues()`, `OfferRequest::prepareForValidation()`, `OfferController::update` ; le package `form` revient à l'état d'avant (un choix segmenté n'est pas « verrouillé »).
- **Tranché par** : humain, 2026-12-06
