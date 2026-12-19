# Description d'une annonce : 1000 caractères au plus

- **Date** : 2026-12-18
- **Statut** : active (remplace 2026-12-18-description-offre-200)
- **Tranché par** : demande de l'humain
- **Demande** : « annonce champ description 1000 caractères ».

## Décision

`Offer::DESCRIPTION_MAX_LENGTH = 1000` : le champ `description` du formulaire de l'annonce dans l'app et celui du
back-office acceptent 1000 caractères (au lieu de 200). Les blocs d'informations gardent leur propre limite
(`OfferInformation::DESCRIPTION_MAX_LENGTH`). La colonne (`text`, traduite en JSON) tient sans migration.
