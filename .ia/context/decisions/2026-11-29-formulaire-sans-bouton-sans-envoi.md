# `2026-11-29` — App : un formulaire sans bouton d'envoi n'a pas besoin d'un envoi reconnu

- **Type** : décision (correctif)
- **Question posée** : l'humain, dans le chat, le 2026-11-29 : « erreur lien conditions et confidentialité », à
  l'ouverture du lien.
- **Constat** : `LegalForm` masque son bouton et décrit un envoi `GET /v1/auth/me`. L'app n'accepte que `POST`,
  `PATCH`, `PUT` et `DELETE` (`profileSubmission`). Elle affichait donc « erreur » au lieu de la page.
- **Ce qui est retenu** : l'app ne montre l'erreur d'un envoi inconnu que si le bouton d'envoi est affiché
  (`submit.hidden` différent de `true`). Une page qui ne fait que montrer (texte, liens) s'affiche, et rien n'est envoyé.
- **Motif** : la règle générale plutôt qu'un envoi factice côté serveur. Un formulaire sans bouton n'envoie rien.
- **Portée** : app (`features/auth/screens/ProfileFormScreen.tsx`).
- **Corollaires** : aucun autre.
- **Tranché par** : session, sur le signalement de l'humain
