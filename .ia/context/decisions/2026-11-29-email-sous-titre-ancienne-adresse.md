# `2026-11-29` — « Adresse e-mail » : le sous-titre annonce l'e-mail envoyé aussi à l'adresse actuelle

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-11-29 : « changer le sous-titre […] du formulaire d'adresse email
  pour lui dire que le mail va être aussi envoyé à l'ancienne adresse (si évidemment une adresse e-mail est déjà
  défini) ».
- **Ce qui est retenu** (`EmailChangeForm::subtitle`, `auth::form.email.*`) :
  - **Adresse vérifiée** : « Un email avec un code de confirmation sera aussi envoyé à j•••@example.com », le texte
    donné par l'humain. Cette adresse reçoit le code du titulaire, puis l'avis de changement.
  - **Adresse non vérifiée** : « Cette adresse e-mail n'est pas encore vérifiée. Si vous la changez, un e-mail sera aussi
    envoyé à l'ancienne adresse. ». Elle reçoit l'avis de changement.
  - **Sans adresse** : l'aide du champ, « Un e-mail vous sera envoyé à cette adresse. », devient le sous-titre (précision
    de l'humain : « si une adresse e-mail n'est pas encore défini, utiliser le message actuel du helper du champ comme
    sous-titre »). Elle n'est plus répétée sous le champ.
- **Motif** : la demande. Le titulaire sait ce qui partira vers son adresse actuelle (décision
  2026-11-29-changement-email-securise).
- **Décidé seul** :
  - avec une adresse non vérifiée, l'avertissement « pas encore vérifiée » est gardé et la phrase sur l'ancienne adresse
    lui est ajoutée ;
  - sans adresse, l'aide passe en sous-titre au lieu d'être affichée deux fois.
- **Portée** : serveur (`Modules/Auth/app/Forms/EmailChangeForm.php`, `lang/*/form.php`).
- **Corollaires** : le sous-titre ne montre plus l'adresse masquée seule.
- **Tranché par** : l'humain (demande dans le chat)
