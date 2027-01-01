# `2027-01-01` — « Supprimer » ouvre un formulaire, par-dessus son avis

- **Type** : décision
- **Demande de l'humain** : « supprimer ouvre un formulaire pour supprimer », puis « faire la même chose pour le lien supprimer qu'on a mis tout à l'heure », puis « enlever le sous-titre du panel […] enlever aussi les dates dans le contenu […] ces informations sont déjà visibles sur le panel de l'avis ».
- **Ce qui est retenu** : un panneau « Supprimer votre avis » se pose par-dessus l'avis : ce qui se passera (il pourra en donner un autre jusqu'à telle date, ou plus si le délai est passé) et le bouton rouge « Supprimer ». Rien à remplir. Supprimé, les deux panneaux se ferment et la réservation se relit ; fermé par la croix, on retrouve son avis. Plus de question du téléphone.
- **Corollaires** : une action sous un formulaire peut en ouvrir un autre par-dessus son panneau (`FormAction::form(…, opensIn: AppScreen::SHEET)`). La réponse de l'annonceur a le même panneau, « Supprimer votre réponse » : il pourra en publier une autre, sans date limite.
- **Dans l'app** : un panneau posé sur un autre peut en recevoir un à son tour (`BottomSheet`, `SheetStack`) ; la croix et le retour d'Android ferment le dernier posé.
- **Portée** : `ReviewDeleteForm`, `ReviewReplyDeleteForm`, `ReviewReplyForm`, `ReviewPanel::deleteAction()`, `FormAction` ; app : `FormActions`.
- **Tranché par** : l'humain.
