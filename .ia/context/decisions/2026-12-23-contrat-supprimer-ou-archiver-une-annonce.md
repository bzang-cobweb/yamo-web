# `2026-12-23` — Contrat « Supprimer ou archiver une annonce qui a des réservations », validé

- **Type** : décision
- **Question posée** : « valider le contrat et passer en mode nuit » (humain, chat du 2026-12-23) ; contrat
  `specs/2026-12-23-supprimer-ou-archiver-une-annonce.md`.
- **Décision** : seule une réservation acceptée et pas encore terminée bloque la suppression, l'archivage et le passage en
  brouillon ; celles en attente sont refusées d'office. La réservation garde sa copie de l'annonce et lui survit ; l'avis ne dépend
  que du séjour ; une annonce supprimée est effacée après un délai réglé au back-office (12 mois par défaut), sans que l'annonceur
  en soit informé.
- **Motif** : l'historique du client et la note de l'annonceur ne doivent pas dépendre de ce que devient l'annonce.
- **Portée** : annonces, réservations, avis, back-office. Remplace `2026-11-22-logement-verrouille-par-demandes` pour les demandes en
  attente, et `2026-11-19-avis-offre-archivee`.
- **Corollaires** : le super administrateur ne supprime pas une annonce qui a une réservation acceptée.
- **Tranché par** : humain.
