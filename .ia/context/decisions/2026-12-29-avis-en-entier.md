# `2026-12-29` — Les commentaires en entier sur les pages d'avis

- **Type** : décision
- **Demande de l'humain** : « toujours en entier sur la page des avis », avec l'accord de modifier l'app.
- **Décision** : dans la liste des avis d'une annonce et dans celles de la page d'un membre, le commentaire s'affiche en entier.
- **Motif** : ces avis n'ouvrent rien ; coupés après une ligne, ils ne se lisaient nulle part.
- **Portée** : `ListItem::quote(full: true)`, servi `quote_full` ; app : `ListItemCard`. Les cartes qui ouvrent une réservation (« Vos avis », « Avis
  sur vous »), l'aperçu de la fiche d'une annonce et les messages restent sur une ligne (2026-12-10-avis-une-ligne.md).
- **Tranché par** : l'humain.
