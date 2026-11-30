Remplace : 2026-11-29-app-code-sans-titre-de-panneau.md

# `2026-11-30` — Le panneau de connexion garde son titre à l'étape du code

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-11-30 : « garder le même titre sur la page du code », après le
  titre « Se connecter ou s'inscrire » donné au panneau (décision 2026-11-30-titre-du-panneau-de-connexion).
- **Ce qui est retenu** : à l'étape du code, le panneau garde le titre de l'étape qui a envoyé le code. Depuis le
  formulaire, c'est « Se connecter ou s'inscrire », avec la flèche de retour. Depuis « Bon retour », qui n'a pas de
  titre, il n'y en a toujours pas. `auth.code` ne sert toujours pas de titre de panneau.
- **Motif** : la demande. Le code fait partie de la même étape de connexion.
- **Portée** : app (`features/auth/components/AuthFlow.tsx`).
- **Corollaires** : les étapes suivantes (mot de passe, inscription) gardent leur propre titre servi (« Se connecter »,
  « S'inscrire »).
- **Tranché par** : l'humain (demande dans le chat)
