# `2026-11-28` — App : l'étape du code de la connexion, panneau « Code de confirmation »

Remplacée en partie par : 2026-11-28-actions-sous-formulaire.md, 2026-11-29-app-code-sans-titre-de-panneau.md

- **Type** : décision
- **Question posée** : demande de l'humain dans le chat, le 2026-11-28 : « page formulaire saisie du code ajouter un
  titre au panel "Code de confirmation" ; mettre le bouton essayez autrement après le lien envoyer un nouveau code ».
- **Ce qui est retenu** :
  - à l'étape du code du panneau de connexion (`AuthFlow`), le panneau est titré `t('auth.confirmationCode')`
    (« Code de confirmation », le même texte que la page du code du profil), avec le retour à gauche ;
  - sous le code (`CodeForm`), l'ordre est : formulaire du code, « Vous ne l'avez pas reçu ? Envoyer un nouveau code », puis
    le bouton « Essayez autrement ».
- **Motif** : la demande.
- **Portée** : app (`features/auth/components/AuthFlow.tsx`, `CodeForm.tsx`, `TryAnotherWay.tsx`). Remplace, pour l'étape du code, le
  « titre vide » de la décision 2026-11-28-app-panneau-titres.
- **Corollaires** : le texte du bouton (« Essayez autrement ») est servi par `mobile.php`, changé par l'humain.
- **Tranché par** : l'humain (demande dans le chat)
