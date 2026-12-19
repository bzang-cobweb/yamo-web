# Description d'une annonce : 200 caractères au plus

- **Date** : 2026-12-18
- **Statut** : remplacée par 2026-12-18-description-offre-1000
- **Tranché par** : demande de l'humain (v1), exécutée en mode nuit
- **Demande** : « Offre information champ description max 200 caractères ».

## Décision

`Offer::DESCRIPTION_MAX_LENGTH = 200` : le champ `description` du formulaire de l'annonce (étape de « Informations ») et
celui du back-office, validés à 200 caractères (au lieu de 1000).

**Décidé seul** : « description » lue comme celle de l'annonce, pas celle des blocs d'informations (2000, inchangé).
Les descriptions déjà plus longues ne sont pas coupées : la prochaine modification demandera de les raccourcir (une en
base locale).
