# `2026-11-30` — Le pays du compte se choisit parmi tous les pays

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-11-30 : « on doit pouvoir changer son pays dans le formulaire
  information personnelles ».
- **Constat** : le champ « Pays » existait, mais ne proposait que les pays actifs. Avec le Cameroun seul actif, il
  n'offrait qu'un choix.
- **Ce qui est retenu** :
  - Le formulaire « Mes informations » (`PersonalInfoForm::countryOptions()`) propose tous les pays, même inactifs, avec
    la recherche. Les régions de tous les pays suivent le pays choisi. Un pays inactif est accepté à l'enregistrement.
  - Le back-office (fiche d'un utilisateur) utilise la même liste. Il reste pré-rempli avec le seul pays actif
    (décision 2026-11-19-pays-obligatoire-visible).
- **Motif** : la demande. Le pays du compte est une information sur le membre, comme son pays de résidence ou celui de
  sa pièce d'identité. Il ne détermine pas l'espace pays de l'app, qui vient de la requête (`CurrentCountry`).
- **Portée** : web (`Modules/Auth/app/Forms/PersonalInfoForm.php`, `UserResource/Schemas/UserForm.php`).
- **Corollaires** : l'ancienne règle « un pays inactif est refusé pour le compte » est levée, pour le compte seulement.
  Les offres, les adresses et les partenaires restent limités aux pays actifs.
- **Tranché par** : l'humain (demande dans le chat)
