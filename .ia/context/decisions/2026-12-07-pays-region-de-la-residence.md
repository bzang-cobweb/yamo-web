# `2026-12-07` — « Informations personnelles » sans pays ni région : ceux de l'adresse de résidence

Remplace (en partie) : 2026-11-30-pays-du-compte-tous-les-pays.md (le pays et la région du compte, saisis dans
« Informations personnelles »)

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-07 : « informations personnelles formulaire a quoi sert le
  pays et la region ? ». Réponse : au lieu sous ses avis, au pays de sa page, au pays par défaut d'un téléphone ;
  c'est un doublon de la résidence. Puis : « oui retires ces 2 champs et rend l'adresse de résidence obligatoire ».
- **Ce qui est retenu** :
  - **« Informations personnelles »** (`auth.profile.personal`) n'a plus que : prénom, nom, date de naissance,
    description. `PersonalInfoService` n'écrit plus `country_id` ni `region_id`.
  - **Le back-office** retire aussi le pays et la région de la fiche d'un utilisateur.
  - **On lit maintenant la résidence** (`User::residenceAddress()`) pour :
    - le lieu sous ses avis : « Ville, Région, Pays » ;
    - la ville et le pays de sa page publique ;
    - le pays par défaut d'un numéro de téléphone, en dernier recours.
  - **Démo** : le membre et les trois visiteurs ont une résidence (`DemoSeeder::residences()`, Douala ou Yaoundé),
    posée aussi en base locale.
- **Motif** : la demande. Un seul endroit pour le lieu d'un membre.
- **Décidé seul** :
  - **Les colonnes `users.country_id` et `region_id`** restent en base, sans suppression de données ; elles ne sont
    plus saisies ni lues, sauf par l'export de ses données, qui les montre telles qu'enregistrées.
  - **La ville de la page** vient de la résidence, plus de la première adresse du carnet.
- **Pas encore fait** : « rendre l'adresse de résidence obligatoire ». Il reste à savoir à quel moment (question posée
  à l'humain).
- **Portée** : web (`PersonalInfoForm`, `PersonalInfoService`, `UserForm` du back-office, `User`, `MemberProfile`,
  formulaires de téléphone, `DemoSeeder`, tests). Rien dans l'app.
- **Tranché par** : l'humain (demande) ; session (détails ci-dessus)
