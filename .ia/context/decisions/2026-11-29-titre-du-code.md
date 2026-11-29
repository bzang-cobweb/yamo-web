# `2026-11-29` — La page du code garde le titre du formulaire de départ

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-11-29, a demandé s'il valait mieux titrer le panneau du code
  « Code de confirmation » ou garder le titre du panneau de départ. À la recommandation de garder le titre de départ, il
  a répondu « ok garde le titre du formulaire de départ ».
- **Ce qui est retenu** :
  - **Code ouvert par un formulaire du profil** : il garde le titre de ce formulaire (« Numéro de téléphone »,
    « Adresse e-mail »), pour les deux codes à la suite. `ChallengeFlow` le transmet à `verifyByCode` (`title`), et
    `CodeScreen` l'affiche.
  - **Code ouvert seul**, depuis une carte ou le menu du haut : « Code de confirmation », comme avant.
- **Motif** : le titre dit la tâche, le sous-titre dit l'étape (« Saisir le code de confirmation envoyé… »). Cela évite
  la répétition et situe la personne quand deux codes se suivent.
- **Portée** : app (`features/auth/utils/code-page.ts`, `screens/CodeScreen.tsx`, `components/ChallengeFlow.tsx`,
  `screens/ProfileFormScreen.tsx`).
- **Corollaires** :
  - Remplace, pour un code ouvert par un formulaire, le titre « Code de confirmation » de la décision
    2026-11-28-app-page-du-code.
  - Le panneau de connexion n'est pas concerné : il n'a pas de titre à l'étape du code.
- **Tranché par** : l'humain (accord dans le chat)
