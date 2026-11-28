# `2026-11-28` — App : l'onglet Profil d'un visiteur n'a pas de sous-titre

- **Type** : décision
- **Question posée** : demande de l'humain dans le chat, le 2026-11-28 : « page profil visiteur … enlever plutôt le
  sous-titre ».
- **Ce qui est retenu** : `GuestTab` accepte un `subtitle` facultatif ; l'onglet Profil d'un visiteur ne le passe plus
  (titre, message d'invitation, bouton « Se connecter ou s'inscrire », langue). L'onglet Notifications garde son
  sous-titre.
- **Motif** : le sous-titre (« Connectez-vous ou créez votre compte. ») répétait le bouton juste en dessous.
- **Portée** : app (`features/auth/components/GuestTab.tsx`, `src/app/(tabs)/profile/index.tsx`). La clé
  `auth.guest.profileSubtitle` servie par `mobile.php` n'est plus lue par l'app.
- **Corollaires** : remettre un sous-titre = repasser `subtitle` dans `src/app/(tabs)/profile/index.tsx`.
- **Tranché par** : l'humain (demande dans le chat)
