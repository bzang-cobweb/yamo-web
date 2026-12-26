# `2026-12-26` — Les absences établies se lisent avant de s'engager

- **Type** : décision
- **Demande de l'humain** : « Valider le contrat » (chat du 2026-12-26), contrat `specs/2026-12-26-absences-visibles.md`.
- **Tranché par l'humain** :
  - le formulaire « Réserver », pas la page de l'annonce ;
  - le profil, seulement ouvert depuis une réservation entre les deux ;
  - séjours et visites comptés et dits à part, des deux côtés, selon la réservation ;
  - ses phrases (« a été absent à x visites », « n'a pas honoré x séjours »), sans « en 12 mois » ;
  - sur le profil, le chiffre seul (« séjours non honorés 2 et non 2 fois ») ;
  - « garder la pastille annulée même si absence » : ni nouveau statut, ni seconde pastille.
- **Règle** : confirmée par l'équipe ou jamais contestée dans le délai, moins de 12 mois, à partir de 2 personnes différentes.
- **Motif** : un client souvent absent gardait une bonne note, et personne ne le savait que l'équipe.
- **Portée** : tous les membres, client ou annonceur ; web seulement.
- **Corollaires** : calculé à chaque lecture, jamais enregistré. Une seule source, `MissedBookings` : un nouvel affichage passe par elle.
  Le statut reste « Annulée », la raison est dans `cancellation_reason`. Une phrase de plus dans les conditions et la confidentialité, à
  relire par le juriste.
