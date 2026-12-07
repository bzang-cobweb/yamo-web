# `2026-12-07` — Page d'un membre : « Depuis » en ligne, le mois court et l'année

Remplace (en partie) : 2026-11-19-page-membre (« Membre depuis » sous son nom)

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-07 : « déplacer membre depuis dans une ligne avec le label
  Depuis et la date mois court et année ».
- **Ce qui est retenu** :
  - **La ligne.** Les informations de la page (`MemberProfile`) commencent par « Depuis » : le mois court et
    l'année de son inscription (`MMM YYYY`, « nov. 2026 »).
  - **Les textes** : `offer::member.since_label`, soit « Depuis », « Since », « Seit ». L'ancienne clé `since`
    (« Membre depuis :date ») est retirée.
  - **Sous son nom** : `since` est servi `null`, et l'app n'y affiche plus rien.
  - **L'ordre des informations** : depuis, ville, pays, séjours, identifié.
- **Motif** : la demande.
- **Décidé seul** :
  - « Depuis » vient en premier.
  - « Membre depuis » sur la fiche d'une offre (« Publié par ») ne change pas.
- **Portée** : web seulement (`MemberProfile`, textes, `MemberApiTest`). L'app garde un texte vide sous le nom, sans
  changement de code.
- **Tranché par** : l'humain (demande dans le chat)
