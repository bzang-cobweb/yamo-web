# `2026-11-28` — App : un formulaire sans bouton d'envoi (`submit.hidden`)

- **Type** : décision
- **Question posée** : contrat `specs/2026-11-28-panneau-et-profil.md`, API point 1, partie app.
- **Ce qui est retenu** :
  - `FormSubmit.hidden?: boolean` ; vrai, `DynamicForm` ne rend aucun bouton d'envoi : rien n'est placé dans la barre
    fixe (`FixedFooterLayout` sans barre), aucun bouton sous les champs ; l'envoi vient du champ code complet.
- **Décidé seul (mode nuit)** :
  - dans un formulaire à étapes, seul l'envoi final est caché : une étape intermédiaire garde « Suivant » (sinon elle
    serait bloquée) ;
  - `FormLoader` montre toujours le bouton d'attente dans la barre pendant le chargement de la définition (il ne sait
    pas encore que l'envoi sera caché) ; il disparaît au premier rendu du formulaire.
- **Portée** : app (`features/form`).
- **Tranché par** : session de nuit
