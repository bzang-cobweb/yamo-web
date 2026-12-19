# `2026-12-19` — Fiche d'une annonce : le lien et le bouton aussi pour l'annonceur

- **Type** : décision
- **Question posée** : « envoyer un message à l'annonceur toujours visible même si je suis l'annonceur », puis « c'est
  ma demande enlever ces restrictions » ; s'écrire à soi-même n'existant pas, options : ouvrir ses messages
  (recommandé), bouton désactivé, formulaire.
- **Réponse de l'humain** : « Ouvre ses messages », puis « ouvre le formulaire même si c'est l'annonceur ».
- **Ce qui est retenu** :
  - Le nom de l'annonceur mène à son profil pour tout membre connecté, lui compris.
  - « Envoyer un message » est là aussi pour l'annonceur sur sa propre annonce. D'abord vers ses messages reçus, puis,
    à sa demande (« non envoyer message ouvre le formulaire même si c'est l'annonceur ») : le même formulaire, dans un
    panneau, qui s'ouvre pour lui (`OfferMessageForm::forRecord`) ; son envoi reste refusé par la règle `message`
    (« C'est votre annonce. »). Le bouton d'une section peut toujours servir `list` + `filter` (app).
- **Portée** : web (`OfferDetailResource`), app (`SectionAction`, types). Remplace, pour la fiche, la restriction de
  2026-11-26-messages-editeur (« sauf l'éditeur »).
- **Tranché par** : humain
