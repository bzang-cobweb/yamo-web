# `2026-11-28` — App : un seul formulaire du code (`CodeForm`), connexion et profil

Remplacée en partie par : 2026-11-28-actions-sous-formulaire.md

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-11-28 : « pourquoi faire un composant juste pour le formulaire
  code AuthCodeStep.tsx ? », puis « Oui, regroupe ».
- **Ce qui est retenu** :
  - `features/auth/components/CodeForm.tsx` porte le formulaire d'un code : `auth.code?challenge=` (titre, sous-titre
    servis, sans bouton, envoyé au sixième chiffre), la vérification (`verificationService.verify`), « Vous ne l'avez
    pas reçu ? Envoyer un nouveau code », puis ce que l'appelant passe en `children` ; la suite (`onVerified`) et le
    cadre restent à l'appelant ;
  - la connexion (`AuthFlow`, dans le panneau) : `CodeForm` avec `TryAnotherWay` (« Essayez autrement » et son
    panneau) en `children` ;
  - le profil (`CodeScreen`, page « Code de confirmation ») : `CodeForm` seul ;
  - `AuthCodeStep.tsx` est supprimé.
- **Motif** : `AuthCodeStep` et `CodeScreen` recopiaient le même formulaire, la même vérification et le même lien ;
  seul « Essayez autrement » était propre à la connexion. Une seule place pour le formulaire du code.
- **Portée** : app (`features/auth/components/CodeForm.tsx`, `TryAnotherWay.tsx`, `AuthFlow.tsx`,
  `screens/CodeScreen.tsx`). Les identifiants de test sont inchangés (`auth-code`, `auth-code-resend`, `code-step`,
  `code-resend`, `auth-code-other-way`).
- **Corollaires** : un changement du formulaire du code (ordre, lien) se fait dans `CodeForm` pour les deux usages.
- **Tranché par** : l'humain (demande dans le chat)
