# `2026-11-29` — « Prénom d'usage » : un sous-titre qui dit à qui le nom se montre

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-11-29 : « dans le formulaire prénom d'usage rajouter un sous
  titre "this is how your name will appear to hosts and guests" ».
- **Ce qui est retenu** : le formulaire `auth.profile.preferred-name` sert ce sous-titre (`auth::form.preferred_name.subtitle`) :
  - en français : « C'est ainsi que votre nom apparaîtra aux hôtes et aux voyageurs. » ;
  - en anglais : « This is how your name will appear to hosts and guests. » ;
  - en allemand : « So wird Ihr Name Gastgebern und Gästen angezeigt. ».
- **Motif** : la demande.
- **Décidé seul** : « guests » se dit « voyageurs » en français, le mot du domaine de la location.
- **Portée** : serveur (`Modules/Auth/app/Forms/PreferredNameForm.php`, `lang/*/form.php`).
- **Corollaires** : aucun changement dans l'app.
- **Tranché par** : l'humain (demande dans le chat)
