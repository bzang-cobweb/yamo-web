# `2026-11-29` — « Contact d'urgence » : le texte de la note passe en sous-titre

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-11-29 : « faire la même chose pour contact d'urgence », après le
  formulaire « Adresse de résidence » (décision 2026-11-29-residence-sous-titre).
- **Ce qui est retenu** (`auth.profile.emergency-contact`) :
  - « La personne à prévenir en cas d'urgence. Elle n'est pas montrée aux autres membres. » est servi en sous-titre
    (`subtitle()`), et il n'y a plus de note (`notice()` retiré) ;
  - le titre « Contact d'urgence » est servi en titre de navigation (`navigationTitle()`), pour que le sous-titre reste
    en gris ;
  - la clé de langue devient `auth::emergency_contact.subtitle` (ex-`notice`), en français, anglais et allemand.
- **Motif** : la demande, comme pour « Adresse de résidence ».
- **Portée** : serveur (`Modules/Auth/app/Forms/EmergencyContactForm.php`, `lang/*/emergency_contact.php`).
- **Corollaires** : aucun changement dans l'app.
- **Tranché par** : l'humain (demande dans le chat)
