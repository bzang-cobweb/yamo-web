# `2027-01-01` — La note en tête d'une liste d'avis a le même style partout

- **Type** : décision
- **Remplace** : 2026-11-25-liste-avis-note-style-titre-fiche.md
- **Demande de l'humain** : « pourquoi la note et le nombre d'avis n'a pas le même style … depuis la fiche d'une annonce que depuis la fiche d'un membre ? », puis « Oui, même style ».
- **Ce qui est retenu** : « 4,8 (2) » en 18 points, gras (`title_style` `title`), dans les avis d'une annonce et les deux listes d'avis d'un membre.
- **Motif** : le 24 points de l'annonce venait d'un réglage de l'app antérieur aux avis d'un membre, restés en 14 points.
- **Corollaires** : servi par le serveur, qui l'emporte ; `headingType` reste dans l'app, sans effet pour ces listes.
- **Portée** : `PresentsReviews::ratingHeading()`.
- **Tranché par** : l'humain.
