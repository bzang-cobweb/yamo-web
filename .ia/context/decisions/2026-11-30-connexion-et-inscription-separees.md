Remplace en partie : 2026-11-28-connexion-panneau.md (le code toujours d'abord, le mot de passe après le code, le
« Mot de passe oublié ? » qui connectait)

# `2026-11-30` — Deux pages : « Se connecter » (mot de passe) et « S'inscrire » (code)

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-11-30, après avoir constaté que « Mot de passe oublié ? »
  rendait le mot de passe inutile (le code suffisait) : « faire 2 pages une pour login et l'autre pour
  l'inscription ? », puis « ok alors on implémente la version avec 2 pages », avec deux corrections au plan proposé :
  « Bon retour : l'utilisateur doit se connecter directement après le code » ; « la page d'avant peut aussi être se
  connecter » ; puis : « Se connecter : identifiant, mot de passe -> Code -> connecté ».
- **Ce qui est retenu** :
  - **Se connecter** (`auth.login`, `POST /auth/login`) : identifiant et mot de passe, puis un code envoyé à
    l'identifiant ; validé, il ouvre la session. Le code ne part qu'après le bon mot de passe. Un seul refus,
    « Identifiant ou mot de passe incorrect », sur `password`, pour un compte inconnu, sans mot de passe ou un mot de
    passe faux : l'existence du compte n'est pas révélée. Fréquence limitée (`throttle:auth-login`). Compte en attente
    de suppression : après le code, la proposition de le récupérer. Pas de titre de contenu : la barre dit « Se
    connecter ». Sous le bouton : le lien « Mot de passe oublié ? », puis le bouton « S'inscrire » (détaché, `spaced`).
    Le mot de passe prouvant le compte, le code part vers son numéro même si ce compte est inactif.
  - **Bon retour** (`POST /auth/login/code`) : un code vers l'identifiant mémorisé ; validé, il ouvre la session
    directement (défi `LOGIN`, `payload.via = code`).
  - **S'inscrire** (`auth.register.start`, `POST /auth/register/code`) : identifiant, code (même réponse que le
    compte existe ou non), mot de passe à choisir, puis « Entrez vos informations ». Un identifiant qui a déjà un
    compte avec mot de passe l'apprend après le code (`next: exists`, défi clos) : l'app revient à « Se connecter »,
    pré-rempli, avec un message. Un compte sans mot de passe en choisit un (`create`). Ni titre ni sous-titre de
    contenu : la barre dit « S'inscrire ». Lien : « Déjà un compte ? Se connecter ».
  - **Mot de passe oublié** : les routes existantes, `password/forgot` renommée `password/code` (comme `login/code` et
    `register/code`), puis `password/reset`, dans le panneau ;
    identifiant, code, nouveau mot de passe, puis « Se connecter », pré-rempli, avec un message. Plus de connexion
    automatique après un mot de passe oublié. Lien : « Se connecter ».
  - **Le code** : titre de barre et flèche de la page qui l'a envoyé (la flèche la retrouve avec ce qui avait été
    saisi) ; « Essayez autrement » revient à cette page vide, pour un autre identifiant, et depuis « Bon retour » à « Se
    connecter », vide.
  - **Les liens** entre pages reportent l'identifiant saisi, jamais le mot de passe. Un numéro international du pays
    choisi s'affiche sans son indicatif (champ téléphone, tous formulaires).
  - **Retirés** : l'étape « Entrez votre mot de passe » après le code (`auth.session.password`), `mode: sign-in`, le
    champ `reset` de `POST /auth/session`, qui ne sert plus qu'à l'inscription et au compte sans mot de passe.
- **Motif** : la demande ; à la connexion, il faut à la fois le mot de passe et le code.
- **Risque assumé** : celui qui détient l'e-mail ou le téléphone d'un compte peut toujours en changer le mot de passe
  (« Mot de passe oublié ») et, depuis un appareil qui se souvient du compte, se connecter par code. C'est le niveau
  de la plupart des applications ; une récupération renforcée (second code, délai) reste possible plus tard.
- **Portée** : web (`LoginService`, `SessionService`, `LoginController`, `RegisterController`, `VerificationController`,
  `routes/api.php`, formulaires `LoginForm`, `RegisterStartForm` (nouveau), `ForgotPasswordForm`, `ResetPasswordForm`,
  `SessionNewPasswordForm`, `CodeForm`, `SessionPasswordForm` (supprimé), textes `lang/*/form.php` et `mobile.php`) ;
  app (`AuthFlow.tsx`, `LoginService.ts`, `VerificationService.ts`, `SessionService.ts`, `types`).
- **Corollaires** : `POST /auth/login` change de sens ; l'app n'étant pas publiée, aucun client ancien n'est à reprendre.
- **Tranché par** : l'humain (choix et corrections dans le chat)
