# `2026-12-07` — L'adresse de résidence reste facultative

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-07, avait demandé de « rend[re] l'adresse de résidence
  obligatoire ». Les points examinés ensuite :
  - à quel moment l'exiger : inscription, avant de publier ou de demander, ou à la demande d'identification ;
  - comment un membre non identifié est déjà empêché de publier : `OfferPolicy::create`, « Identifiez-vous pour
    ajouter », offres invisibles des autres.
- **Ce qui est retenu** : « ok ne rien changer laisser comme ça ». La résidence n'est exigée nulle part :
  - ni à l'inscription ;
  - ni pour publier ;
  - ni pour demander ;
  - ni pour l'identification.

  Sans elle, la ville, le pays et le lieu sous les avis d'un membre ne s'affichent pas
  (décision 2026-12-07-pays-region-de-la-residence).
- **Motif** : la confiance passe déjà par l'identification. Une adresse déclarée et non vérifiée n'ajouterait qu'un
  frein.
- **Portée** : aucun changement de code.
- **Tranché par** : l'humain
