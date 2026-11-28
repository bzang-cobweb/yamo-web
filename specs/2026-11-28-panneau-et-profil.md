# Contrat — Textes du panneau de connexion, lignes du menu du profil, formulaires du profil

Validation : non — exécuté en mode nuit le 2026-11-28

## Demande

`specs/todo/2026-11-28-yamo-panneau-profil.md` (copie de `~/Downloads/yamo.rtf`, version du 2026-11-28 14:50).

## Ce que j'ai compris

Deux parties. **Le panneau de connexion** de la nuit précédente change de présentation : le titre du panneau dépend de
l'étape (vide, « Se connecter », « S'inscrire »), chaque formulaire a son propre titre centré, l'étape du code n'a plus
de bouton d'envoi (le code part seul) ni de libellé, la note devient le sous-titre, le retour passe dans l'en-tête du
panneau, et l'on revient toujours à l'accueil après la connexion. **Le profil** : chaque lien du menu peut porter une
ligne grise sous son libellé (la valeur actuelle, masquée, ou « Non renseigné »), et les formulaires du profil sont
simplifiés (titres vides, bouton « Confirmer », formulaire de code sans bouton, numéros gérés depuis leurs cartes,
pays dans l'adresse de résidence, code avant « Mes données »).

## Interprétations retenues (décidé seul)

- « not provided » = « Non renseigné » (fr), « Not provided » (en), « Nicht angegeben » (de).
- « Pseudonyme » = la colonne `name` existante (pseudonyme unique, décision 2026-11-15-name-pseudonyme-unique), pas
  une nouvelle colonne. Comme elle est toujours remplie (générée à l'inscription), la ligne du lien « Prénom d'usage »
  l'affiche toujours ; « Non renseigné » ne sert que si elle était vide. Dans les formulaires, le champ est facultatif :
  vide, le pseudonyme actuel est gardé ; rempli, il doit être unique.
- « Contact d'urgence : ajouter pays, région, code postal facultatif » est une copie du paragraphe de la résidence : le
  contact d'urgence n'a pas d'adresse ni de code postal. Retenu : seule la correction « l'édition n'affiche pas les
  données » s'applique au contact d'urgence (si le défaut existe) ; pas de champs d'adresse ajoutés.
- « Ajouter un menu trois points avec 2 liens » n'en nomme qu'un (« Ajouter ») : le menu porte ce seul lien.
- Adresse « cachée » : la ville et le pays (la rue n'apparaît pas).
- Mot de passe « caché » : `••••••••`.
- Supprimer mon compte, « déplacer le titre du formulaire dans la note » : le formulaire n'a plus de titre, sa note
  (`notice`) porte l'ancien titre ; l'avertissement reste le sous-titre.
- E-mail non vérifié : renvoyer la même adresse dans le formulaire envoie le code de vérification (au lieu d'un
  changement) ; le lien « Vérifier mon adresse » disparaît.
- Numéros : « Vérifier » existe pour tout numéro non vérifié (principal ou supplémentaire) ; « Supprimer » n'existe que
  pour les numéros supplémentaires (`user_phones`) ; « Rendre principal » reste.
- Panneau, étape du mot de passe : compte avec mot de passe → panneau « Se connecter », formulaire « Saisissez votre mot
  de passe » ; compte sans mot de passe ou « Mot de passe oublié ? » → panneau « Se connecter », formulaire
  « Choisissez votre mot de passe » ; pas de compte → panneau « S'inscrire », formulaire « Choisissez votre mot de
  passe ». « Bon retour » : panneau sans titre (comme le formulaire de connexion).

## API (contrat entre le serveur et l'app)

1. **Formulaire sans bouton** : `Form::hidesSubmit(): bool` (défaut `false`) ; la ressource sert `submit.hidden: true`
   quand il est vrai (`submit.label` reste servi). L'app ne rend alors aucun bouton d'envoi (ni barre fixe ni bouton
   sous les champs) : l'envoi vient du champ code (6 chiffres).
2. **Formulaire de code** `GET forms/auth.code?challenge=<id>` : champ `code` sans libellé (`label_hidden`), pas de
   bouton (`hidden`), titre centré. Avec un défi connu et ouvert : sous-titre « Nous avons envoyé un code à
   <destination masquée>. » (e-mail) / « Nous avons envoyé un SMS au <numéro masqué>. » (sms) ; titre « Confirmez qu'il
   s'agit bien de vous » pour un défi `LOGIN`/`REGISTER`, aucun titre sinon. Sans `challenge` (ou inconnu) : ni titre
   ni sous-titre. Le reste (`auth/codes/verify`, `resend`) est inchangé.
3. **Formulaires de la connexion**, titres centrés (`titleAlign() = 'center'`) :
   - `auth.login` : titre « Se connecter ou s'inscrire », bouton « Continuer » ;
   - `auth.session.password` : titre « Saisissez votre mot de passe » ;
   - `auth.session.new-password` : titre « Choisissez votre mot de passe » ;
   - `auth.register` : titre « Saisissez vos informations ».
   Textes de l'app (section `auth` de `mobile.php`) : `panel.signIn` (« Se connecter »), `panel.signUp` (« S'inscrire »).
4. **Menu du profil** : chaque lien porte `description: string|null` (ligne grise). `ProfileMenuLinks::addList` accepte
   une fonction `description` facultative. Liens et lignes :
   - `details` « Mes informations » : prénom et nom ;
   - nouveau `preferred-name` « Prénom d'usage » (dans « Informations personnelles », après `details`) : le pseudonyme,
     sinon « Non renseigné » ; formulaire `auth.profile.preferred-name` (le seul champ `name`, facultatif) ;
   - `email` « Adresse e-mail » : l'e-mail masqué (+ « · non vérifiée »), sinon « Non renseigné » ;
   - `phone` « Numéros de téléphone » : le principal masqué (+ « · non vérifié »), sinon « Non renseigné » ;
   - `password` « Changer le mot de passe » : `••••••••`, sinon « Non renseigné » ;
   - `residence` : ville, pays, sinon « Non renseigné » ;
   - `emergency-contact` : téléphone masqué du contact, sinon « Non renseigné » ;
   - `identity` « Identification » : « pays · type de pièce », sinon « Non renseigné » ;
   - les autres : `null`.
5. **Formulaires du profil** :
   - `auth.profile.personal` : + `name` (Pseudonyme, facultatif, unique ; vide = inchangé) ;
   - `auth.profile.email` : pas de titre ; sous-titre : e-mail vérifié → l'e-mail masqué ; non vérifié → « Cette
     adresse e-mail n'est pas encore vérifiée. » ; aucun → rien ; un seul champ `email` (défaut : l'e-mail actuel s'il
     n'est pas vérifié, sinon vide), aide « Un e-mail vous sera envoyé à cette adresse. » ; bouton « Confirmer » ; plus
     de `current_email` ni de lien de vérification. `POST me/email` avec l'adresse actuelle non vérifiée → 202, défi de
     vérification de l'e-mail ;
   - `auth.profile.phones.create` : bouton « Confirmer » ;
   - `auth.profile.phone` (changer) : pas de titre, sous-titre : le numéro masqué, plus de `current_phone`, bouton
     « Confirmer » ;
   - `auth.profile.password` : pas de titre, bouton « Confirmer » (le mot de passe actuel déjà absent sans mot de passe) ;
   - `auth.profile.residence` : + `country_id` (pays, select, défaut : celui de la résidence, sinon le pays courant),
     `region` dépend du pays et n'est visible qu'avec un pays ; `zip` facultatif ; l'édition préremplit les champs ;
   - `auth.profile.emergency-contact` : l'édition préremplit les champs (vérifié, corrigé si besoin) ;
   - `auth.profile.privacy.data` : `POST me/personal-data` → 202 défi (objet `PERSONAL_DATA`, vers l'e-mail s'il est
     vérifié, sinon le téléphone) ; le code juste envoie la demande ;
   - `auth.profile.delete-account` : pas de titre, `notice` « Supprimer mon compte ».
6. **Liste `auth.phones`** :
   - plus de `footer` ; `header_actions` : « Ajouter un numéro » → formulaire `auth.profile.phones.create` ;
   - actions des cartes : « Vérifier » (numéro non vérifié) = `submission` POST qui répond 202 défi :
     principal `me/phone/verify` (existe), supplémentaire `me/phones/{userPhone}/verify` (nouveau) ;
     « Changer » (principal) → formulaire `auth.profile.phone` ; « Supprimer » (supplémentaire, `destructive`) =
     `submission` POST `me/phones/{userPhone}/deletion` (nouveau) → 202 défi, le code juste retire le numéro ;
     « Rendre principal » inchangé ; l'ancien « Retirer » (DELETE direct) disparaît de la liste.
7. **App, réponse défi d'une action de liste ou d'en-tête** : si la réponse d'une `submission` porte `challenge`,
   `channel`, `destination`, l'app ouvre l'étape du code (formulaire `auth.code?challenge=`), puis recharge la liste
   une fois le code validé.

## Découpage

- **Serveur** (sous-agent, dépôt web) : points 1 à 6, textes fr/en/de, tests, décisions.
- **App** (sous-agent, dépôt mobile, en parallèle, API simulée dans les tests) :
  - `submit.hidden` ; formulaire de code générique `auth.code?challenge=` dans la connexion et dans le profil, avec le
    lien « Vous ne l'avez pas reçu ? Envoyer un nouveau code » (un composant partagé) ;
  - panneau : titre par étape (vide / « Se connecter » / « S'inscrire »), bouton retour à gauche dans l'en-tête du
    panneau à l'étape du code (remplace « Étape précédente »), « Essayer autrement » devient un bouton, « Bon retour »
    centré, accueil après la connexion ;
  - menu : ligne grise `description` sous le libellé ;
  - liste : réponse défi d'une action → étape du code, puis rechargement.
- **Intégration** (moi) : tests des deux côtés, vérification croisée de l'API, qa-check.

## Critères de succès

- Panneau : formulaire de connexion sans titre de panneau, titré « Se connecter ou s'inscrire », bouton « Continuer » ;
  étape du code titrée « Confirmez qu'il s'agit bien de vous », la destination en sous-titre, code sans libellé, sans
  bouton d'envoi, retour dans l'en-tête, « Essayer autrement » en bouton ; mot de passe et inscription titrés comme
  ci-dessus ; titres, sous-titres et notes centrés ; après la connexion, l'accueil.
- Profil : chaque lien listé au point 4 montre sa ligne grise ; les formulaires répondent au point 5 ; la liste des
  numéros au point 6 ; une action de carte qui envoie un code ouvre l'étape du code, puis la liste se recharge.
- Web : tests verts, Pint propre ; mobile : tsc sans erreur, Jest vert (« Test Suites: » compris).

## Ce que j'ai décidé seul
- Les interprétations ci-dessus (« Non renseigné », pseudonyme = `name`, contact d'urgence sans adresse, un seul lien
  dans le menu ⋮, adresse cachée = ville et pays, titres du panneau par étape, e-mail non vérifié renvoyé = code de
  vérification).
- Serveur : « Mes données » n'envoie le code qu'à l'e-mail vérifié (sans lui, 422 sur `email`) — les données ne
  partent qu'à une adresse vérifiée ; route `PATCH me/preferred-name` ; « Supprimer » un numéro sans confirmation (le
  code en tient lieu) ; l'ancienne route `DELETE me/phones/{id}` reste pour les anciennes versions de l'app ; lien
  « Renvoyer le code » retiré du formulaire « changer un numéro » (« Vérifier » est sur la carte) ; code postal vide
  enregistré comme texte vide ; le sous-titre d'un défi du profil n'est montré qu'au compte qui l'a lancé.
- App : panneau du code global (`CodeSheet`, `verifyByCode()`) pour les actions de liste ; accueil par
  `router.dismissTo('/')` ; étape de récupération de compte titrée « Se connecter ».
- Décisions `2026-11-28-*` du registre (serveur et `2026-11-28-app-*`).

## Ce qui a été fait
- Serveur (web) : `2a86f1c2` (`Form::hidesSubmit()`), `379f1575` (points 2 à 6, textes fr/en/de, tests), `d640a842`
  (décisions), `0cad01c4` (rapport). Défaut corrigé : la résidence n'était pas préremplie quand sa région n'appartenait
  pas au pays courant (le champ pays règle la cause) ; le contact d'urgence l'était déjà.
- App (mobile) : `76fbc45` (`submit.hidden`), `08aaea1` (code générique, `ResendCodeLink`), `d22d4c4` (panneau),
  `cdcb4d7` (ligne grise), `241a2bc`, `814d6ed` (défi d'une action de liste) ; décisions et rapport dans web `8662e582`.
- Preuves : web 1044 tests verts, Pint propre ; mobile tsc propre, 76 suites / 500 tests verts ; API locale confrontée
  au contrat (formulaires de connexion et de code, menu et sous-menus, formulaires du profil, liste des numéros, e-mail
  non vérifié → défi, « Mes données » sans e-mail vérifié → 422) ; qa-check **GO** (2 mineurs).

## Ce que je n'ai pas vérifié
- Le rendu dans l'app (titres centrés, flèche dans l'en-tête, bouton « Essayer autrement », menu ⋮, panneau du code
  par-dessus une liste, retour à l'accueil depuis un autre onglet) : aucun écran vu dans le simulateur.
- L'app contre le vrai serveur (Jest simule l'API) ; l'envoi réel des e-mails et SMS ; les textes en et de relus.
- `openapi.json` : non régénéré (l'export échoue sur des erreurs antérieures).

## Ce qui reste en suspens
- « Ajouter un numéro » garde son titre (la demande ne dit rien).
- La clé `auth.previousStep` est peut-être devenue inutile.
- Pendant le chargement du formulaire de code, le bouton d'attente apparaît un instant dans la barre fixe.
- L'ancienne route `DELETE me/phones/{id}` supprime sans code : à retirer quand les anciennes versions de l'app
  auront disparu.
- « Mes données » sans e-mail vérifié : refusé ; il faut d'abord vérifier son e-mail.
