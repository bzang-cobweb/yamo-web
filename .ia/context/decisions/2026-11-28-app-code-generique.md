# `2026-11-28` — App : le formulaire de code générique et le lien de renvoi partagé

- **Type** : décision
- **Remplace en partie** : 2026-11-28-app-connexion-panneau (la note locale « Nous avons envoyé un code à … » de
  l'étape du code)
- **Question posée** : contrat `specs/2026-11-28-panneau-et-profil.md`, API point 2, partie app.
- **Ce qui est retenu** :
  - l'étape du code charge `auth.code` avec `params={{ challenge: challenge.challenge }}` (champ `challenge` du type
    `Challenge`) à la connexion (`AuthCodeStep`) et dans le profil (`CodeStep` de `ChallengeFlow`) : titre et
    sous-titre viennent du serveur ;
  - la note locale « code envoyé à » est retirée aux deux endroits (`auth.codeSentTo` reste pour le bandeau
    d'« Essayer autrement ») ;
  - un composant partagé `ResendCodeLink` (« Vous ne l'avez pas reçu ? » + « Envoyer un nouveau code »,
    `auth.didntGetIt` / `auth.sendNewCode`, via `utils/resend-code.ts`) aux deux endroits ; le profil n'utilise plus
    `auth.resend`.
- **Décidé seul (mode nuit)** :
  - la note locale du profil (`auth.codeSent`) est aussi retirée : le sous-titre servi dit la même chose ;
  - le lien de renvoi est centré (« titres, sous-titres et notes centrés ») ;
  - `CodeStep` est exporté et son retour devient facultatif (le panneau du code d'une liste n'en a pas : sa croix le
    ferme).
- **Portée** : app (`features/auth`).
- **Tranché par** : session de nuit
