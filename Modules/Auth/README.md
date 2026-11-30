# Module Auth

Comptes, connexion, inscription et profil de l'application mobile.

## Connexion et inscription

Le panneau de connexion de l'app a quatre pages de départ (décision
`2026-11-30-connexion-et-inscription-separees`). Chacune envoie un code par e-mail ou SMS ; le code validé
(`POST /api/v1/auth/codes/verify`) dit la suite.

```mermaid
flowchart TD
    signin["Se connecter<br/>identifiant, mot de passe"] --> codeA["Code"] --> doneA["Connecté"]
    welcome["Bon retour<br/>compte mémorisé"] --> codeB["Code"] --> doneB["Connecté"]
    signup["S'inscrire<br/>identifiant"] --> codeC["Code"] --> password["Mot de passe"] --> details["Vos informations"] --> doneC["Connecté"]
    forgot["Mot de passe oublié<br/>identifiant"] --> codeD["Code"] --> reset["Nouveau mot de passe"] --> back["Se connecter"]

    classDef start fill:#EEEDFE,stroke:#534AB7,color:#3C3489
    classDef code fill:#E1F5EE,stroke:#0F6E56,color:#085041
    class signin,welcome,signup,forgot,back start
    class codeA,codeB,codeC,codeD code
```

En violet, les pages de départ ; en vert, le code reçu.

- Les liens sous les formulaires passent de « Se connecter » à « S'inscrire » et à « Mot de passe oublié », et
  inversement. L'identifiant saisi suit, jamais le mot de passe.
- « Se connecter » : un identifiant inconnu ou un mot de passe faux reçoit le même refus, « Identifiant ou mot de
  passe incorrect », et aucun code ne part. L'existence du compte n'est pas révélée.
- « S'inscrire » avec un identifiant qui a déjà un compte : après le code, l'app revient à « Se connecter »,
  pré-rempli.
- Un compte en attente de suppression : après le code, la proposition de le récupérer.
- Sous chaque code, « Essayez autrement » revient à la page d'où l'on vient, vide, pour un autre identifiant ;
  depuis « Bon retour », à « Se connecter », vide. La flèche de retour, elle, garde ce qui avait été saisi.

### Routes

Toutes sous `/api/v1/auth`, publiques et limitées en fréquence.

| Parcours | Envoi du code | Après le code |
|---|---|---|
| Se connecter | `POST login` (identifiant et mot de passe) | `POST codes/verify` → connecté |
| Bon retour | `POST login/code` | `POST codes/verify` → connecté |
| S'inscrire | `POST register/code` | `POST codes/verify` → `POST session` (mot de passe) → `POST register` (informations) |
| Mot de passe oublié | `POST password/code` | `POST codes/verify` → `POST password/reset` |

`POST codes/resend` renvoie un code. Réponses de `POST codes/verify` pour ces parcours : la session (`{data, token}`),
`next: password` (mot de passe à choisir), `next: exists` (l'identifiant a déjà un compte) ou `next: restore`
(compte en attente de suppression).

### Où c'est

- `app/Services/LoginService.php` : `attempt()` (se connecter), `start()` (code d'inscription ou de « Bon retour »),
  `verified()` (la suite d'un code validé).
- `app/Services/SessionService.php` : le mot de passe choisi à l'inscription.
- `app/Services/RegisterService.php` : la création du compte.
- `app/Services/PasswordResetService.php` : le mot de passe oublié.
- `app/Forms/` : les formulaires que l'app affiche (`LoginForm` `auth.login`, `RegisterStartForm`
  `auth.register.start`, `ForgotPasswordForm` `auth.password.forgot`, `ResetPasswordForm` `auth.password.reset`,
  `CodeForm` `auth.code`, `SessionNewPasswordForm`, `RegisterForm` `auth.register`). Champs, titres et liens viennent
  de là.
- Côté app : `mobile/src/features/auth/components/AuthFlow.tsx` enchaîne les pages selon les réponses du serveur.
