# `2026-11-28` — Formulaire sans bouton, étape du code titrée par son défi, panneau de connexion centré

- **Type** : décision
- **Question posée** : contrat `specs/2026-11-28-panneau-et-profil.md`, section « API », points 1 à 3 (demande
  `specs/todo/2026-11-28-yamo-panneau-profil.md`, « Panneau de connexion »).
- **Ce qui est retenu** :
  - `Form::hidesSubmit()` (paquet `bza/form`, faux par défaut) : vrai, la ressource sert `submit.hidden: true` en
    gardant `submit.label` ; l'app ne rend alors aucun bouton, le formulaire part par son champ ;
  - `auth.code` : champ `code` au libellé caché (`label_hidden`), sans bouton, titre centré. Avec `?challenge=` d'un
    défi qui attend encore un code : sous-titre « Nous avons envoyé un code à <e-mail masqué>. » ou « Nous avons
    envoyé un SMS au <numéro masqué>. » ; titre « Confirmez qu'il s'agit bien de vous » pour un défi `LOGIN` ou
    `REGISTER`, aucun sinon. Sans défi, défi inconnu ou déjà validé : ni titre ni sous-titre ;
  - `auth.login` « Se connecter ou s'inscrire » (bouton « Continuer »), `auth.session.password` « Saisissez votre mot
    de passe », `auth.session.new-password` « Choisissez votre mot de passe », `auth.register` « Saisissez vos
    informations » : tous `title_align: center` ; le sous-titre de `auth.login` reste ;
  - textes de l'app `auth.panel.signIn` / `auth.panel.signUp` (fr, en, de).
- **Décidé seul (mode nuit)** :
  - la destination d'un défi d'un compte connecté (profil) n'est montrée qu'à ce compte : pour un autre (ou sans
    jeton), le formulaire répond sans sous-titre, comme pour un défi inconnu ;
  - un défi à deux destinations en attente montre la première (`email` avant `sms`), comme `Challenges::describe`.
- **Motif** : le code part seul à six chiffres ; le panneau dit où il est parti sans note séparée.
- **Portée** : paquet `packages/form` (`Form`, `FormResource`), module Auth (`CodeForm`, `LoginForm`,
  `SessionPasswordForm`, `SessionNewPasswordForm`, `RegisterForm`, `lang/*/form.php`, `lang/*/mobile.php`), tests
  `FormApiTest`, `PanelAndProfileApiTest`, `FormsAndLocalesApiTest`, `SignInPanelApiTest`, `RegisterFormApiTest`.
- **Corollaires** : une version de l'app qui ignore `submit.hidden` montre encore « Valider » sous le code (sans
  dommage) ; une app qui n'envoie pas `?challenge=` n'a plus de titre à l'étape du code.
- **Tranché par** : session de nuit
