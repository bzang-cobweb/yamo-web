# `2027-01-01` — « Supprimer », au centre, sous son avis

- **Type** : décision
- **Demande de l'humain** : « formulaire modifier votre avis, renommer supprimer votre avis par supprimer et centrer ».
- **Ce qui est retenu** : le lien rouge s'appelle « Supprimer » et se place au centre, dans « Modifier votre avis » et sous l'avis à lire une fois le délai passé ; comme pour la réponse de l'annonceur. Ce qu'il ouvre : voir 2027-01-01-supprimer-avis-formulaire.
- **Motif** : le titre du panneau dit déjà de quoi il s'agit.
- **Corollaires** : une action sous un formulaire se centre à la demande du serveur (`FormAction::centered()`), le reste du formulaire restant à gauche.
- **Portée** : `FormAction`, `ReviewPanel::deleteAction()`, `offer::review.delete` ; app : `FormActions`.
- **Tranché par** : l'humain.
